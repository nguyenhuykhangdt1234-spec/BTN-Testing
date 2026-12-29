<?php

namespace Tests\Regression;

use App\Services\TuitionCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TuitionCalculatorTest extends TestCase
{
    public static function tuitionCases(): array
    {
        return [
            'TC_TU_01 | 6.2 | EP | khong so du' => [4, 0, 1_800_000, 0, 1_800_000],
            'TC_TU_02 | 6.2 | EP | so du tron 100.000' => [4, 100_000, 1_800_000, 100_000, 1_700_000],
            'TC_TU_03 | 6.2 | EP | so du le 123.457' => [4, 123_457, 1_800_000, 123_457, 1_676_543],
            'TC_TU_04 | 6.2 | BVA | so du bang 1 dong' => [1, 1, 450_000, 1, 449_999],
            'TC_TU_05 | 6.2 | BVA | con phai dong dung 1 dong' => [1, 449_999, 450_000, 449_999, 1],
            'TC_TU_06 | 6.2 | BVA | so du bang dung hoc phi' => [4, 1_800_000, 1_800_000, 1_800_000, 0],
            'TC_TU_07 | 6.2 | BVA | so du lon hon hoc phi 1 dong' => [4, 1_800_001, 1_800_000, 1_800_001, 0],
            'TC_TU_08 | 6.2 | EP | so du lon hon nhieu so voi hoc phi' => [4, 5_000_000, 1_800_000, 5_000_000, 0],
            'TC_TU_09 | 6.2 | BVA | 0 tin chi va 0 so du' => [0, 0, 0, 0, 0],
            'TC_TU_10 | 6.2 | EP | so tin chi am tinh la 0' => [-3, 0, 0, 0, 0],
            'TC_TU_11 | 6.2 | EP | so du am tinh la 0' => [4, -100_000, 1_800_000, 0, 1_800_000],
            'TC_TU_12 | 6.2 | EP | ca tin chi va so du deu am' => [-2, -50_000, 0, 0, 0],
            'TC_TU_13 | 6.2 | BVA | 30 tin chi kem so du le' => [30, 50_001, 13_500_000, 50_001, 13_449_999],
        ];
    }

    #[DataProvider('tuitionCases')]
    public function test_calculates_tuition_and_credit_balance(
        int $credits,
        int $creditBalance,
        int $expectedBase,
        int $expectedBalance,
        int $expectedTotal,
    ): void {
        $result = (new TuitionCalculator)->calculate($credits, $creditBalance);

        $this->assertSame($expectedBase, $result['base']);
        $this->assertSame($expectedBalance, $result['creditBalance']);
        $this->assertSame($expectedTotal, $result['total']);
    }

    public function test_TC_TU_14_uses_default_zero_credit_balance(): void
    {
        $result = (new TuitionCalculator)->calculate(4);

        $this->assertSame(1_800_000, $result['base']);
        $this->assertSame(0, $result['creditBalance']);
        $this->assertSame(1_800_000, $result['total']);
    }
}
