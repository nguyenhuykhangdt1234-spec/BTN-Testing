<?php

namespace Tests\Regression;

use App\Services\CreditLoadPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tên bộ dữ liệu: mã test case | mục SRS | kỹ thuật | mô tả.
 * EP = phân lớp tương đương, BVA = giá trị biên, DT = bảng quyết định, PW = pairwise.
 */
class CreditLoadPolicyTest extends TestCase
{
    public static function validInputCases(): array
    {
        return [
            // [currentCredits, requestedCredits, allowed, code, total_credits]
            'TC_CL_01 | 3.4 | EP | Tổng dưới 30' => [12, 3, true, null, 15],
            'TC_CL_02 | 3.4 | EP | Tổng trên 30' => [28, 5, false, 'REG_CREDIT_LIMIT', 33],
            'TC_CL_03 | 3.4 | BVA | Tổng 29, ngay dưới biên' => [26, 3, true, null, 29],
            'TC_CL_04 | 3.4 | BVA | Tổng 30, đúng biên' => [27, 3, true, null, 30],
            'TC_CL_05 | 3.4 | BVA | Tổng 31, ngay trên biên' => [28, 3, false, 'REG_CREDIT_LIMIT', 31],
            'TC_CL_06 | 3.2 | BVA | currentCredits = 0' => [0, 3, true, null, 3],
            'TC_CL_07 | 3.2 | BVA | currentCredits = 1' => [1, 3, true, null, 4],
            'TC_CL_08 | 3.2 | BVA | requestedCredits = 1' => [12, 1, true, null, 13],
            'TC_CL_09 | 3.2 | BVA | requestedCredits = 2' => [12, 2, true, null, 14],
            'TC_CL_10 | 3.4 | BVA | Tổ hợp biên 0 + 30' => [0, 30, true, null, 30],
            'TC_CL_11 | 3.4 | BVA | Tổ hợp biên 30 + 1' => [30, 1, false, 'REG_CREDIT_LIMIT', 31],
        ];
    }

    #[DataProvider('validInputCases')]
    public function test_dau_vao_hop_le(int $current, int $requested, bool $allowed, ?string $code, int $total): void
    {
        $result = (new CreditLoadPolicy)->evaluate($current, $requested);

        $this->assertSame($allowed, $result['allowed']);
        $this->assertSame($code, $result['code']);
        $this->assertSame($current, $result['current_credits']);
        $this->assertSame($requested, $result['requested_credits']);
        $this->assertSame($total, $result['total_credits']);
        $this->assertSame(30, $result['max_credits']);
    }

    public static function invalidInputCases(): array
    {
        return [
            // [currentCredits, requestedCredits]
            'TC_CL_12 | 3.4 | EP | currentCredits âm' => [-5, 3],
            'TC_CL_13 | 3.4 | EP | requestedCredits âm' => [12, -3],
            'TC_CL_14 | 3.2, 3.4 | BVA | currentCredits = -1' => [-1, 3],
            'TC_CL_15 | 3.2, 3.4 | BVA | requestedCredits = 0' => [12, 0],
            'TC_CL_16 | 3.2, 3.4 | BVA | Hai đầu vào cùng ngoài miền' => [-1, 0],
        ];
    }

    #[DataProvider('invalidInputCases')]
    public function test_dau_vao_khong_hop_le(int $current, int $requested): void
    {
        $result = (new CreditLoadPolicy)->evaluate($current, $requested);

        $this->assertFalse($result['allowed']);
        $this->assertSame('REG_CREDIT_INPUT', $result['code']);
    }
}
