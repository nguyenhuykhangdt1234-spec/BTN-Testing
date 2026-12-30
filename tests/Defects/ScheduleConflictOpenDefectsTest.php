<?php

namespace Tests\Defects;

use App\Services\ScheduleConflictChecker;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ScheduleConflictOpenDefectsTest extends TestCase
{
    public static function invalidRegisteredSlotOnOtherDay(): array
    {
        return [
            'TC_SC_27 | 4.3 | EP | lop da co khac ngay sai khoang thoi gian' => ['10:00', '08:00'],
            'TC_SC_28 | 4.3 | EP | lop da co khac ngay sai dinh dang' => ['invalid', '10:00'],
        ];
    }

    #[DataProvider('invalidRegisteredSlotOnOtherDay')]
    public function test_throws_when_registered_slot_on_other_day_is_invalid(string $start, string $end): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new ScheduleConflictChecker)->hasConflict(
            [['weekday' => 2, 'start_time' => $start, 'end_time' => $end]],
            ['weekday' => 3, 'start_time' => '08:00', 'end_time' => '10:00'],
        );
    }

    public function test_TC_SC_29_detects_overlap_of_thirty_seconds(): void
    {
        $this->assertTrue((new ScheduleConflictChecker)->hasConflict(
            [['weekday' => 2, 'start_time' => '08:00:00', 'end_time' => '10:00:30']],
            ['weekday' => 2, 'start_time' => '10:00:00', 'end_time' => '12:00:00'],
        ));
    }
}
