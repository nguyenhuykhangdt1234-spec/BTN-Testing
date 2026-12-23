<?php

namespace App\Services;

use App\Support\DefectSwitch;

class CreditLoadPolicy
{
    public const MAX_CREDITS_PER_TERM = 30;

    /**
     * @return array{allowed: bool, code: string|null, current_credits: int, requested_credits: int, total_credits: int, max_credits: int}
     */
    public function evaluate(int $currentCredits, int $requestedCredits): array
    {
        $totalCredits = $currentCredits + $requestedCredits;
        $validInput = $currentCredits >= 0 && $requestedCredits > 0;
        $withinLimit = (new DefectSwitch)->active('unit_credit_limit_comparison')
            ? $totalCredits < self::MAX_CREDITS_PER_TERM
            : $totalCredits <= self::MAX_CREDITS_PER_TERM;
        $allowed = $validInput && $withinLimit;

        return [
            'allowed' => $allowed,
            'code' => ! $validInput
                ? 'REG_CREDIT_INPUT'
                : ($allowed ? null : 'REG_CREDIT_LIMIT'),
            'current_credits' => $currentCredits,
            'requested_credits' => $requestedCredits,
            'total_credits' => $totalCredits,
            'max_credits' => self::MAX_CREDITS_PER_TERM,
        ];
    }
}
