<?php

namespace Tests\Regression;

use App\Services\TuitionCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Quy ước tên bộ dữ liệu: xem CreditLoadPolicyTest. */
class TuitionCalculatorTest extends TestCase
{
    public static function tuitionCases(): array
    {
        return [
            // [credits, creditBalance, base, creditBalance trả về, total]
            // null: SRS không nói rõ giá trị trả về khi số dư lớn hơn học phí, nên không so sánh.
            'TC_TU_01 | 6.2 | EP | Không có số dư' => [4, 0, 1_800_000, 0, 1_800_000],
            'TC_TU_02 | 6.2 | EP | Số dư nhỏ hơn học phí' => [4, 100_000, 1_800_000, 100_000, 1_700_000],
            'TC_TU_03 | 6.2, 6.3 | EP | Số dư lẻ, không theo mệnh giá' => [4, 123_457, 1_800_000, 123_457, 1_676_543],
            'TC_TU_04 | 6.2 | EP | Số dư lớn hơn nhiều học phí' => [4, 5_000_000, 1_800_000, null, 0],
            'TC_TU_05 | 6.2 | EP | credits âm tính là 0' => [-3, 0, 0, 0, 0],
            'TC_TU_06 | 6.2 | EP | creditBalance âm tính là 0' => [4, -100_000, 1_800_000, 0, 1_800_000],
            'TC_TU_07 | 6.2 | BVA | credits = -1' => [-1, 0, 0, 0, 0],
            'TC_TU_08 | 6.2 | BVA | credits = 0' => [0, 0, 0, 0, 0],
            'TC_TU_09 | 6.2 | BVA | credits = 1' => [1, 0, 450_000, 0, 450_000],
            'TC_TU_10 | 6.2 | BVA | creditBalance = -1' => [4, -1, 1_800_000, 0, 1_800_000],
            'TC_TU_11 | 6.2 | BVA | creditBalance = 1' => [4, 1, 1_800_000, 1, 1_799_999],
            'TC_TU_12 | 6.2 | BVA | Số dư kém học phí 1 đồng' => [4, 1_799_999, 1_800_000, 1_799_999, 1],
            'TC_TU_13 | 6.2 | BVA | Số dư bằng học phí' => [4, 1_800_000, 1_800_000, 1_800_000, 0],
            'TC_TU_14 | 6.2 | BVA | Số dư hơn học phí 1 đồng' => [4, 1_800_001, 1_800_000, null, 0],
            'TC_TU_15 | 6.2 | EP | Hai đầu vào cùng âm' => [-3, -100_000, 0, 0, 0],
            'TC_TU_16 | 6.2 | EP | 0 tín chỉ nhưng còn số dư' => [0, 100_000, 0, null, 0],
        ];
    }

    #[DataProvider('tuitionCases')]
    public function test_tinh_hoc_phi(int $credits, int $balance, int $base, ?int $returnedBalance, int $total): void
    {
        $result = (new TuitionCalculator)->calculate($credits, $balance);

        $this->assertSame($base, $result['base']);
        $this->assertSame($total, $result['total']);
        $this->assertArrayHasKey('creditBalance', $result);
        if ($returnedBalance !== null) {
            $this->assertSame($returnedBalance, $result['creditBalance']);
        }
    }

    public static function defaultBalanceCases(): array
    {
        return [
            // [credits, total]
            'TC_TU_17 | 6.1 | EP | Bỏ tham số creditBalance' => [4, 1_800_000],
        ];
    }

    #[DataProvider('defaultBalanceCases')]
    public function test_so_du_mac_dinh_bang_0(int $credits, int $total): void
    {
        $this->assertSame($total, (new TuitionCalculator)->calculate($credits)['total']);
    }
}
