<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Collection;
use RuntimeException;
use ZipArchive;

class NotarisMonthlyReportDocument
{
    public function build(Collection $deeds, string $month): string
    {
        $templatePath = resource_path('templates/TEMPLATE_BUKU_DAFTAR_AKTA_NOTARIS.docx');
        if (! is_file($templatePath)) {
            throw new RuntimeException('Template Buku Daftar Akta Notaris tidak ditemukan.');
        }

        $template = new ZipArchive;
        if ($template->open($templatePath) !== true) {
            throw new RuntimeException('Template Buku Daftar Akta Notaris tidak dapat dibuka.');
        }

        $xml = $template->getFromName('word/document.xml');
        $template->close();
        if ($xml === false) {
            throw new RuntimeException('Isi dokumen template tidak dapat dibaca.');
        }

        $document = new DOMDocument;
        $document->preserveWhiteSpace = true;
        $document->formatOutput = false;
        if (! $document->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT)) {
            throw new RuntimeException('Struktur XML pada template tidak valid.');
        }

        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
        $xpath->registerNamespace('w14', 'http://schemas.microsoft.com/office/word/2010/wordml');

        [$year, $monthNumber] = array_map('intval', explode('-', $month));
        $monthNames = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $monthName = $monthNames[$monthNumber - 1] ?? '';

        foreach ($xpath->query('/w:document/w:body/w:p') as $paragraph) {
            if (str_starts_with($this->nodeText($xpath, $paragraph), 'Bulan ')) {
                $this->setParagraphText($xpath, $paragraph, "Bulan {$monthName} Tahun {$year}");
                break;
            }
        }

        $tables = $xpath->query('/w:document/w:body/w:tbl');
        if ($tables->length < 2) {
            throw new RuntimeException('Tabel identitas dan tabel daftar akta tidak ditemukan pada template.');
        }

        $profile = config('notaris.report_profile', []);
        $profileRows = $xpath->query('./w:tr', $tables->item(0));
        $profileValues = [
            1 => $profile['name'] ?? '',
            2 => $profile['place'] ?? '',
            3 => $profile['address'] ?? '',
            4 => $profile['appointment_decree'] ?? '',
        ];
        foreach ($profileValues as $rowIndex => $value) {
            if (! isset($profileRows[$rowIndex])) {
                continue;
            }
            $cells = $xpath->query('./w:tc', $profileRows[$rowIndex]);
            if (isset($cells[1])) {
                $this->setCellParagraphs($xpath, $cells[1], [': '.$value]);
            }
        }

        $table = $tables->item(1);
        $rows = $xpath->query('./w:tr', $table);
        if ($rows->length < 2) {
            throw new RuntimeException('Baris data akta pada template tidak ditemukan.');
        }
        $sampleRow = $rows->item(1)->cloneNode(true);
        foreach (array_slice(iterator_to_array($rows), 1) as $row) {
            $table->removeChild($row);
        }

        $records = $deeds->values();
        if ($records->isEmpty()) {
            $this->fillRow($xpath, $sampleRow, ['-', '-', '-', 'NIHIL', '-', '']);
            $table->appendChild($sampleRow);
        } else {
            foreach ($records as $index => $deed) {
                $row = $index === 0 ? $sampleRow : $sampleRow->cloneNode(true);
                $appearers = $deed->appearers->values();
                $partyLines = [[], []];
                foreach ($appearers as $personIndex => $person) {
                    $lines = [
                        ($personIndex + 1).'. Nama : '.$person->name,
                        'TTL : '.$person->birth_place.', '.($person->birth_date?->format('d-m-Y') ?? '-'),
                        'Pekerjaan : '.$person->occupation,
                        'Alamat Lengkap : '.$person->address,
                        'NIK : '.$person->nik,
                    ];
                    array_push($partyLines[$personIndex % 2], ...$lines);
                }
                if (filled($deed->order?->related_parties)) {
                    $partyLines[1][] = 'Yang diwakili / kuasa : '.$deed->order->related_parties;
                }

                $natureLines = collect([$deed->deed_nature, $deed->description])
                    ->filter(fn ($value) => filled($value))->values()->all();
                $this->fillRow($xpath, $row, [
                    (string) ($deed->annual_number ?: $index + 1),
                    sprintf('%02d', (int) $deed->monthly_number),
                    $deed->deed_date?->format('d-m-Y') ?? '-',
                    $natureLines,
                    $partyLines[0],
                    $partyLines[1],
                ]);
                $table->appendChild($row);
            }
        }

        $today = CarbonImmutable::now();
        $weekdays = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $dateInWords = $this->numberInIndonesianWords((int) $today->format('j')).' '.$monthNames[(int) $today->format('n') - 1].' '.$this->numberInIndonesianWords((int) $today->format('Y'));
        $statement = 'Pada hari ini, '.$weekdays[$today->dayOfWeek].', tanggal '.$today->format('d-m-Y').' ('.$dateInWords.') telah dikirim secara online daftar wasiat bulan '.$monthName.' pada seksi Pusat Daftar Wasiat Kementerian Hukum dan Hak Asasi Manusia, sesuai dengan yang ditentukan dalam Pasal 16 ayat 1 huruf I dan J Undang-Undang Nomor 2 Tahun 2014 (dua ribu empat belas) tentang Perubahan atas Undang-Undang Nomor 30 Tahun 2004 (dua ribu empat) tentang Jabatan Notaris.';
        foreach ($xpath->query('/w:document/w:body/w:p') as $paragraph) {
            if (str_starts_with($this->nodeText($xpath, $paragraph), 'Pada hari ini,')) {
                $this->setParagraphText($xpath, $paragraph, $statement);
                break;
            }
        }

        $xml = $document->saveXML();
        if ($xml === false) {
            throw new RuntimeException('Dokumen laporan gagal disusun.');
        }

        $outputPath = tempnam(sys_get_temp_dir(), 'notaris-book-');
        if ($outputPath === false) {
            throw new RuntimeException('File sementara untuk laporan tidak dapat dibuat.');
        }

        $source = new ZipArchive;
        $output = new ZipArchive;
        if ($source->open($templatePath) !== true || $output->open($outputPath, ZipArchive::OVERWRITE) !== true) {
            @unlink($outputPath);
            throw new RuntimeException('File laporan Word gagal dibuat.');
        }

        for ($index = 0; $index < $source->numFiles; $index++) {
            $name = $source->getNameIndex($index);
            if ($name === false) {
                continue;
            }
            $contents = $name === 'word/document.xml' ? $xml : $source->getFromIndex($index);
            if ($contents === false || ! $output->addFromString($name, $contents)) {
                $source->close();
                $output->close();
                @unlink($outputPath);
                throw new RuntimeException('Bagian dokumen Word gagal disalin.');
            }
        }
        $source->close();
        $output->close();

        return $outputPath;
    }

    private function fillRow(DOMXPath $xpath, DOMElement $row, array $values): void
    {
        $cells = $xpath->query('./w:tc', $row);
        foreach ($values as $index => $value) {
            if (! isset($cells[$index])) {
                continue;
            }
            $lines = is_array($value) ? $value : [(string) $value];
            $this->setCellParagraphs($xpath, $cells[$index], $lines);
            if ($index >= 4) {
                $this->styleAppearerCell($xpath, $cells[$index]);
            }
        }
        $this->refreshParagraphIds($xpath, $row);
    }

    private function setCellParagraphs(DOMXPath $xpath, DOMElement $cell, array $lines): void
    {
        $paragraphs = iterator_to_array($xpath->query('./w:p', $cell));
        if ($paragraphs === []) {
            $paragraphs[] = $cell->appendChild($cell->ownerDocument->createElementNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 'w:p'));
        }
        if ($lines === []) {
            $lines = [''];
        }

        $base = $paragraphs[0];
        foreach (array_slice($paragraphs, count($lines)) as $paragraph) {
            $cell->removeChild($paragraph);
        }

        foreach (array_values($lines) as $index => $line) {
            $paragraph = $paragraphs[$index] ?? $base->cloneNode(true);
            if ($paragraph->parentNode !== $cell) {
                $cell->appendChild($paragraph);
            }
            $this->setParagraphText($xpath, $paragraph, (string) $line);
        }
    }

    private function setParagraphText(DOMXPath $xpath, DOMElement $paragraph, string $text): void
    {
        $textNodes = $xpath->query('.//w:t', $paragraph);
        if ($textNodes->length === 0) {
            $run = $paragraph->appendChild($paragraph->ownerDocument->createElementNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 'w:r'));
            $textNode = $run->appendChild($paragraph->ownerDocument->createElementNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 'w:t'));
            $textNodes = [$textNode];
        }

        foreach ($textNodes as $index => $textNode) {
            $textNode->nodeValue = $index === 0 ? $text : '';
            if ($index === 0 && preg_match('/^\s|\s$/u', $text)) {
                $textNode->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:space', 'preserve');
            }
        }
    }

    private function styleAppearerCell(DOMXPath $xpath, DOMElement $cell): void
    {
        $wordNamespace = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
        $properties = $xpath->query('./w:tcPr', $cell)->item(0);
        if (! $properties instanceof DOMElement) {
            $properties = $cell->insertBefore($cell->ownerDocument->createElementNS($wordNamespace, 'w:tcPr'), $cell->firstChild);
        }

        $margins = $xpath->query('./w:tcMar', $properties)->item(0);
        if (! $margins instanceof DOMElement) {
            $margins = $properties->appendChild($cell->ownerDocument->createElementNS($wordNamespace, 'w:tcMar'));
        }

        foreach (['top' => 80, 'left' => 120, 'bottom' => 80, 'right' => 120] as $side => $width) {
            $margin = $xpath->query('./w:'.$side, $margins)->item(0);
            if (! $margin instanceof DOMElement) {
                $margin = $margins->appendChild($cell->ownerDocument->createElementNS($wordNamespace, 'w:'.$side));
            }
            $margin->setAttributeNS($wordNamespace, 'w:w', (string) $width);
            $margin->setAttributeNS($wordNamespace, 'w:type', 'dxa');
        }

        foreach ($xpath->query('./w:p', $cell) as $paragraph) {
            $text = trim($this->nodeText($xpath, $paragraph));
            $paragraphProperties = $xpath->query('./w:pPr', $paragraph)->item(0);
            if (! $paragraphProperties instanceof DOMElement) {
                $paragraphProperties = $paragraph->insertBefore($cell->ownerDocument->createElementNS($wordNamespace, 'w:pPr'), $paragraph->firstChild);
            }

            $spacing = $xpath->query('./w:spacing', $paragraphProperties)->item(0);
            if (! $spacing instanceof DOMElement) {
                $spacing = $paragraphProperties->appendChild($cell->ownerDocument->createElementNS($wordNamespace, 'w:spacing'));
            }
            $spacing->setAttributeNS($wordNamespace, 'w:after', preg_match('/^NIK\s*:/u', $text) ? '100' : '0');
            $spacing->setAttributeNS($wordNamespace, 'w:line', '240');
            $spacing->setAttributeNS($wordNamespace, 'w:lineRule', 'auto');

            $indent = $xpath->query('./w:ind', $paragraphProperties)->item(0);
            if ($indent instanceof DOMElement) {
                $paragraphProperties->removeChild($indent);
            }
        }
    }

    private function nodeText(DOMXPath $xpath, DOMElement $element): string
    {
        $parts = [];
        foreach ($xpath->query('.//w:t', $element) as $textNode) {
            $parts[] = $textNode->nodeValue;
        }

        return implode('', $parts);
    }

    private function refreshParagraphIds(DOMXPath $xpath, DOMElement $row): void
    {
        foreach ($xpath->query('.//w:p', $row) as $paragraph) {
            $paragraph->setAttributeNS('http://schemas.microsoft.com/office/word/2010/wordml', 'w14:paraId', strtoupper(bin2hex(random_bytes(4))));
            $paragraph->setAttributeNS('http://schemas.microsoft.com/office/word/2010/wordml', 'w14:textId', '77777777');
        }
    }

    private function numberInIndonesianWords(int $number): string
    {
        $words = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
        if ($number < 12) {
            return $words[$number];
        }
        if ($number < 20) {
            return $this->numberInIndonesianWords($number - 10).' belas';
        }
        if ($number < 100) {
            return $this->numberInIndonesianWords(intdiv($number, 10)).' puluh'.($number % 10 ? ' '.$this->numberInIndonesianWords($number % 10) : '');
        }
        if ($number < 200) {
            return 'seratus'.($number - 100 ? ' '.$this->numberInIndonesianWords($number - 100) : '');
        }
        if ($number < 1000) {
            return $this->numberInIndonesianWords(intdiv($number, 100)).' ratus'.($number % 100 ? ' '.$this->numberInIndonesianWords($number % 100) : '');
        }
        if ($number < 2000) {
            return 'seribu'.($number - 1000 ? ' '.$this->numberInIndonesianWords($number - 1000) : '');
        }
        if ($number < 1000000) {
            return $this->numberInIndonesianWords(intdiv($number, 1000)).' ribu'.($number % 1000 ? ' '.$this->numberInIndonesianWords($number % 1000) : '');
        }

        return (string) $number;
    }
}
