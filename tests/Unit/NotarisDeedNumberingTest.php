<?php

namespace Tests\Unit;

use App\Services\NotarisDeedNumbering;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class NotarisDeedNumberingTest extends TestCase
{
    #[Test]
    public function it_assigns_yearly_and_monthly_numbers_in_chronological_order(): void
    {
        $numbers = (new NotarisDeedNumbering())->forYear([
            ['id' => 30, 'deed_date' => '2026-12-02'],
            ['id' => 10, 'deed_date' => '2026-11-30'],
            ['id' => 20, 'deed_date' => '2026-12-01'],
        ]);

        self::assertSame(['annual_number' => 1, 'monthly_number' => 1], $numbers[10]);
        self::assertSame(['annual_number' => 2, 'monthly_number' => 1], $numbers[20]);
        self::assertSame(['annual_number' => 3, 'monthly_number' => 2], $numbers[30]);
    }
}
