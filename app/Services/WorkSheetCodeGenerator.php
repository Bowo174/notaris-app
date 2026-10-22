<?php

namespace App\Services;

use Carbon\CarbonInterface;

class WorkSheetCodeGenerator
{
    public function generate(CarbonInterface $deedDate): string
    {
        $letters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $suffix = '';

        for ($index = 0; $index < 5; $index++) {
            $suffix .= $letters[random_int(0, strlen($letters) - 1)];
        }

        return 'PHB-'.$deedDate->format('dmY').'-'.$suffix;
    }
}
