<?php

namespace Tests\Unit;

use App\Models\NotarisAppearer;
use App\Models\NotarisDeed;
use App\Models\Order;
use App\Services\NotarisMonthlyReportDocument;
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

        $path = app(NotarisMonthlyReportDocument::class)->build(collect([$deed]), '2026-12');

        try {
            $zip = new \ZipArchive;
            $this->assertTrue($zip->open($path) === true);
            $xml = $zip->getFromName('word/document.xml');
            $zip->close();
            $this->assertIsString($xml);

            $document = new \DOMDocument;
            $this->assertTrue($document->loadXML($xml));
            $xpath = new \DOMXPath($document);
            $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
            $text = implode(' ', array_map(
                fn (\DOMNode $node) => $node->nodeValue,
                iterator_to_array($xpath->query('//w:t')),
            ));

            $this->assertStringContainsString('LAPORAN BULANAN', $text);
            $this->assertStringContainsString('Bulan Desember Tahun 2026', $text);
            $this->assertStringContainsString('Nomor Urut', $text);
            $this->assertStringContainsString('Nomor Bulanan', $text);
            $this->assertStringContainsString('Nama penghadap dan atau yang diwakili / kuasa', $text);
            $this->assertStringContainsString('Pihak yang diwakili', $text);
            $this->assertStringNotContainsString('Nomor Tahunan', $text);
        } finally {
            @unlink($path);
        }
    }
}
