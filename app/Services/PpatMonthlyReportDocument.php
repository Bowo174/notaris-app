<?php

namespace App\Services;

use App\Models\WorkSheet;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

class PpatMonthlyReportDocument
{
    private const WORD_NS = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    public function generate(WorkSheet $sheet): string
    {
        abort_unless($sheet->completion_status === 'Lengkap' && $sheet->deed_date, 404);
        $template = resource_path('templates/TEMPLATE_RINGKASAN_LEMBARKERJA.docx');
        if (! is_file($template)) {
            throw new RuntimeException('Template ringkasan lembar kerja PPAT tidak ditemukan.');
        }

        $sheets = WorkSheet::query()
            ->with(['order', 'service'])
            ->where('completion_status', 'Lengkap')
            ->where(function ($query) {
                $query->whereHas('service', fn ($services) => $services->where('service_type', 'PPAT'))
                    ->orWhere(function ($custom) {
                        $custom->whereNull('service_id')->whereHas('order', function ($orders) {
                            $orders->whereHas('service', fn ($services) => $services->where('service_type', 'PPAT'))
                                ->orWhere(fn ($other) => $other->whereNull('service_id')->whereNotNull('other_service'));
                        });
                    });
            })
            ->whereYear('deed_date', $sheet->deed_date->year)
            ->whereMonth('deed_date', $sheet->deed_date->month)
            ->orderBy('deed_number')
            ->orderBy('id')
            ->get();

        File::ensureDirectoryExists(storage_path('app/tmp'));
        $temporaryPath = tempnam(storage_path('app/tmp'), 'ppat-report-');
        if ($temporaryPath === false) {
            throw new RuntimeException('File sementara laporan gagal disiapkan.');
        }
        $path = $temporaryPath.'.docx';
        @unlink($temporaryPath);

        try {
            if (! copy($template, $path)) {
                throw new RuntimeException('Template laporan gagal disalin.');
            }
            $months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            $monthLabel = $months[$sheet->deed_date->month - 1].' '.$sheet->deed_date->year;
            $downloadDate = now();
            $downloadDateLabel = $downloadDate->day.' '.$months[$downloadDate->month - 1].' '.$downloadDate->year;
            $this->populate($path, $sheets, $monthLabel, $downloadDateLabel);
        } catch (\Throwable $exception) {
            @unlink($path);
            throw $exception;
        }

        return $path;
    }

    public function filename(WorkSheet $sheet): string
    {
        return 'Ringkasan-PPAT-'.$sheet->deed_date->format('Y-m').'-'.(Str::slug($sheet->service_name_snapshot ?: $sheet->order?->client_name_snapshot ?: 'akta')).'.docx';
    }

    private function populate(string $path, iterable $sheets, string $monthLabel, string $downloadDateLabel = ''): void
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Template laporan tidak dapat dibuka.');
        }
        $xml = $zip->getFromName('word/document.xml');
        if ($xml === false) {
            $zip->close();
            throw new RuntimeException('Isi template laporan tidak valid.');
        }

        $document = new DOMDocument;
        $document->preserveWhiteSpace = true;
        if (! $document->loadXML($xml, LIBXML_NONET)) {
            $zip->close();
            throw new RuntimeException('XML template laporan tidak dapat dibaca.');
        }
        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('w', self::WORD_NS);

        foreach ($xpath->query('//w:body//w:p') as $paragraph) {
            $text = $this->paragraphText($xpath, $paragraph);
            if (str_contains($text, 'Bulan')) {
                $this->setParagraphText($document, $xpath, $paragraph, 'Bulan : '.$monthLabel);
            }
            if ($downloadDateLabel !== '' && str_contains($text, 'Nomor') && str_contains($text, 'Tanggal')) {
                foreach ($xpath->query('.//w:t', $paragraph) as $textNode) {
                    if (trim($textNode->textContent) === 'Tanggal') {
                        $textNode->nodeValue = 'Tanggal : '.$downloadDateLabel;
                    } elseif (str_contains($textNode->textContent, '(isi otomatis ketika klik unduh)')) {
                        $textNode->nodeValue = str_replace('(isi otomatis ketika klik unduh)', $downloadDateLabel, $textNode->textContent);
                    }
                }
            }
        }

        $table = $xpath->query('//w:body//w:tbl')->item(0);
        if (! $table) {
            $zip->close();
            throw new RuntimeException('Tabel laporan tidak ditemukan di template.');
        }
        $rows = $xpath->query('./w:tr', $table);
        if ($rows->length < 4) {
            $zip->close();
            throw new RuntimeException('Baris format data laporan tidak ditemukan.');
        }
        $prototype = $rows->item(3)->cloneNode(true);
        foreach (array_slice(iterator_to_array($rows), 3) as $row) {
            $table->removeChild($row);
        }

        foreach ($sheets as $sheet) {
            $row = $prototype->cloneNode(true);
            $cells = $xpath->query('./w:tc', $row);
            $values = $this->rowValues($sheet);
            if ($cells->length !== count($values)) {
                $zip->close();
                throw new RuntimeException('Struktur kolom template laporan tidak cocok.');
            }
            foreach ($cells as $cellIndex => $cell) {
                $paragraph = $xpath->query('./w:p', $cell)->item(0);
                if ($paragraph) {
                    $this->setParagraphText($document, $xpath, $paragraph, $values[$cellIndex], in_array($cellIndex, [4, 5], true));
                    foreach (array_slice(iterator_to_array($xpath->query('./w:p', $cell)), 1) as $extra) {
                        $cell->removeChild($extra);
                    }
                }
            }
            $table->appendChild($row);
        }

        if (! $zip->addFromString('word/document.xml', $document->saveXML())) {
            $zip->close();
            throw new RuntimeException('Laporan bulanan gagal diisi.');
        }
        $zip->close();
    }

    private function rowValues(WorkSheet $sheet): array
    {
        $groups = $sheet->parties ?: array_values(array_filter([
            $sheet->party_one ? ['people' => $sheet->party_one['people'] ?? [$sheet->party_one]] : null,
            $sheet->party_two ? ['people' => $sheet->party_two['people'] ?? [$sheet->party_two]] : null,
        ]));
        $partyOne = $this->partyText($groups[0] ?? []);
        $partyTwo = $this->partyText($groups[1] ?? []);
        $serviceName = $sheet->service_name_snapshot ?: $sheet->service?->name ?: $sheet->order?->other_service ?: $sheet->order?->title;

        return [
            '',
            $sheet->deed_number ?: '',
            $sheet->deed_date?->format('d-m-Y') ?: '',
            $serviceName ?: '',
            $partyOne,
            $partyTwo,
            $sheet->certificate_details ?: '',
            $sheet->land_location ?: '',
            $sheet->land_area ?: '',
            $sheet->building_area ?: '',
            $sheet->transaction_value === null ? '' : number_format($sheet->transaction_value, 0, ',', '.'),
            $sheet->pbb_amount ?: '',
            '',
            $sheet->pph_date?->format('d-m-Y') ?: '',
            $sheet->pph_amount === null ? '' : number_format($sheet->pph_amount, 0, ',', '.'),
            $sheet->bphtb_date?->format('d-m-Y') ?: '',
            $sheet->bphtb_amount === null ? '' : number_format($sheet->bphtb_amount, 0, ',', '.'),
            '',
        ];
    }

    private function partyText(array $group): string
    {
        $people = $group['people'] ?? ($group ? [$group] : []);

        return collect($people)->map(function (array $person) {
            return collect([
                data_get($person, 'name'),
                data_get($person, 'birth_place') ? 'Tempat lahir: '.data_get($person, 'birth_place') : null,
                data_get($person, 'birth_date') ? 'Tanggal lahir: '.data_get($person, 'birth_date') : null,
                data_get($person, 'establishment_document') ? 'SK: '.data_get($person, 'establishment_document') : null,
                data_get($person, 'establishment_date') ? 'Tanggal pendirian/perubahan: '.data_get($person, 'establishment_date') : null,
                data_get($person, 'address') ? 'Alamat: '.data_get($person, 'address') : null,
                data_get($person, 'identity') ? 'NIK: '.data_get($person, 'identity') : null,
                data_get($person, 'business_license') ? 'NIB: '.data_get($person, 'business_license') : null,
            ])->filter()->implode("\n");
        })->filter()->implode("\n\n");
    }

    private function paragraphText(DOMXPath $xpath, DOMNode $paragraph): string
    {
        $text = '';
        foreach ($xpath->query('.//w:t', $paragraph) as $node) {
            $text .= $node->textContent;
        }

        return $text;
    }

    private function setParagraphText(DOMDocument $document, DOMXPath $xpath, DOMElement $paragraph, string $text, bool $partyColumn = false): void
    {
        $templateProperties = $xpath->query('./w:r/w:rPr', $paragraph)->item(0);
        foreach (iterator_to_array($paragraph->childNodes) as $child) {
            if (! ($child instanceof DOMElement && $child->namespaceURI === self::WORD_NS && $child->localName === 'pPr')) {
                $paragraph->removeChild($child);
            }
        }

        $lines = preg_split('/\r\n|\r|\n/', $text) ?: [''];
        $expectPartyName = true;
        foreach ($lines as $index => $line) {
            $run = $document->createElementNS(self::WORD_NS, 'w:r');
            $runProperties = $templateProperties?->cloneNode(true) ?: $document->createElementNS(self::WORD_NS, 'w:rPr');
            $this->setRunSize($document, $runProperties, 18);
            if ($partyColumn) {
                $this->setRunFont($document, $runProperties, 'Bookman Old Style');
                $isPartyName = trim($line) !== '' && $expectPartyName;
                $this->setRunBold($document, $runProperties, $isPartyName);
                $expectPartyName = trim($line) === '';
            }
            $run->appendChild($runProperties);
            if ($index > 0) {
                $run->appendChild($document->createElementNS(self::WORD_NS, 'w:br'));
            }
            $textNode = $document->createElementNS(self::WORD_NS, 'w:t');
            $textNode->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:space', 'preserve');
            $textNode->appendChild($document->createTextNode($line));
            $run->appendChild($textNode);
            $paragraph->appendChild($run);
        }
    }

    private function setRunSize(DOMDocument $document, DOMElement $properties, int $halfPoints): void
    {
        foreach (['sz', 'szCs'] as $name) {
            $size = $properties->getElementsByTagNameNS(self::WORD_NS, $name)->item(0);
            if (! $size) {
                $size = $document->createElementNS(self::WORD_NS, 'w:'.$name);
                $properties->appendChild($size);
            }
            $size->setAttributeNS(self::WORD_NS, 'w:val', (string) $halfPoints);
        }
    }

    private function setRunFont(DOMDocument $document, DOMElement $properties, string $font): void
    {
        $fonts = $properties->getElementsByTagNameNS(self::WORD_NS, 'rFonts')->item(0);
        if (! $fonts) {
            $fonts = $document->createElementNS(self::WORD_NS, 'w:rFonts');
            $properties->insertBefore($fonts, $properties->firstChild);
        }
        foreach (['ascii', 'hAnsi', 'eastAsia', 'cs'] as $attribute) {
            $fonts->setAttributeNS(self::WORD_NS, 'w:'.$attribute, $font);
        }
    }

    private function setRunBold(DOMDocument $document, DOMElement $properties, bool $bold): void
    {
        $boldProperty = $properties->getElementsByTagNameNS(self::WORD_NS, 'b')->item(0);
        if ($bold && ! $boldProperty) {
            $properties->appendChild($document->createElementNS(self::WORD_NS, 'w:b'));
        } elseif ($bold) {
            $boldProperty->removeAttributeNS(self::WORD_NS, 'val');
            $boldProperty->removeAttribute('w:val');
        } elseif (! $bold && $boldProperty) {
            $properties->removeChild($boldProperty);
        }
    }
}
