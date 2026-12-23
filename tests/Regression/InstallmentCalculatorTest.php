<?php

namespace Tests\Regression;

use App\Services\InstallmentCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Quy ước tên bộ dữ liệu: xem CreditLoadPolicyTest. */
class InstallmentCalculatorTest extends TestCase
{
    public static function installmentCases(): array
    {
        return [
            // [totalAmount, numberOfInstallments, danh sách các đợt]
            'TC_IN_01 | 7.2 | EP | Nhiều đợt, chia hết' => [1_200_000, 3, [400_000, 400_000, 400_000]],
            'TC_IN_02 | 7.2 | EP | Nhiều đợt, không chia hết' => [13_500_000, 7, [1_928_572, 1_928_572, 1_928_572, 1_928_571, 1_928_571, 1_928_571, 1_928_571]],
            'TC_IN_03 | 7.2 | BVA | Dư 1 đồng' => [1_000_000, 3, [333_334, 333_333, 333_333]],
            'TC_IN_04 | 7.2 | BVA | Dư 2 đồng trên 3 đợt' => [1_000_001, 3, [333_334, 333_334, 333_333]],
            'TC_IN_05 | 7.2 | BVA | Số đợt = 1' => [1_800_000, 1, [1_800_000]],
            'TC_IN_06 | 7.2 | BVA | Số đợt = 2' => [900_001, 2, [450_001, 450_000]],
            'TC_IN_07 | 7.2 | BVA | Số đợt = 11' => [1_100_000, 11, array_fill(0, 11, 100_000)],
            'TC_IN_08 | 7.2 | BVA | Số đợt = 12, chia hết' => [13_500_000, 12, array_fill(0, 12, 1_125_000)],
            'TC_IN_09 | 7.2 | BVA | Số đợt = 12, dư 11 đồng' => [1_000_007, 12, [...array_fill(0, 11, 83_334), 83_333]],
            'TC_IN_10 | 7.2 | BVA | Tổng tiền = 0, nhiều đợt' => [0, 3, [0, 0, 0]],
            'TC_IN_11 | 7.2 | BVA | Tổng tiền = 0, một đợt' => [0, 1, [0]],
            'TC_IN_12 | 7.2 | BVA | Tổng tiền = 1, nhiều đợt' => [1, 3, [1, 0, 0]],
        ];
    }

    #[DataProvider('installmentCases')]
    public function test_chia_dot(int $total, int $parts, array $expected): void
    {
        $result = (new InstallmentCalculator)->split($total, $parts);

        $this->assertSame($expected, $result);
        $this->assertSame($total, array_sum($result));
    }

    public static function invalidInputCases(): array
    {
        return [
            // [totalAmount, numberOfInstallments]
            'TC_IN_13 | 7.2 | BVA | Số đợt = 0' => [1_200_000, 0],
            'TC_IN_14 | 7.2 | BVA | Số đợt = 13' => [1_200_000, 13],
            'TC_IN_15 | 7.2 | EP | Số đợt âm' => [1_200_000, -2],
            'TC_IN_16 | 7.2 | EP | Số đợt lớn hơn nhiều 12' => [1_200_000, 24],
            'TC_IN_17 | 7.2 | BVA | Tổng tiền = -1' => [-1, 3],
            'TC_IN_18 | 7.2 | EP | Tổng tiền âm' => [-1_200_000, 3],
        ];
    }

    #[DataProvider('invalidInputCases')]
    public function test_dau_vao_khong_hop_le(int $total, int $parts): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new InstallmentCalculator)->split($total, $parts);
    }
}
