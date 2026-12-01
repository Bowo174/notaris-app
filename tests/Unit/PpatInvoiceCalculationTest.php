<?php

namespace Tests\Unit;

use App\Http\Controllers\PpatInvoiceController;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class PpatInvoiceCalculationTest extends TestCase
{
    public function test_it_calculates_flat_and_percentage_fee_rows_and_sums_invoice_total(): void
    {
        $controller = new PpatInvoiceController;
        $calculate = new ReflectionMethod($controller, 'calculateItems');

        $result = $calculate->invoke($controller, [
            ['description' => 'Jasa akta', 'price' => 1500000, 'rate' => null, 'payer' => 'penjual'],
            ['description' => 'PPh', 'price' => 10000000, 'rate' => 2.5, 'payer' => 'penjual'],
            ['description' => 'BPHTB', 'price' => 20000000, 'rate' => 5, 'payer' => 'pembeli'],
            ['description' => 'Biaya admin', 'price' => 250000, 'rate' => null, 'payer' => 'lainnya'],
        ]);

        $this->assertSame([1500000, 250000, 1000000, 250000], array_column($result, 'amount'));
        $this->assertSame(3000000, array_sum(array_column($result, 'amount')));
    }

    public function test_it_calculates_transaction_from_njop_areas_and_znt_multiplier(): void
    {
        $controller = new PpatInvoiceController;
        $calculate = new ReflectionMethod($controller, 'calculateTransactionValue');

        $znt = $calculate->invoke($controller, 50000, 100, 100000, 50, 1);
        $nonZnt = $calculate->invoke($controller, 50000, 100, 100000, 50, 2);

        $this->assertSame(10000000, $znt);
        $this->assertSame(20000000, $nonZnt);
    }
}
