<?php

namespace Tests\Regression;

use App\Services\PrerequisiteChecker;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PrerequisiteCheckerTest extends TestCase
{
    public static function prerequisiteCases(): array
    {
        return [
            'TC_PR_01 | 5.2 | EP | ca hai danh sach rong' => [[], [], true, []],
            'TC_PR_02 | 5.2 | EP | khong co tien quyet, da dat mon khac' => [[], [101], true, []],
            'TC_PR_03 | 5.2 | EP | co 1 tien quyet, chua dat mon nao' => [[101], [], false, [101]],
            'TC_PR_04 | 5.2 | EP | da dat du va du them mon khac' => [[101, 205], [101, 205, 310], true, []],
            'TC_PR_05 | 5.2 | EP | thieu 1 trong 2 tien quyet' => [[101, 205], [101], false, [205]],
            'TC_PR_06 | 5.2 | EP | thieu toan bo tien quyet' => [[101, 205], [310], false, [101, 205]],
            'TC_PR_07 | 5.2 | EP | ma bat buoc lap nhung da dat' => [[101, 101], [101], true, []],
            'TC_PR_08 | 5.2 | EP | ma bat buoc lap va bi thieu chi tra 1 lan' => [[101, 101, 205], [205], false, [101]],
            'TC_PR_09 | 5.2 | EP | ma da dat lap nhung da du' => [[101, 205], [101, 101, 205, 205], true, []],
            'TC_PR_10 | 5.2 | EP | nhieu ma lap bi thieu chi xuat hien 1 lan' => [[101, 205, 101, 205, 310], [205], false, [101, 310]],
        ];
    }

    #[DataProvider('prerequisiteCases')]
    public function test_checks_prerequisites(
        array $required,
        array $passed,
        bool $expectedSatisfied,
        array $expectedMissing,
    ): void {
        $checker = new PrerequisiteChecker;

        $this->assertSame($expectedSatisfied, $checker->isSatisfied($required, $passed));
        $this->assertSame($expectedMissing, $checker->missingCourseIds($required, $passed));
    }
}
