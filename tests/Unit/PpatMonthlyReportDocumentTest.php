<?php

namespace Tests\Unit;

use App\Models\Order;
use App\Models\WorkSheet;
use App\Services\PpatMonthlyReportDocument;
use Tests\TestCase;
use ZipArchive;

class PpatMonthlyReportDocumentTest extends TestCase
{
    public function test_it_fills_the_new_monthly_template_and_keeps_the_requested_blank_columns(): void
    {
        $sheet = new WorkSheet([
            'deed_number' => '12/2026',
            'deed_date' => '2026-07-15',
            'service_name_snapshot' => 'AJB',
            'parties' => [
                ['people' => [['name' => 'Pihak Pertama', 'address' => 'Jl. Mawar', 'identity' => '123']]],
                ['people' => [['name' => 'Pihak Kedua', 'address' => 'Jl. Melati', 'identity' => '456']]],
            ],
            'certificate_details' => 'SHM No. 10',
            'land_location' => 'Desa Sukamaju, Kecamatan Jatibarang',
            'land_area' => '120 m²',
            'building_area' => '80 m²',
            'transaction_value' => 250000000,
            'pbb_amount' => '32.14.280.004.022-0113.0',
            'pph_date' => '2026-07-03',
            'pph_amount' => 2500000,
            'bphtb_date' => '2026-07-04',
            'bphtb_amount' => 5000000,
        ]);
        $sheet->setRelation('order', new Order(['object_location' => 'Desa Sukamaju']));

        $report = app(PpatMonthlyReportDocument::class);
        $path = tempnam(storage_path('app'), 'monthly-test-');
        $this->assertNotFalse($path);
        copy(resource_path('templates/TEMPLATE_RINGKASAN_LEMBARKERJA.docx'), $path);

        try {
            $populate = new \ReflectionMethod($report, 'populate');
            $populate->invoke($report, $path, [$sheet], 'Juli 2026', '21 Oktober 2026');

            $archive = new ZipArchive;
            $this->assertTrue($archive->open($path));
            $document = $archive->getFromName('word/document.xml');
            $archive->close();

            $this->assertNotFalse($document);
            $xml = new \DOMDocument;
            $this->assertTrue($xml->loadXML($document));
            $xpath = new \DOMXPath($xml);
            $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
            $cells = $xpath->query('(//w:body/w:tbl/w:tr)[4]/w:tc');
            $values = [];
            foreach ($cells as $cell) {
                $values[] = implode('', array_map(
                    fn ($text) => $text->textContent,
                    iterator_to_array($xpath->query('.//w:t', $cell)),
                ));
            }

            $this->assertCount(18, $values);
            $this->assertSame('', $values[0]);
            $this->assertSame('12/2026', $values[1]);
            $this->assertSame('15-07-2026', $values[2]);
            $this->assertSame('AJB', $values[3]);
            $this->assertStringContainsString('Pihak Pertama', $values[4]);
            $this->assertStringContainsString('Pihak Kedua', $values[5]);
            $this->assertSame('Desa Sukamaju, Kecamatan Jatibarang', $values[7]);
            $this->assertSame('120 m²', $values[8]);
            $this->assertSame('80 m²', $values[9]);
            $this->assertSame('250.000.000', $values[10]);
            $this->assertSame('32.14.280.004.022-0113.0', $values[11]);
            $this->assertSame('', $values[12]);
            $this->assertSame('03-07-2026', $values[13]);
            $this->assertSame('2.500.000', $values[14]);
            $this->assertSame('04-07-2026', $values[15]);
            $this->assertSame('5.000.000', $values[16]);
            $this->assertSame('', $values[17]);
            $this->assertStringContainsString('Bulan : Juli 2026', $document);
            $this->assertStringContainsString('Tanggal : 21 Oktober 2026', $document);

            foreach ($xpath->query('(//w:body/w:tbl/w:tr)[4]/w:tc[position() > 1]/w:p/w:r') as $run) {
                $size = $xpath->query('./w:rPr/w:sz', $run)->item(0);
                $this->assertSame('18', $size?->getAttributeNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 'val'));
            }

            $partyNameRun = $xpath->query('(//w:body/w:tbl/w:tr)[4]/w:tc[5]/w:p/w:r[1]')->item(0);
            $this->assertSame('Bookman Old Style', $xpath->query('./w:rPr/w:rFonts', $partyNameRun)->item(0)?->getAttributeNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 'ascii'));
            $this->assertNotNull($xpath->query('./w:rPr/w:b', $partyNameRun)->item(0));

            $partyAddressRun = $xpath->query('(//w:body/w:tbl/w:tr)[4]/w:tc[5]/w:p/w:r[2]')->item(0);
            $this->assertSame('Bookman Old Style', $xpath->query('./w:rPr/w:rFonts', $partyAddressRun)->item(0)?->getAttributeNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 'ascii'));
            $this->assertNull($xpath->query('./w:rPr/w:b', $partyAddressRun)->item(0));
        } finally {
            @unlink($path);
        }
    }
}
