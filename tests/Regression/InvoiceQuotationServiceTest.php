<?php

namespace Tests\Regression;

use App\Services\InstallmentCalculator;
use App\Services\InvoiceQuotationService;
use App\Services\TuitionCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class InvoiceQuotationServiceTest extends TestCase
{
    private function makeService(): InvoiceQuotationService
    {
        return new InvoiceQuotationService(
            new TuitionCalculator,
            new InstallmentCalculator,
        );
    }

    public static function pairwiseQuotationCases(): array
    {
        return [
            'TC_QU_01 | 9.1 | Pairwise | credits=1, balance=0, parts=1' => [
                1, 0, 1, 450_000, 0, 450_000, [450_000],
            ],
            'TC_QU_02 | 9.1 | Pairwise | credits=1, balance=123457 (le), parts=3' => [
                1, 123_457, 3, 450_000, 123_457, 326_543, [108_848, 108_848, 108_847],
            ],
            'TC_QU_03 | 9.1 | Pairwise | credits=1, balance=15000000, parts=12' => [
                1, 15_000_000, 12, 450_000, 15_000_000, 0, array_fill(0, 12, 0),
            ],
            'TC_QU_04 | 9.1 | Pairwise | credits=4, balance=0, parts=3' => [
                4, 0, 3, 1_800_000, 0, 1_800_000, [600_000, 600_000, 600_000],
            ],
            'TC_QU_05 | 9.1 | Pairwise | credits=4, balance=123457 (le), parts=12' => [
                4, 123_457, 12, 1_800_000, 123_457, 1_676_543,
                [139_712, 139_712, 139_712, 139_712, 139_712, 139_712, 139_712, 139_712, 139_712, 139_712, 139_712, 139_711],
            ],
            'TC_QU_06 | 9.1 | Pairwise | credits=4, balance=15000000, parts=1' => [
                4, 15_000_000, 1, 1_800_000, 15_000_000, 0, [0],
            ],
            'TC_QU_07 | 9.1 | Pairwise | credits=30, balance=0, parts=12' => [
                30, 0, 12, 13_500_000, 0, 13_500_000, array_fill(0, 12, 1_125_000),
            ],
            'TC_QU_08 | 9.1 | Pairwise | credits=30, balance=123457 (le), parts=1' => [
                30, 123_457, 1, 13_500_000, 123_457, 13_376_543, [13_376_543],
            ],
            'TC_QU_09 | 9.1 | Pairwise | credits=30, balance=15000000, parts=3' => [
                30, 15_000_000, 3, 13_500_000, 15_000_000, 0, [0, 0, 0],
            ],
            'TC_QU_10 | 9.1 | EP | tin chi va so du am tinh la 0' => [
                -2, -100, 2, 0, 0, 0, [0, 0],
            ],
        ];
    }

    #[DataProvider('pairwiseQuotationCases')]
    public function test_quotes_tuition_and_installments(
        int $credits,
        int $creditBalance,
        int $numberOfInstallments,
        int $expectedBase,
        int $expectedBalance,
        int $expectedTotal,
        array $expectedInstallments,
    ): void {
        $result = $this->makeService()->quote($credits, $creditBalance, $numberOfInstallments);

        $this->assertSame($expectedBase, $result['base']);
        $this->assertSame($expectedBalance, $result['creditBalance']);
        $this->assertSame($expectedTotal, $result['total']);
        $this->assertCount($numberOfInstallments, $result['installments']);
        $this->assertSame($expectedInstallments, $result['installments']);
        $this->assertSame($result['total'], array_sum($result['installments']));
    }

    public function test_TC_QU_11_uses_default_balance_and_single_installment(): void
    {
        $result = $this->makeService()->quote(4);

        $this->assertSame(1_800_000, $result['base']);
        $this->assertSame(0, $result['creditBalance']);
        $this->assertSame(1_800_000, $result['total']);
        $this->assertSame([1_800_000], $result['installments']);
    }

    public function test_TC_QU_12_throws_when_installments_is_zero(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->makeService()->quote(4, 0, 0);
    }

    public function test_TC_QU_13_throws_when_installments_exceeds_twelve(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->makeService()->quote(4, 0, 13);
    }
}
