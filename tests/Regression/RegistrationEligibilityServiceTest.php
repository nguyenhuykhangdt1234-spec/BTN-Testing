<?php

namespace Tests\Regression;

use App\Services\CreditLoadPolicy;
use App\Services\PrerequisiteChecker;
use App\Services\RegistrationEligibilityService;
use App\Services\ScheduleConflictChecker;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\Stubs\CourseResultProviderStub;

class RegistrationEligibilityServiceTest extends TestCase
{
    private function makeService(array $passedCourseIds): RegistrationEligibilityService
    {
        return new RegistrationEligibilityService(
            new CreditLoadPolicy,
            new ScheduleConflictChecker,
            new PrerequisiteChecker,
            new CourseResultProviderStub($passedCourseIds),
        );
    }

    public static function eligibilityCases(): array
    {
        $existingSlot = [['weekday' => 2, 'start_time' => '08:00', 'end_time' => '10:00']];
        $freeSlot = ['weekday' => 3, 'start_time' => '13:00', 'end_time' => '15:00'];
        $adjacentSlot = ['weekday' => 2, 'start_time' => '10:00', 'end_time' => '12:00'];
        $conflictSlot = ['weekday' => 2, 'start_time' => '09:00', 'end_time' => '11:00'];

        return [
            'TC_RE_01 | 8.3 | DT | hop le ca 3 dieu kien (co tien quyet da dat)' => [
                12, 3, $existingSlot, $freeSlot, [101, 205], [101, 205, 310], true, null, 15,
            ],
            'TC_RE_02 | 8.3 | DT | hop le ca 3 dieu kien (khong co tien quyet)' => [
                12, 3, $existingSlot, $freeSlot, [], [], true, null, 15,
            ],
            'TC_RE_03 | 8.3 | DT | chi loi dau vao tin chi khong hop le' => [
                10, 0, $existingSlot, $freeSlot, [101], [101], false, 'REG_CREDIT_INPUT', null,
            ],
            'TC_RE_04 | 8.3 | DT | chi vuot gioi han tin chi' => [
                28, 3, $existingSlot, $freeSlot, [101], [101], false, 'REG_CREDIT_LIMIT', null,
            ],
            'TC_RE_05 | 8.3 | DT | chi trung lich hoc' => [
                12, 3, $existingSlot, $conflictSlot, [101], [101], false, 'REG_SCHEDULE_CONFLICT', null,
            ],
            'TC_RE_06 | 8.3 | DT | chi thieu hoc phan tien quyet' => [
                12, 3, $existingSlot, $freeSlot, [101, 205], [101], false, 'REG_PREREQUISITE', null,
            ],
            'TC_RE_07 | 8.3 | DT | vuot tin chi VA trung lich -> uu tien tin chi' => [
                28, 3, $existingSlot, $conflictSlot, [101], [101], false, 'REG_CREDIT_LIMIT', null,
            ],
            'TC_RE_08 | 8.3 | DT | tin chi khong hop le VA trung lich -> uu tien tin chi' => [
                -1, 3, $existingSlot, $conflictSlot, [101], [101], false, 'REG_CREDIT_INPUT', null,
            ],
            'TC_RE_09 | 8.3 | DT | vuot tin chi VA thieu tien quyet -> uu tien tin chi' => [
                28, 3, $existingSlot, $freeSlot, [101, 205], [], false, 'REG_CREDIT_LIMIT', null,
            ],
            'TC_RE_10 | 8.3 | DT | trung lich VA thieu tien quyet -> uu tien trung lich' => [
                12, 3, $existingSlot, $conflictSlot, [101, 205], [], false, 'REG_SCHEDULE_CONFLICT', null,
            ],
            'TC_RE_11 | 8.3 | DT | sai ca 3 dieu kien (dau vao tin chi sai) -> uu tien tin chi' => [
                10, 0, $existingSlot, $conflictSlot, [101, 205], [], false, 'REG_CREDIT_INPUT', null,
            ],
            'TC_RE_12 | 8.3 | BVA | dung bien 30 tin chi va lich tiep giap' => [
                27, 3, $existingSlot, $adjacentSlot, [101], [101], true, null, 30,
            ],
	    'TC_RE_13 | 8.3 | DT | vuot tin chi, trung lich VA thieu tien quyet -> uu tien tin chi' => [
    28, 3, $existingSlot, $conflictSlot, [101, 205], [], false, 'REG_CREDIT_LIMIT', null,
	    
	    ],
	    'TC_RE_14 | 8.3 | DT | dau vao tin chi sai VA thieu tien quyet -> uu tien tin chi' => [
    10, 0, $existingSlot, $freeSlot, [101, 205], [], false, 'REG_CREDIT_INPUT', null,
	    ],

        ];
    }

    #[DataProvider('eligibilityCases')]
    public function test_evaluates_registration_eligibility_in_priority_order(
        int $currentCredits,
        int $requestedCredits,
        array $registeredSlots,
        array $candidateSlot,
        array $requiredCourseIds,
        array $passedCourseIds,
        bool $expectedAllowed,
        ?string $expectedCode,
        ?int $expectedTotalCredits,
    ): void {
        $result = $this->makeService($passedCourseIds)->evaluate(
            1,
            $currentCredits,
            $requestedCredits,
            $registeredSlots,
            $candidateSlot,
            $requiredCourseIds,
        );

        $this->assertSame($expectedAllowed, $result['allowed']);
        $this->assertSame($expectedCode, $result['code']);
        $this->assertIsString($result['message']);
        $this->assertNotSame('', $result['message']);
        $this->assertIsArray($result['details']);

        if ($expectedAllowed) {
            $this->assertSame($expectedTotalCredits, $result['details']['total_credits']);
        }
    }
}
