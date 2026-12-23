<?php

namespace Tests\Regression;

use App\Services\InstallmentCalculator;
use App\Services\InvoiceQuotationService;
use App\Services\TuitionCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Kiểm thử tích hợp với hai module thật. Quy ước tên bộ dữ liệu: xem CreditLoadPolicyTest. */
class InvoiceQuotationServiceTest extends TestCase
{
    private function service(): InvoiceQuotationService
    {
        return new InvoiceQuotationService(new TuitionCalculator, new InstallmentCalculator);
    }

    public static function quoteCases(): array
    {
        return [
            // [credits, creditBalance, số đợt, base, creditBalance trả về (null: SRS không nói rõ), total, installments]
            'TC_QU_01 | 9.1 | PW | 1 tín chỉ, không số dư, 1 đợt' => [1, 0, 1, 450_000, 0, 450_000, [450_000]],
            'TC_QU_02 | 9.1 | PW | 1 tín chỉ, số dư lẻ, 3 đợt' => [1, 123_457, 3, 450_000, 123_457, 326_543, [108_848, 108_848, 108_847]],
            'TC_QU_03 | 9.1 | PW | 1 tín chỉ, số dư vượt, 12 đợt' => [1, 500_000, 12, 450_000, null, 0, array_fill(0, 12, 0)],
            'TC_QU_04 | 9.1 | PW | 4 tín chỉ, không số dư, 3 đợt' => [4, 0, 3, 1_800_000, 0, 1_800_000, [600_000, 600_000, 600_000]],
            'TC_QU_05 | 9.1 | PW | 4 tín chỉ, số dư lẻ, 12 đợt' => [4, 123_457, 12, 1_800_000, 123_457, 1_676_543, [...array_fill(0, 11, 139_712), 139_711]],
            'TC_QU_06 | 9.1 | PW | 4 tín chỉ, số dư vượt, 1 đợt' => [4, 2_000_000, 1, 1_800_000, null, 0, [0]],
            'TC_QU_07 | 9.1 | PW | 30 tín chỉ, không số dư, 12 đợt' => [30, 0, 12, 13_500_000, 0, 13_500_000, array_fill(0, 12, 1_125_000)],
            'TC_QU_08 | 9.1 | PW | 30 tín chỉ, số dư lẻ, 1 đợt' => [30, 123_457, 1, 13_500_000, 123_457, 13_376_543, [13_376_543]],
            'TC_QU_09 | 9.1 | PW | 30 tín chỉ, số dư vượt, 3 đợt' => [30, 13_500_001, 3, 13_500_000, null, 0, [0, 0, 0]],
            'TC_QU_10 | 6.2, 9.1 | BVA | Số dư bằng học phí' => [4, 1_800_000, 3, 1_800_000, 1_800_000, 0, [0, 0, 0]],
            'TC_QU_11 | 6.2, 9.1 | BVA | Số dư kém học phí 1 đồng' => [4, 1_799_999, 3, 1_800_000, 1_799_999, 1, [1, 0, 0]],
            'TC_QU_12 | 6.2, 9.1 | BVA | credits = 0' => [0, 0, 2, 0, 0, 0, [0, 0]],
            'TC_QU_13 | 6.2, 9.1 | EP | Hai đầu vào cùng âm' => [-3, -100_000, 2, 0, 0, 0, [0, 0]],
            'TC_QU_14 | 6.2, 9.1 | EP | Số dư âm tính là 0' => [4, -100_000, 2, 1_800_000, 0, 1_800_000, [900_000, 900_000]],
        ];
    }

    #[DataProvider('quoteCases')]
    public function test_bao_gia(
        int $credits,
        int $balance,
        int $parts,
        int $base,
        ?int $returnedBalance,
        int $total,
        array $installments,
    ): void {
        $result = $this->service()->quote($credits, $balance, $parts);

        $this->assertSame($base, $result['base']);
        $this->assertSame($total, $result['total']);
        $this->assertSame($installments, $result['installments']);
        $this->assertSame($result['total'], array_sum($result['installments']));
        $this->assertArrayHasKey('creditBalance', $result);
        if ($returnedBalance !== null) {
            $this->assertSame($returnedBalance, $result['creditBalance']);
        }
    }

    public static function defaultCases(): array
    {
        return [
            // [credits, total, installments]
            'TC_QU_15 | 9.1 | EP | Dùng giá trị mặc định: không số dư, 1 đợt' => [4, 1_800_000, [1_800_000]],
        ];
    }

    #[DataProvider('defaultCases')]
    public function test_gia_tri_mac_dinh(int $credits, int $total, array $installments): void
    {
        $result = $this->service()->quote($credits);

        $this->assertSame($total, $result['total']);
        $this->assertSame($installments, $result['installments']);
    }

    public static function invalidInstallmentCases(): array
    {
        return [
            // [credits, creditBalance, số đợt]
            'TC_QU_16 | 7.2, 9.1 | BVA | Số đợt = 0' => [4, 0, 0],
            'TC_QU_17 | 7.2, 9.1 | BVA | Số đợt = 13' => [4, 0, 13],
        ];
    }

    #[DataProvider('invalidInstallmentCases')]
    public function test_so_dot_khong_hop_le(int $credits, int $balance, int $parts): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service()->quote($credits, $balance, $parts);
    }
}
