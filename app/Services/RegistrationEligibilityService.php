<?php

namespace App\Services;

use App\Contracts\CourseResultProvider;
use App\Support\DefectSwitch;

class RegistrationEligibilityService
{
    public function __construct(
        private readonly CreditLoadPolicy $creditLoad,
        private readonly ScheduleConflictChecker $scheduleConflicts,
        private readonly PrerequisiteChecker $prerequisites,
        private readonly CourseResultProvider $courseResults,
    ) {}

    /**
     * @param  array<int, array{weekday: int, start_time: string, end_time: string}>  $registeredSlots
     * @param  array{weekday: int, start_time: string, end_time: string}  $candidateSlot
     * @param  array<int, int>  $requiredCourseIds
     * @return array{allowed: bool, code: string|null, message: string, details: array<string, mixed>}
     */
    public function evaluate(
        int $studentId,
        int $currentCredits,
        int $requestedCredits,
        array $registeredSlots,
        array $candidateSlot,
        array $requiredCourseIds = [],
    ): array {
        $scheduleCheckedFirst = (new DefectSwitch)->active('integration_registration_check_order');

        if ($scheduleCheckedFirst && $this->scheduleConflicts->hasConflict($registeredSlots, $candidateSlot)) {
            return $this->scheduleConflictResult();
        }

        $creditDecision = $this->creditLoad->evaluate($currentCredits, $requestedCredits);
        if (! $creditDecision['allowed']) {
            return [
                'allowed' => false,
                'code' => $creditDecision['code'],
                'message' => $creditDecision['code'] === 'REG_CREDIT_LIMIT'
                    ? 'Tổng tín chỉ sau đăng ký vượt mức 30.'
                    : 'Số tín chỉ đầu vào không hợp lệ.',
                'details' => $creditDecision,
            ];
        }

        if (! $scheduleCheckedFirst && $this->scheduleConflicts->hasConflict($registeredSlots, $candidateSlot)) {
            return $this->scheduleConflictResult();
        }

        $missingCourseIds = $this->prerequisites->missingCourseIds(
            $requiredCourseIds,
            $this->courseResults->passedCourseIds($studentId),
        );
        if ($missingCourseIds !== []) {
            return [
                'allowed' => false,
                'code' => 'REG_PREREQUISITE',
                'message' => 'Bạn chưa đạt học phần tiên quyết.',
                'details' => ['missing_course_ids' => $missingCourseIds],
            ];
        }

        return [
            'allowed' => true,
            'code' => null,
            'message' => 'Đủ điều kiện đăng ký.',
            'details' => [
                'total_credits' => $creditDecision['total_credits'],
                'max_credits' => CreditLoadPolicy::MAX_CREDITS_PER_TERM,
            ],
        ];
    }

    /** @return array{allowed: false, code: string, message: string, details: array<string, mixed>} */
    private function scheduleConflictResult(): array
    {
        return [
            'allowed' => false,
            'code' => 'REG_SCHEDULE_CONFLICT',
            'message' => 'Lịch học bị trùng với một lớp đã đăng ký.',
            'details' => [],
        ];
    }
}
