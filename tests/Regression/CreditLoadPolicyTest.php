<?php

namespace Tests\Regression;

use App\Services\CreditLoadPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CreditLoadPolicyTest extends TestCase
{
    public static function validCreditCases(): array
    {
        return [
            'TC_CL_01 | 3.4 | BVA | current=0, requested=1 (bien duoi hop le)' => [0, 1, true, null, 1],
            'TC_CL_02 | 3.4 | EP | current=12, requested=3 (hop le thuong)' => [12, 3, true, null, 15],
            'TC_CL_03 | 3.4 | BVA | current=26, requested=3 (tong 29, sat duoi bien)' => [26, 3, true, null, 29],
            'TC_CL_04 | 3.4 | BVA | current=27, requested=3 (tong 30, dung bien)' => [27, 3, true, null, 30],
            'TC_CL_05 | 3.4 | BVA | current=28, requested=3 (tong 31, sat tren bien)' => [28, 3, false, 'REG_CREDIT_LIMIT', 31],
            'TC_CL_06 | 3.4 | EP | current=28, requested=5 (vuot gioi han)' => [28, 5, false, 'REG_CREDIT_LIMIT', 33],
            'TC_CL_07 | 3.4 | BVA | current=30, requested=1 (dang o bien 30)' => [30, 1, false, 'REG_CREDIT_LIMIT', 31],
            'TC_CL_08 | 3.4 | BVA | current=0, requested=30 (dung bien tu 0)' => [0, 30, true, null, 30],
            'TC_CL_09 | 3.4 | BVA | current=0, requested=31 (vuot bien tu 0)' => [0, 31, false, 'REG_CREDIT_LIMIT', 31],
        ];
    }

    public static function invalidCreditCases(): array
    {
        return [
            'TC_CL_10 | 3.2 | BVA | current=-1, requested=3' => [-1, 3],
            'TC_CL_11 | 3.2 | EP | current=-5, requested=3' => [-5, 3],
            'TC_CL_12 | 3.2 | BVA | current=10, requested=0' => [10, 0],
            'TC_CL_13 | 3.2 | EP | current=10, requested=-2' => [10, -2],
            'TC_CL_14 | 3.2 | EP | current=-1, requested=0' => [-1, 0],
        ];
    }

    #[DataProvider('validCreditCases')]
    public function test_evaluates_valid_credit_inputs(
        int $current,
        int $requested,
        bool $expectedAllowed,
        ?string $expectedCode,
        int $expectedTotal,
    ): void {
        $result = (new CreditLoadPolicy)->evaluate($current, $requested);

        $this->assertSame($expectedAllowed, $result['allowed']);
        $this->assertSame($expectedCode, $result['code']);
        $this->assertSame($current, $result['current_credits']);
        $this->assertSame($requested, $result['requested_credits']);
        $this->assertSame($expectedTotal, $result['total_credits']);
        $this->assertSame(30, $result['max_credits']);
    }

    #[DataProvider('invalidCreditCases')]
    public function test_rejects_invalid_credit_inputs(int $current, int $requested): void
    {
        $result = (new CreditLoadPolicy)->evaluate($current, $requested);

        $this->assertFalse($result['allowed']);
        $this->assertSame('REG_CREDIT_INPUT', $result['code']);
        $this->assertSame($current, $result['current_credits']);
        $this->assertSame($requested, $result['requested_credits']);
        $this->assertSame(30, $result['max_credits']);
        $this->assertArrayHasKey('total_credits', $result);
    }
}
