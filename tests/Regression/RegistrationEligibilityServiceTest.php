<?php

namespace Tests\Regression;

use App\Services\CreditLoadPolicy;
use App\Services\PrerequisiteChecker;
use App\Services\RegistrationEligibilityService;
use App\Services\ScheduleConflictChecker;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\Stubs\CourseResultProviderStub;

/**
 * Kiểm thử tích hợp: ba module thật, riêng kết quả học tập dùng stub (SRS 8.4).
 * Quy ước tên bộ dữ liệu: xem CreditLoadPolicyTest.
 */
class RegistrationEligibilityServiceTest extends TestCase
{
    /** Lớp đã đăng ký trong mọi test case: thứ 2, 08:00 - 10:00. */
    private const REGISTERED = [['weekday' => 2, 'start_time' => '08:00', 'end_time' => '10:00']];

    private const FREE = ['weekday' => 3, 'start_time' => '08:00', 'end_time' => '10:00'];

    private const OVERLAP = ['weekday' => 2, 'start_time' => '09:00', 'end_time' => '11:00'];

    private const ADJACENT = ['weekday' => 2, 'start_time' => '10:00', 'end_time' => '12:00'];

    public static function eligibilityCases(): array
    {
        return [
            // [currentCredits, requestedCredits, candidateSlot, requiredCourseIds, học phần đã đạt (stub), code mong đợi]
            'TC_RE_01 | 8.3, 8.4 | DT | Mọi điều kiện đạt, đủ tiên quyết' => [15, 4, self::FREE, [101, 205], [101, 205], null],
            'TC_RE_02 | 8.3 | DT | Chỉ sai đầu vào tín chỉ' => [15, 0, self::FREE, [101], [101], 'REG_CREDIT_INPUT'],
            'TC_RE_03 | 8.3 | DT | Chỉ vượt tín chỉ' => [28, 4, self::FREE, [101], [101], 'REG_CREDIT_LIMIT'],
            'TC_RE_04 | 8.3 | DT | Chỉ trùng lịch' => [15, 4, self::OVERLAP, [101], [101], 'REG_SCHEDULE_CONFLICT'],
            'TC_RE_05 | 8.3, 8.4 | DT | Chỉ thiếu tiên quyết' => [15, 4, self::FREE, [101, 205], [101], 'REG_PREREQUISITE'],
            'TC_RE_06 | 8.3 | DT | Vượt tín chỉ và trùng lịch' => [28, 4, self::OVERLAP, [101], [101], 'REG_CREDIT_LIMIT'],
            'TC_RE_07 | 8.3 | DT | Vượt tín chỉ và thiếu tiên quyết' => [28, 4, self::FREE, [101], [], 'REG_CREDIT_LIMIT'],
            'TC_RE_08 | 8.3 | DT | Trùng lịch và thiếu tiên quyết' => [15, 4, self::OVERLAP, [101], [], 'REG_SCHEDULE_CONFLICT'],
            'TC_RE_09 | 8.3 | DT | Vượt tín chỉ, trùng lịch, thiếu tiên quyết' => [28, 4, self::OVERLAP, [101], [], 'REG_CREDIT_LIMIT'],
            'TC_RE_10 | 8.3 | DT | Sai đầu vào, trùng lịch, thiếu tiên quyết' => [-1, 4, self::OVERLAP, [101], [], 'REG_CREDIT_INPUT'],
            'TC_RE_11 | 3.4, 8.3 | BVA | Tổng đúng 30' => [27, 3, self::FREE, [101], [101], null],
            'TC_RE_12 | 3.4, 8.3 | BVA | Tổng 31' => [28, 3, self::FREE, [101], [101], 'REG_CREDIT_LIMIT'],
            'TC_RE_13 | 4.3, 8.3 | BVA | Lớp mới tiếp giáp lớp đã có' => [15, 4, self::ADJACENT, [101], [101], null],
            'TC_RE_14 | 5.2, 8.3 | EP | Học phần không có tiên quyết' => [15, 4, self::FREE, [], [], null],
            'TC_RE_15 | 5.2, 8.3 | EP | Mã tiên quyết lặp, đã đạt' => [15, 4, self::FREE, [101, 101], [101], null],
        ];
    }

    #[DataProvider('eligibilityCases')]
    public function test_dieu_kien_dang_ky(
        int $current,
        int $requested,
        array $candidate,
        array $required,
        array $passed,
        ?string $code,
    ): void {
        $service = new RegistrationEligibilityService(
            new CreditLoadPolicy,
            new ScheduleConflictChecker,
            new PrerequisiteChecker,
            new CourseResultProviderStub($passed),
        );

        $result = $service->evaluate(1, $current, $requested, self::REGISTERED, $candidate, $required);

        $this->assertSame($code, $result['code']);
        $this->assertSame($code === null, $result['allowed']);
        $this->assertIsString($result['message']);
        $this->assertNotSame('', trim($result['message']));
        $this->assertIsArray($result['details']);

        if ($code === null) {
            // SRS 8.3 không nêu tên khóa, nên chỉ kiểm tra details có chứa giá trị tổng.
            $values = [];
            array_walk_recursive($result['details'], function ($value) use (&$values): void {
                $values[] = $value;
            });
            $this->assertContains($current + $requested, $values);
        }
    }
}
