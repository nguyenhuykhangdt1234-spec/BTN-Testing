<?php

namespace App\Services;

class TuitionCalculator
{
    public const PRICE_PER_CREDIT = 450_000;

    /** @return array{base: int, creditBalance: int, total: int} */
    public function calculate(int $credits, int $creditBalance = 0): array
    {
        $base = max(0, $credits) * self::PRICE_PER_CREDIT;
        $creditBalance = max(0, $creditBalance);
        $total = max(0, $base - $creditBalance);

        return compact('base', 'creditBalance', 'total');
    }
}
