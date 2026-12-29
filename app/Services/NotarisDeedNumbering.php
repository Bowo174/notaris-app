<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class NotarisDeedNumbering
{
    /** @param iterable<array{id: int, deed_date: CarbonInterface|string}> $deeds
     * @return array<int, array{annual_number: int, monthly_number: int}>
     */
    public function forYear(iterable $deeds): array
    {
        $rows = collect($deeds)->sort(function ($left, $right) {
            $leftDate = $left['deed_date'] instanceof CarbonInterface ? $left['deed_date']->toDateString() : (string) $left['deed_date'];
            $rightDate = $right['deed_date'] instanceof CarbonInterface ? $right['deed_date']->toDateString() : (string) $right['deed_date'];

            return [$leftDate, $left['id']] <=> [$rightDate, $right['id']];
        });

        $monthly = [];
        $numbers = [];
        foreach ($rows->values() as $index => $deed) {
            $date = $deed['deed_date'] instanceof CarbonInterface ? $deed['deed_date'] : CarbonImmutable::parse($deed['deed_date']);
            $month = $date->format('Y-m');
            $monthly[$month] = ($monthly[$month] ?? 0) + 1;
            $numbers[$deed['id']] = ['annual_number' => $index + 1, 'monthly_number' => $monthly[$month]];
        }

        return $numbers;
    }
}
