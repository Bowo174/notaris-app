<?php

namespace Tests\Unit;

use App\Models\NotarisAppearer;
use App\Models\NotarisDeed;
use App\Models\Order;
use App\Services\NotarisMonthlyReportDocument;
use Illuminate\Support\Carbon;
use PhpOffice\PhpWord\IOFactory;
use Tests\TestCase;

class NotarisMonthlyReportDocumentTest extends TestCase
{
    public function test_it_builds_a_word_report_with_the_register_columns_and_period(): void
    {
        $deed = new NotarisDeed([
            'monthly_number' => 12,
            'deed_date' => '2026-12-05',
            'deed_nature' => 'Pendirian',
        ]);
        $deed->setRelation('appearers', collect([new NotarisAppearer(['name' => 'Nama Uji'])]));
        $deed->setRelation('order', new Order(['related_parties' => 'Pihak yang diwakili']));

        $document = app(NotarisMonthlyReportDocument::class)->build(collect([$deed]), '2026-12');
        $path = tempnam(sys_get_temp_dir(), 'notaris-report-').'.docx';

        try {
            IOFactory::createWriter($document, 'Word2007')->save($path);
            $loaded = IOFactory::load($path);
            $text = '';
            foreach ($loaded->getSections() as $section) {
                foreach ($section->getElements() as $element) {
                    if (method_exists($element, 'getText')) $text .= ' '.$element->getText();
                    if (method_exists($element, 'getRows')) {
                        foreach ($element->getRows() as $row) foreach ($row->getCells() as $cell) {
                            foreach ($cell->getElements() as $cellElement) if (method_exists($cellElement, 'getText')) $text .= ' '.$cellElement->getText();
                        }
                    }
                }
            }

            $this->assertStringContainsString('LAPORAN BULANAN', $text);
            $this->assertStringContainsString('Periode: Desember 2026', $text);
            $this->assertStringContainsString('Nomor Urut', $text);
            $this->assertStringContainsString('Nomor Bulanan', $text);
            $this->assertStringContainsString('Nama penghadap dan atau yang diwakili / kuasa', $text);
            $this->assertStringContainsString('Pihak yang diwakili', $text);
            $this->assertStringNotContainsString('Nomor Tahunan', $text);
        } finally {
            @unlink($path);
            @unlink(substr($path, 0, -5));
        }
    }
}
