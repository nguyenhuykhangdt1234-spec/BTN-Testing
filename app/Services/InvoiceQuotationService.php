<?php

namespace App\Services;

class InvoiceQuotationService
{
    public function __construct(
        private readonly TuitionCalculator $tuition,
        private readonly InstallmentCalculator $installments,
    ) {}

    /**
     * @return array{base: int, creditBalance: int, total: int, installments: array<int, int>}
     */
    public function quote(
        int $credits,
        int $creditBalance = 0,
        int $numberOfInstallments = 1,
    ): array {
        $amounts = $this->tuition->calculate($credits, $creditBalance);

        return [
            ...$amounts,
            'installments' => $this->installments->split($amounts['total'], $numberOfInstallments),
        ];
    }
}
