<?php

namespace Tests\Regression;

use App\Services\InstallmentCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class InstallmentCalculatorTest extends TestCase
{
    public static function validInstallmentCases(): array
    {
        return [
            'TC_IN_01 | 7.2 | BVA | 1 dot duy nhat' => [1_200_000, 1, [1_200_000]],
            'TC_IN_02 | 7.2 | EP | chia het 3 dot' => [1_200_000, 3, [400_000, 400_000, 400_000]],
            'TC_IN_03 | 7.2 | BVA | 12 dot (bien tren)' => [1_200_000, 12, array_fill(0, 12, 100_000)],
            'TC_IN_04 | 7.2 | EP | chia du 1 cong vao dot dau' => [1_000_000, 3, [333_334, 333_333, 333_333]],
            'TC_IN_05 | 7.2 | EP | chia du 2 cong vao 2 dot dau' => [1_000_001, 3, [333_334, 333_334, 333_333]],
            'TC_IN_06 | 7.2 | BVA | so nho chia du 2 cho 3 dot' => [5, 3, [2, 2, 1]],
            'TC_IN_07 | 7.2 | BVA | tong tien nho hon so dot' => [2, 5, [1, 1, 0, 0, 0]],
            'TC_IN_08 | 7.2 | BVA | 1 dong chia 12 dot' => [1, 12, [1, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]],
            'TC_IN_09 | 7.2 | BVA | tong tien bang 0, 1 dot' => [0, 1, [0]],
            'TC_IN_10 | 7.2 | EP | tong tien bang 0, 4 dot' => [0, 4, [0, 0, 0, 0]],
        ];
    }

    public static function invalidInstallmentCases(): array
    {
        return [
            'TC_IN_11 | 7.2 | BVA | so dot bang 0' => [1_000_000, 0],
            'TC_IN_12 | 7.2 | EP | so dot am' => [1_000_000, -1],
            'TC_IN_13 | 7.2 | BVA | so dot bang 13' => [1_000_000, 13],
            'TC_IN_14 | 7.2 | BVA | tong tien am -1' => [-1, 1],
            'TC_IN_15 | 7.2 | EP | tong tien am lon' => [-500_000, 3],
        ];
    }

    #[DataProvider('validInstallmentCases')]
    public function test_splits_total_amount_exactly(int $total, int $parts, array $expected): void
    {
        $result = (new InstallmentCalculator)->split($total, $parts);

        $this->assertCount($parts, $result);
        $this->assertSame($expected, $result);
        $this->assertSame($total, array_sum($result));
    }

    #[DataProvider('invalidInstallmentCases')]
    public function test_throws_on_out_of_range_inputs(int $total, int $parts): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new InstallmentCalculator)->split($total, $parts);
    }
}
