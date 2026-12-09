<?php

namespace App\Services;

use Illuminate\Support\Collection;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\SimpleType\Jc;

class NotarisMonthlyReportDocument
{
    public function build(Collection $deeds, string $month): PhpWord
    {
        $word = new PhpWord();
        $word->setDefaultFontName('Times New Roman');
        $word->setDefaultFontSize(10);
        $section = $word->addSection([
            'orientation' => 'landscape',
            'marginTop' => 900,
            'marginBottom' => 900,
            'marginLeft' => 900,
            'marginRight' => 900,
        ]);

        $section->addText('LAPORAN BULANAN', ['bold' => true, 'size' => 14], ['alignment' => Jc::CENTER, 'spaceAfter' => 2]);
        $section->addText('BUKU DAFTAR AKTA NOTARIS', ['bold' => true, 'size' => 12], ['alignment' => Jc::CENTER, 'spaceAfter' => 2]);
        $monthNames = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        [$year, $monthNumber] = explode('-', $month);
        $section->addText('Periode: '.$monthNames[(int) $monthNumber - 1].' '.$year, [], ['alignment' => Jc::CENTER, 'spaceAfter' => 12]);

        $table = $section->addTable([
            'borderSize' => 6,
            'borderColor' => '000000',
            'cellMargin' => 70,
            'layout' => 'fixed',
        ]);
        $headers = ['Nomor Urut', 'Nomor Bulanan', 'Tanggal Akta', 'Sifat Akta', 'Nama penghadap dan atau yang diwakili / kuasa'];
        $widths = [1250, 1500, 1700, 2500, 7300];
        $headerStyle = ['bold' => true, 'size' => 9];
        $cellStyle = ['valign' => 'center'];

        $table->addRow(420, ['tblHeader' => true]);
        foreach ($headers as $index => $header) {
            $table->addCell($widths[$index], $cellStyle + ['bgColor' => 'E8ECF4'])->addText($header, $headerStyle, ['alignment' => Jc::CENTER]);
        }

        foreach ($deeds->values() as $index => $deed) {
            $people = $deed->appearers->pluck('name')->filter()->implode(', ');
            $represented = trim((string) $deed->order?->related_parties);
            $partyText = collect([$people, $represented])->filter()->implode("\n");
            $table->addRow(null, ['cantSplit' => true]);
            $table->addCell($widths[0], $cellStyle)->addText((string) ($index + 1), [], ['alignment' => Jc::CENTER]);
            $table->addCell($widths[1], $cellStyle)->addText((string) $deed->monthly_number, [], ['alignment' => Jc::CENTER]);
            $table->addCell($widths[2], $cellStyle)->addText($deed->deed_date->format('d/m/Y'), [], ['alignment' => Jc::CENTER]);
            $table->addCell($widths[3], $cellStyle)->addText($deed->deed_nature);
            $table->addCell($widths[4], $cellStyle)->addText($partyText);
        }

        if ($deeds->isEmpty()) {
            $table->addRow();
            $table->addCell(array_sum($widths), $cellStyle)->addText('Tidak ada data akta pada periode ini.', [], ['alignment' => Jc::CENTER]);
        }

        return $word;
    }
}
