<?php

namespace Tests\Unit;

use App\Services\WorkSheetCodeGenerator;
use Carbon\Carbon;
use Tests\TestCase;

class WorkSheetCodeGeneratorTest extends TestCase
{
    public function test_it_generates_a_phb_code_from_the_manual_deed_date_and_five_random_letters(): void
    {
        $date = Carbon::create(2026, 10, 16);
        $code = app(WorkSheetCodeGenerator::class)->generate($date);

        $this->assertMatchesRegularExpression('/^PHB-\d{8}-[A-Z]{5}$/', $code);
        $this->assertSame('16102026', substr($code, 4, 8));
    }
}
