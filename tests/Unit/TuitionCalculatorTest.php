<?php

namespace Tests\Unit;

use App\Services\TuitionCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TuitionCalculatorTest extends TestCase
{
    public static function tuitionCases(): array
    {
        return [
            'ordinary tuition' => [4, 0, 1_800_000],
            'ordinary tuition with credit balance' => [4, 100_000, 1_700_000],
        ];
    }

    #[DataProvider('tuitionCases')]
    public function test_it_matches_sample_cases(int $credits, int $creditBalance, int $expected): void
    {
        $result = (new TuitionCalculator)->calculate($credits, $creditBalance);
        $this->assertSame($expected, $result['total']);
    }
}
