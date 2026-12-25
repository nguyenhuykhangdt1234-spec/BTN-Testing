<?php

namespace App\Services;

use App\Support\DefectSwitch;

class TuitionCalculator
{
    public const PRICE_PER_CREDIT = 450_000;

    /** @return array{base: int, creditBalance: int, total: int} */
    public function calculate(int $credits, int $creditBalance = 0): array
    {
        $base = max(0, $credits) * self::PRICE_PER_CREDIT;
        $creditBalance = max(0, $creditBalance);
        $appliedBalance = (new DefectSwitch)->active('unit_credit_balance_rounding')
            ? intdiv($creditBalance, 100_000) * 100_000
            : $creditBalance;
        $total = max(0, $base - $appliedBalance);

        return compact('base', 'creditBalance', 'total');
    }
}
