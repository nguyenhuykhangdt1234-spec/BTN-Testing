<?php

namespace App\Services;

use App\Support\DefectSwitch;
use InvalidArgumentException;

class ScheduleConflictChecker
{
    /**
     * @param  array<int, array{weekday: int, start_time: string, end_time: string}>  $registeredSlots
     * @param  array{weekday: int, start_time: string, end_time: string}  $candidate
     */
    public function hasConflict(array $registeredSlots, array $candidate): bool
    {
        $candidateStart = $this->toMinutes($candidate['start_time']);
        $candidateEnd = $this->toMinutes($candidate['end_time']);
        if ($candidateEnd <= $candidateStart) {
            throw new InvalidArgumentException('Thời gian kết thúc phải sau thời gian bắt đầu.');
        }

        foreach ($registeredSlots as $slot) {
            if ((int) $slot['weekday'] !== (int) $candidate['weekday']) {
                continue;
            }

            $slotStart = $this->toMinutes($slot['start_time']);
            $slotEnd = $this->toMinutes($slot['end_time']);
            if ($slotEnd <= $slotStart) {
                throw new InvalidArgumentException('Lịch học hiện có chứa khoảng thời gian không hợp lệ.');
            }

            $overlaps = (new DefectSwitch)->active('unit_schedule_touching_conflict')
                ? $slotStart <= $candidateEnd && $slotEnd >= $candidateStart
                : $slotStart < $candidateEnd && $slotEnd > $candidateStart;

            if ($overlaps) {
                return true;
            }
        }

        return false;
    }

    private function toMinutes(string $time): int
    {
        if (! preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/', $time)) {
            throw new InvalidArgumentException("Thời gian không hợp lệ: {$time}");
        }

        [$hour, $minute] = array_map('intval', array_slice(explode(':', $time), 0, 2));

        return $hour * 60 + $minute;
    }
}
