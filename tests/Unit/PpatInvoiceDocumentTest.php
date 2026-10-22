<?php

namespace Tests\Unit;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoicePayment;
use App\Models\Order;
use App\Models\WorkSheet;
use App\Services\PpatInvoiceDocument;
use Illuminate\Database\Eloquent\Collection;
use Tests\TestCase;

class PpatInvoiceDocumentTest extends TestCase
{
    public function test_it_generates_invoice_word_with_worksheet_items_and_payment_balance(): void
    {
        if (! class_exists(\ZipArchive::class)) $this->markTestSkipped('PHP ZIP is required.');

        $order = new Order(['order_code' => 'PHB-20261022-00001', 'client_name_snapshot' => 'Budi Santoso']);
        $sheet = new WorkSheet(['service_name_snapshot' => 'AJB']);
        $sheet->setRelation('order', $order);
        $invoice = new Invoice([
            'invoice_number' => 'INV-20261022-ABC123', 'invoice_date' => '2026-10-22',
            'seller_name' => 'Siti Penjual', 'buyer_name' => 'Budi Santoso', 'transaction_name' => 'AJB',
            'certificate_number' => 'SHM 123', 'land_area' => 100, 'building_area' => 30,
            'land_njop_rate' => 50000, 'building_njop_rate' => 250000, 'transaction_value' => 30000000,
            'total_amount' => 1500000,
        ]);
        $invoice->setRelation('order', $order);
        $invoice->setRelation('workSheet', $sheet);
        $invoice->setRelation('items', new Collection([
            new InvoiceItem(['description' => 'Biaya AJB', 'price' => 1000000, 'rate' => null, 'amount' => 1000000, 'payer' => 'penjual']),
            new InvoiceItem(['description' => 'PPh', 'price' => 20000000, 'rate' => 2.5, 'amount' => 500000, 'payer' => 'penjual']),
        ]));
        $invoice->setRelation('payments', new Collection([
            new InvoicePayment(['payment_date' => '2026-10-23', 'amount' => 300000, 'note' => 'DP']),
            new InvoicePayment(['payment_date' => '2026-10-25', 'amount' => 200000, 'note' => 'Cicilan pertama']),
        ]));

        $document = app(PpatInvoiceDocument::class);
        $path = $document->generate($invoice);
        try {
            $zip = new \ZipArchive();
            $this->assertTrue($zip->open($path) === true);
            $xml = $zip->getFromName('word/document.xml');
            $zip->close();
            $this->assertStringContainsString('INV-20261022-ABC123', $xml);
            $this->assertStringContainsString('AJB', $xml);
            $this->assertStringContainsString('Biaya AJB', $xml);
            $this->assertStringContainsString('500.000', $xml);
            $this->assertStringNotContainsString('53.000.000 (bulatkan', $xml);
            $this->assertStringContainsString('1.500.000', $xml);
            $this->assertStringContainsString('Riwayat Pembayaran:', $xml);
            $this->assertStringContainsString('23/10/2026 - Rp. 300.000 (DP)', $xml);
            $this->assertStringContainsString('25/10/2026 - Rp. 200.000 (Cicilan pertama)', $xml);
            $documentXml = new \DOMDocument();
            $documentXml->loadXML($xml);
            $xpath = new \DOMXPath($documentXml);
            $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
            $headerCells = $xpath->query('(//w:body/w:tbl)[1]/w:tr[1]/w:tc');
            $this->assertCount(6, $headerCells);
            $this->assertSame(['Nama Penjual', ':', 'Siti Penjual', 'No. Invoice', ':', 'INV-20261022-ABC123'], array_map(fn ($cell) => trim($cell->textContent), iterator_to_array($headerCells)));
            $this->assertSame('Nama Penjual', trim($headerCells->item(0)->textContent));
            $this->assertSame(':', trim($headerCells->item(1)->textContent));
            $this->assertSame('Siti Penjual', trim($headerCells->item(2)->textContent));
            $this->assertSame('No. Invoice', trim($headerCells->item(3)->textContent));
            $this->assertSame(':', trim($headerCells->item(4)->textContent));
            $this->assertSame('INV-20261022-ABC123', trim($headerCells->item(5)->textContent));
            $borders = $xpath->query('(//w:body/w:tbl)[1]/w:tblPr/w:tblBorders/*');
            $this->assertCount(6, $borders);
            foreach ($borders as $border) $this->assertSame('nil', $border->getAttributeNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 'val'));
            $this->assertSame(0, $xpath->query('(//w:body/w:tbl)[2]/w:tblPr/w:tblBorders')->length);
            $this->assertSame('Rincian-Biaya-budi-santoso-ajb-2026-10-22.docx', $document->filename($invoice));
        } finally {
            @unlink($path);
        }
    }
}
