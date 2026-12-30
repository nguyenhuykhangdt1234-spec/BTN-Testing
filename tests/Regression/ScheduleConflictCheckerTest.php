<?php

namespace Tests\Regression;

use App\Services\ScheduleConflictChecker;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ScheduleConflictCheckerTest extends TestCase
{
    public static function scheduleCases(): array
    {
        $slot = [['weekday' => 2, 'start_time' => '08:00', 'end_time' => '10:00']];
        $multiSlots = [
            ['weekday' => 2, 'start_time' => '08:00', 'end_time' => '10:00'],
            ['weekday' => 4, 'start_time' => '13:30', 'end_time' => '15:30'],
        ];

        return [
            'TC_SC_01 | 4.3 | EP | danh sach lich rong' => [[], ['weekday' => 2, 'start_time' => '08:00', 'end_time' => '10:00'], false],
            'TC_SC_02 | 4.3 | EP | khac ngay trong tuan' => [$slot, ['weekday' => 3, 'start_time' => '08:00', 'end_time' => '10:00'], false],
            'TC_SC_03 | 4.3 | EP | cung ngay cach xa phia sau' => [$slot, ['weekday' => 2, 'start_time' => '13:00', 'end_time' => '15:00'], false],
            'TC_SC_04 | 4.3 | EP | cung ngay cach xa phia truoc' => [$slot, ['weekday' => 2, 'start_time' => '06:00', 'end_time' => '07:30'], false],
            'TC_SC_05 | 4.3 | BVA | tiep giap phia sau 10:00-12:00' => [$slot, ['weekday' => 2, 'start_time' => '10:00', 'end_time' => '12:00'], false],
            'TC_SC_06 | 4.3 | BVA | tiep giap phia truoc 06:00-08:00' => [$slot, ['weekday' => 2, 'start_time' => '06:00', 'end_time' => '08:00'], false],
            'TC_SC_07 | 4.3 | BVA | cach 1 phut phia sau 10:01-12:00' => [$slot, ['weekday' => 2, 'start_time' => '10:01', 'end_time' => '12:00'], false],
            'TC_SC_08 | 4.3 | BVA | giao 1 phut phia sau 09:59-12:00' => [$slot, ['weekday' => 2, 'start_time' => '09:59', 'end_time' => '12:00'], true],
            'TC_SC_09 | 4.3 | BVA | cach 1 phut phia truoc 06:00-07:59' => [$slot, ['weekday' => 2, 'start_time' => '06:00', 'end_time' => '07:59'], false],
            'TC_SC_10 | 4.3 | BVA | giao 1 phut phia truoc 06:00-08:01' => [$slot, ['weekday' => 2, 'start_time' => '06:00', 'end_time' => '08:01'], true],
            'TC_SC_11 | 4.3 | EP | giao mot phan phia sau' => [$slot, ['weekday' => 2, 'start_time' => '09:00', 'end_time' => '11:00'], true],
            'TC_SC_12 | 4.3 | EP | giao mot phan phia truoc' => [$slot, ['weekday' => 2, 'start_time' => '07:00', 'end_time' => '09:00'], true],
            'TC_SC_13 | 4.3 | EP | nam hoan toan ben trong' => [$slot, ['weekday' => 2, 'start_time' => '08:30', 'end_time' => '09:30'], true],
            'TC_SC_14 | 4.3 | EP | bao trum lop da co' => [$slot, ['weekday' => 2, 'start_time' => '07:00', 'end_time' => '11:00'], true],
            'TC_SC_15 | 4.3 | EP | trung khit hoan toan' => [$slot, ['weekday' => 2, 'start_time' => '08:00', 'end_time' => '10:00'], true],
            'TC_SC_16 | 4.2 | BVA | HH:mm:ss tiep giap' => [
                [['weekday' => 2, 'start_time' => '08:00:00', 'end_time' => '10:00:00']],
                ['weekday' => 2, 'start_time' => '10:00:00', 'end_time' => '11:30:00'],
                false,
            ],
            'TC_SC_17 | 4.2 | BVA | HH:mm:ss giao 1 giay' => [
                [['weekday' => 2, 'start_time' => '08:00:00', 'end_time' => '10:00:00']],
                ['weekday' => 2, 'start_time' => '09:59:59', 'end_time' => '11:30:00'],
                true,
            ],
            'TC_SC_18 | 4.3 | EP | nhieu lop, trung lop thu 2' => [$multiSlots, ['weekday' => 4, 'start_time' => '15:00', 'end_time' => '17:00'], true],
            'TC_SC_19 | 4.3 | EP | nhieu lop, khong trung lop nao' => [$multiSlots, ['weekday' => 4, 'start_time' => '15:30', 'end_time' => '17:30'], false],
        ];
    }

    public static function invalidScheduleCases(): array
    {
        $validSlot = [['weekday' => 2, 'start_time' => '08:00', 'end_time' => '10:00']];

        return [
            'TC_SC_20 | 4.2 | BVA | gio ket thuc bang gio bat dau' => [$validSlot, ['weekday' => 3, 'start_time' => '09:00', 'end_time' => '09:00']],
            'TC_SC_21 | 4.2 | EP | gio ket thuc truoc gio bat dau' => [$validSlot, ['weekday' => 3, 'start_time' => '10:00', 'end_time' => '09:00']],
            'TC_SC_22 | 4.2 | EP | sai dinh dang gio 8h00' => [$validSlot, ['weekday' => 3, 'start_time' => '8h00', 'end_time' => '10:00']],
            'TC_SC_23 | 4.2 | BVA | gio ngoai mien 25:00' => [$validSlot, ['weekday' => 3, 'start_time' => '08:00', 'end_time' => '25:00']],
            'TC_SC_24 | 4.2 | BVA | phut ngoai mien 08:60' => [$validSlot, ['weekday' => 3, 'start_time' => '08:60', 'end_time' => '10:00']],
            'TC_SC_25 | 4.2 | EP | lop da co cung ngay sai khoang thoi gian' => [
                [['weekday' => 2, 'start_time' => '10:00', 'end_time' => '08:00']],
                ['weekday' => 2, 'start_time' => '08:00', 'end_time' => '10:00'],
            ],
            'TC_SC_26 | 4.2 | EP | lop da co cung ngay sai dinh dang' => [
                [['weekday' => 2, 'start_time' => 'invalid', 'end_time' => '10:00']],
                ['weekday' => 2, 'start_time' => '08:00', 'end_time' => '10:00'],
            ],
        ];
    }

    #[DataProvider('scheduleCases')]
    public function test_detects_schedule_conflicts(array $existing, array $candidate, bool $expected): void
    {
        $this->assertSame($expected, (new ScheduleConflictChecker)->hasConflict($existing, $candidate));
    }

    #[DataProvider('invalidScheduleCases')]
    public function test_throws_on_invalid_time_input(array $existing, array $candidate): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new ScheduleConflictChecker)->hasConflict($existing, $candidate);
    }
}
