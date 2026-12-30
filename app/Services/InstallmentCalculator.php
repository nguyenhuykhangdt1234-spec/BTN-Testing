<?php

namespace App\Services;

use InvalidArgumentException;

class InstallmentCalculator
{
    /** @return array<int, int> */
    public function split(int $totalAmount, int $numberOfInstallments): array
    {
        if ($totalAmount < 0) {
            throw new InvalidArgumentException('Tổng số tiền không được âm.');
        }
        if ($numberOfInstallments < 1 || $numberOfInstallments > 12) {
            throw new InvalidArgumentException('Số đợt phải nằm trong khoảng từ 1 đến 12.');
        }

        $baseAmount = intdiv($totalAmount, $numberOfInstallments);
        $remainder = $totalAmount % $numberOfInstallments;
        $installments = [];

        for ($index = 0; $index < $numberOfInstallments; $index++) {
            $installments[] = $baseAmount + ($index < $remainder ? 1 : 0);
        }

        return $installments;
    }
}
