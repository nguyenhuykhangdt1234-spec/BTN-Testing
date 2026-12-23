<?php

namespace App\Services;

class RegistrationSlipCreditPolicy
{
    /**
     * @param array<int, int> $credits Credits from active registrations of one student and one term.
     * @return array{allowed: bool, code: ?string, totalCredits: int, maxCredits: int}
     */
    public function evaluate(array $credits): array
    {
        $total = array_sum($credits);

        return [
            'allowed' => $credits !== [] && $total <= 30,
            'code' => $credits === []
                ? 'REG_EXPORT_EMPTY'
                : ($total > 30 ? 'REG_EXPORT_CREDIT_LIMIT' : null),
            'totalCredits' => $total,
            'maxCredits' => 30,
        ];
    }
}
