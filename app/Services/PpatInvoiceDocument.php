<?php

namespace App\Services;

use App\Models\Invoice;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

class PpatInvoiceDocument
{
    public function generate(Invoice $invoice): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP ZIP belum aktif.');
        }

        $template = resource_path('templates/RINCIAN_BIAYA.docx');
        if (! is_file($template)) {
            throw new RuntimeException('Template rincian biaya tidak ditemukan.');
        }

        $temporaryBase = tempnam(sys_get_temp_dir(), 'invoice-');
        $path = $temporaryBase.'.docx';
        @unlink($temporaryBase);
        copy($template, $path);
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            @unlink($path);
            throw new RuntimeException('Template Word tidak dapat dibuka.');
        }

        $xml = $zip->getFromName('word/document.xml');
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = true;
        $dom->formatOutput = false;
        if (! $xml || ! $dom->loadXML($xml, LIBXML_NONET)) {
            $zip->close();
            @unlink($path);
            throw new RuntimeException('Isi template Word tidak valid.');
        }
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
        $tables = $xpath->query('//w:body/w:tbl');
        if ($tables->length < 3) {
            $zip->close();
            @unlink($path);
            throw new RuntimeException('Struktur tabel template rincian biaya berubah.');
        }

        $identityTable = $tables->item(0);
        $headerRows = $xpath->query('./w:tr', $tables->item(0));
        $headerValues = [[$invoice->seller_name ?: '-', $invoice->invoice_number], [$invoice->buyer_name ?: '-', $invoice->invoice_date->format('d/m/Y')], [$invoice->transaction_name, $invoice->certificate_number ?: '-']];
        $firstRowCells = $xpath->query('./w:tc', $headerRows->item(0));
        $headerColumnCount = $firstRowCells->length;
        if ($headerColumnCount === 4) {
            $this->ensureSixColumnHeader($xpath, $identityTable);
            $headerColumnCount = 6;
            $headerRows = $xpath->query('./w:tr', $identityTable);
        } elseif (! in_array($headerColumnCount, [5, 6], true)) {
            $zip->close();
            @unlink($path);
            throw new RuntimeException('Tabel identitas template harus memiliki lima atau enam kolom.');
        }
        $this->removeTableBorders($xpath, $identityTable);
        foreach ($headerValues as $rowIndex => [$left, $right]) {
            $cells = $xpath->query('./w:tc', $headerRows->item($rowIndex));
            if ($headerColumnCount === 5) {
                // Template terbaru menaruh tanda titik dua dan nilai dalam satu sel.
                $this->setCell($xpath, $cells->item(2), ': '.($left ?: '-'));
                $this->setCell($xpath, $cells->item(4), ': '.($right ?: '-'));
            } else {
                $this->setCell($xpath, $cells->item(2), $left ?: '-');
                $this->setCell($xpath, $cells->item(5), $right ?: '-');
            }
        }

        $detailTable = $tables->item(1);
        $rows = $xpath->query('./w:tr', $detailTable);
        $subtotalRow = null;
        $prototype = $rows->item(1);
        foreach ($rows as $row) {
            if (str_contains($row->textContent, 'SUB TOTAL')) {
                $subtotalRow = $row;
                break;
            }
        }
        if (! $subtotalRow || ! $prototype) {
            $zip->close();
            @unlink($path);
            throw new RuntimeException('Baris rincian template tidak ditemukan.');
        }
        foreach (iterator_to_array($rows) as $row) {
            if ($row !== $rows->item(0) && $row !== $subtotalRow) {
                $detailTable->removeChild($row);
            }
        }

        $sellerTotal = $buyerTotal = 0;
        foreach ($invoice->items as $index => $item) {
            $row = $prototype->cloneNode(true);
            $cells = $xpath->query('./w:tc', $row);
            $this->setCell($xpath, $cells->item(0), ($index + 1).'.');
            $this->setCell($xpath, $cells->item(1), $item->description);
            $this->setCell($xpath, $cells->item(2), $item->rate === null ? $this->rupiah($item->price) : $this->rupiah($item->price));
            $this->setCell($xpath, $cells->item(3), $item->rate === null ? '' : $this->decimal($item->rate));
            $this->setCell($xpath, $cells->item(4), $this->rupiah($item->amount));
            $detailTable->insertBefore($row, $subtotalRow);
            if ($item->payer === 'penjual') {
                $sellerTotal += $item->amount;
            }
            if ($item->payer === 'pembeli') {
                $buyerTotal += $item->amount;
            }
        }
        $subtotalCells = $xpath->query('./w:tc', $subtotalRow);
        $this->setCell($xpath, $subtotalCells->item(2), $this->rupiah($invoice->total_amount));

        $summaryRows = $xpath->query('./w:tr', $tables->item(2));
        $paid = (int) $invoice->payments->sum('amount');
        foreach ([[$invoice->total_amount], [$paid], [max(0, $invoice->total_amount - $paid)]] as $i => $values) {
            $cells = $xpath->query('./w:tc', $summaryRows->item($i));
            $this->setCell($xpath, $cells->item($cells->length - 1), $this->rupiah($values[0]));
        }

        $landNjop = $invoice->land_area * $invoice->land_njop_rate;
        $buildingNjop = $invoice->building_area * $invoice->building_njop_rate;
        $paymentAnchor = null;
        foreach ($xpath->query('//w:body/w:p') as $paragraph) {
            $text = $paragraph->textContent;
            if (str_starts_with($text, 'NJOP Tanah')) {
                $this->setParagraph($xpath, $paragraph, 'NJOP Tanah = '.$this->rupiah($invoice->land_njop_rate).'/m²');
            } elseif (str_starts_with($text, 'NJOP Bangunan')) {
                $this->setParagraph($xpath, $paragraph, 'NJOP Bangunan = '.$this->rupiah($invoice->building_njop_rate).'/m²');
            } elseif (str_starts_with($text, 'Luas Tanah')) {
                $this->setParagraph($xpath, $paragraph, 'Luas Tanah = '.$invoice->land_area.' m² x '.$this->rupiah($invoice->land_njop_rate).' = '.$this->rupiah($landNjop));
            } elseif (str_starts_with($text, 'Luas Bangunan')) {
                $this->setParagraph($xpath, $paragraph, 'Luas Bangunan = '.$invoice->building_area.' m² x '.$this->rupiah($invoice->building_njop_rate).' = '.$this->rupiah($buildingNjop));
            } elseif (str_starts_with($text, 'Nilai Transaksi')) {
                $this->setParagraph($xpath, $paragraph, 'Nilai Transaksi = '.$this->rupiah($invoice->transaction_value));
            } elseif (str_starts_with($text, 'Jenis :')) {
                $this->setParagraph($xpath, $paragraph, 'Jenis : '.($invoice->transaction_name ?: $invoice->orderProcess?->name_snapshot ?: $invoice->workSheet?->service_name_snapshot));
            } elseif (str_starts_with($text, 'Penjual')) {
                $rows = $invoice->items->where('payer', 'penjual')->keys()->map(fn ($index) => $index + 1)->implode(', ');
                $this->setParagraph($xpath, $paragraph, 'Penjual '.($rows ?: '-').' = '.$this->rupiah($sellerTotal));
            } elseif (str_starts_with($text, 'Pembeli')) {
                $rows = $invoice->items->where('payer', 'pembeli')->keys()->map(fn ($index) => $index + 1)->implode(', ');
                $this->setParagraph($xpath, $paragraph, 'Pembeli '.($rows ?: '-').' = '.$this->rupiah($buyerTotal));
                $paymentAnchor = $paragraph;
            } elseif (str_starts_with($text, 'Catatan :')) {
                $this->setParagraph($xpath, $paragraph, 'Catatan : '.$invoice->notes);
            } elseif (str_starts_with(trim($text), '=') && str_contains($text, 'bulatkan')) {
                $this->setParagraph($xpath, $paragraph, '');
            }
        }

        if ($paymentAnchor) {
            $history = ['Riwayat Pembayaran:'];
            if ($invoice->payments->isEmpty()) {
                $history[] = 'Belum ada pembayaran.';
            } else {
                foreach ($invoice->payments as $index => $payment) {
                    $line = ($index + 1).'. '.$payment->payment_date->format('d/m/Y').' - '.$this->rupiah((int) $payment->amount);
                    if (filled($payment->note)) {
                        $line .= ' ('.$payment->note.')';
                    }
                    $history[] = $line;
                }
            }

            foreach ($history as $line) {
                $paragraph = $paymentAnchor->cloneNode(true);
                $this->setParagraph($xpath, $paragraph, $line);
                $paymentAnchor->parentNode->insertBefore($paragraph, $paymentAnchor->nextSibling);
                $paymentAnchor = $paragraph;
            }
        }

        $zip->addFromString('word/document.xml', $dom->saveXML());
        $zip->close();

        return $path;
    }

    public function filename(Invoice $invoice): string
    {
        $name = Str::slug($invoice->buyer_name ?: $invoice->order?->client_name_snapshot ?: 'pemohon');
        $type = Str::slug($invoice->transaction_name ?: $invoice->orderProcess?->name_snapshot ?: $invoice->workSheet?->service_name_snapshot ?: 'proses');

        return "Rincian-Biaya-{$name}-{$type}-{$invoice->invoice_date->format('Y-m-d')}.docx";
    }

    private function setCell(\DOMXPath $xpath, \DOMElement $cell, string $value): void
    {
        $texts = $xpath->query('.//w:t', $cell);
        if ($texts->length === 0) {
            $paragraph = $xpath->query('./w:p', $cell)->item(0);
            if (! $paragraph) {
                $paragraph = $cell->ownerDocument->createElementNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 'w:p');
                $cell->appendChild($paragraph);
            }
            $run = $cell->ownerDocument->createElementNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 'w:r');
            $previousCell = $xpath->query('./preceding-sibling::w:tc[1]', $cell)->item(0);
            if ($previousCell) {
                $runProperties = $xpath->query('.//w:rPr', $previousCell)->item(0);
                if ($runProperties) {
                    $run->appendChild($runProperties->cloneNode(true));
                }
            }
            $text = $cell->ownerDocument->createElementNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 'w:t');
            $text->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:space', 'preserve');
            $text->appendChild($cell->ownerDocument->createTextNode($value));
            $run->appendChild($text);
            $paragraph->appendChild($run);

            return;
        }
        $texts->item(0)->nodeValue = $value;
        $texts->item(0)->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:space', 'preserve');
        for ($i = 1; $i < $texts->length; $i++) {
            $texts->item($i)->nodeValue = '';
        }
    }

    private function setParagraph(\DOMXPath $xpath, \DOMElement $paragraph, string $value): void
    {
        $texts = $xpath->query('.//w:t', $paragraph);
        if ($texts->length === 0) {
            return;
        }
        $texts->item(0)->nodeValue = $value;
        $texts->item(0)->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:space', 'preserve');
        for ($i = 1; $i < $texts->length; $i++) {
            $texts->item($i)->nodeValue = '';
        }
    }

    private function removeTableBorders(\DOMXPath $xpath, \DOMElement $table): void
    {
        $properties = $xpath->query('./w:tblPr', $table)->item(0);
        if (! $properties) {
            return;
        }
        $existing = $xpath->query('./w:tblBorders', $properties)->item(0);
        if ($existing) {
            $properties->removeChild($existing);
        }

        $document = $table->ownerDocument;
        $borders = $document->createElementNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 'w:tblBorders');
        foreach (['top', 'left', 'bottom', 'right', 'insideH', 'insideV'] as $edge) {
            $border = $document->createElementNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 'w:'.$edge);
            $border->setAttributeNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 'w:val', 'nil');
            $borders->appendChild($border);
        }

        $next = $xpath->query('./w:shd | ./w:tblLayout | ./w:tblCellMar | ./w:tblLook | ./w:tblCaption | ./w:tblDescription | ./w:tblPrChange', $properties)->item(0);
        if ($next) {
            $properties->insertBefore($borders, $next);
        } else {
            $properties->appendChild($borders);
        }
    }

    private function ensureSixColumnHeader(\DOMXPath $xpath, \DOMElement $table): void
    {
        $rows = $xpath->query('./w:tr', $table);
        if (! $rows->length || $xpath->query('./w:tc', $rows->item(0))->length === 6) {
            return;
        }

        $grid = $xpath->query('./w:tblGrid/w:gridCol', $table);
        if ($grid->length !== 4 || $xpath->query('./w:tc', $rows->item(0))->length !== 4) {
            throw new RuntimeException('Header template harus memiliki empat atau enam kolom.');
        }

        $widths = [];
        foreach ($grid as $column) {
            $widths[] = (int) $column->getAttributeNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 'w');
        }
        $colonWidths = [282, 283];
        $newWidths = [$widths[0], $colonWidths[0], $widths[1] - $colonWidths[0], $widths[2], $colonWidths[1], $widths[3] - $colonWidths[1]];
        $document = $table->ownerDocument;
        $gridElement = $xpath->query('./w:tblGrid', $table)->item(0);
        foreach (iterator_to_array($grid) as $column) {
            $gridElement->removeChild($column);
        }
        foreach ($newWidths as $width) {
            $column = $document->createElementNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 'w:gridCol');
            $column->setAttributeNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 'w:w', (string) $width);
            $gridElement->appendChild($column);
        }

        foreach ($rows as $row) {
            $cells = $xpath->query('./w:tc', $row);
            $sellerLabel = $cells->item(0);
            $leftCell = $cells->item(1);
            $invoiceLabel = $cells->item(2);
            $rightCell = $cells->item(3);
            $leftValue = preg_replace('/^\s*:\s*/u', '', $leftCell->textContent);
            $rightValue = preg_replace('/^\s*:\s*/u', '', $rightCell->textContent);
            $leftValueCell = $leftCell->cloneNode(true);
            $rightValueCell = $rightCell->cloneNode(true);

            $this->setCellWidth($xpath, $leftCell, $newWidths[1]);
            $this->setCell($xpath, $leftCell, ':');
            $this->setCellWidth($xpath, $leftValueCell, $newWidths[2]);
            $this->setCell($xpath, $leftValueCell, $leftValue);

            $this->setCellWidth($xpath, $rightCell, $newWidths[4]);
            $this->setCell($xpath, $rightCell, ':');
            $this->setCellWidth($xpath, $rightValueCell, $newWidths[5]);
            $this->setCell($xpath, $rightValueCell, $rightValue);

            foreach ([$sellerLabel, $leftCell, $invoiceLabel, $rightCell] as $cell) {
                $row->removeChild($cell);
            }
            foreach ([$sellerLabel, $leftCell, $leftValueCell, $invoiceLabel, $rightCell, $rightValueCell] as $cell) {
                $row->appendChild($cell);
            }
        }
    }

    private function setCellWidth(\DOMXPath $xpath, \DOMElement $cell, int $width): void
    {
        $properties = $xpath->query('./w:tcPr', $cell)->item(0);
        if (! $properties) {
            $properties = $cell->ownerDocument->createElementNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 'w:tcPr');
            $cell->insertBefore($properties, $cell->firstChild);
        }
        $cellWidth = $xpath->query('./w:tcW', $properties)->item(0);
        if (! $cellWidth) {
            $cellWidth = $cell->ownerDocument->createElementNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 'w:tcW');
            $properties->insertBefore($cellWidth, $properties->firstChild);
        }
        $cellWidth->setAttributeNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 'w:w', (string) $width);
        $cellWidth->setAttributeNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 'w:type', 'dxa');
    }

    private function rupiah(int $value): string
    {
        return 'Rp. '.number_format($value, 0, ',', '.');
    }

    private function decimal(float $value): string
    {
        return rtrim(rtrim(number_format($value, 4, ',', '.'), '0'), ',');
    }
}
