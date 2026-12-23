<?php

namespace Tests\Unit;

use App\Services\InstallmentCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class InstallmentCalculatorTest extends TestCase
{
    public static function installmentCases(): array
    {
        return [
            'even division' => [1_200_000, 3, [400_000, 400_000, 400_000]],
        ];
    }

    #[DataProvider('installmentCases')]
    public function test_it_splits_the_total_exactly(int $total, int $parts, array $expected): void
    {
        $result = (new InstallmentCalculator)->split($total, $parts);

        $this->assertSame($expected, $result);
        $this->assertSame($total, array_sum($result));
    }
}
