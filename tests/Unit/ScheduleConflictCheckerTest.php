<?php

namespace Tests\Unit;

use App\Services\ScheduleConflictChecker;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ScheduleConflictCheckerTest extends TestCase
{
    public static function scheduleCases(): array
    {
        $existing = [['weekday' => 2, 'start_time' => '08:00', 'end_time' => '10:00']];

        return [
            'different weekday' => [$existing, ['weekday' => 3, 'start_time' => '13:00', 'end_time' => '15:00'], false],
            'same day with a clear gap' => [$existing, ['weekday' => 2, 'start_time' => '13:00', 'end_time' => '15:00'], false],
            'clear overlap' => [$existing, ['weekday' => 2, 'start_time' => '09:00', 'end_time' => '11:00'], true],
        ];
    }

    #[DataProvider('scheduleCases')]
    public function test_it_detects_schedule_conflicts(array $existing, array $candidate, bool $expected): void
    {
        $this->assertSame($expected, (new ScheduleConflictChecker)->hasConflict($existing, $candidate));
    }

}
