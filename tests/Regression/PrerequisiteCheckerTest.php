<?php

namespace Tests\Unit;

use App\Services\PrerequisiteChecker;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PrerequisiteCheckerTest extends TestCase
{
    public static function prerequisiteCases(): array
    {
        return [
            'all passed' => [[101, 205], [101, 205, 310], true, []],
            'one missing' => [[101, 205], [101], false, [205]],
        ];
    }

    #[DataProvider('prerequisiteCases')]
    public function test_it_checks_prerequisites(array $required, array $passed, bool $satisfied, array $missing): void
    {
        $checker = new PrerequisiteChecker;

        $this->assertSame($satisfied, $checker->isSatisfied($required, $passed));
        $this->assertSame($missing, $checker->missingCourseIds($required, $passed));
    }
}
