<?php

namespace Tests\Integration;

use App\Services\CreditLoadPolicy;
use App\Services\EloquentCourseResultProvider;
use App\Services\PrerequisiteChecker;
use App\Services\RegistrationEligibilityService;
use App\Services\ScheduleConflictChecker;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use Tests\Regression\RegistrationEligibilityServiceTest;
use Tests\TestCase;

class RegistrationEligibilityRealModuleTest extends TestCase
{
    private const TEST_STUDENT_ID = 999999;

    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
    }

    protected function tearDown(): void
    {
        try {
            DB::rollBack();
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
            parent::tearDown();
        }
    }

    private function seedPassedCourses(array $passedCourseIds): void
    {
        DB::table('course_results')->where('student_id', self::TEST_STUDENT_ID)->delete();

        foreach (array_unique($passedCourseIds) as $courseId) {
            DB::table('course_results')->insert([
                'student_id' => self::TEST_STUDENT_ID,
                'course_id' => $courseId,
                'result' => 'Passed',
            ]);
        }
    }

    private function makeService(): RegistrationEligibilityService
    {
        return new RegistrationEligibilityService(
            new CreditLoadPolicy,
            new ScheduleConflictChecker,
            new PrerequisiteChecker,
            new EloquentCourseResultProvider,
        );
    }

    #[DataProviderExternal(RegistrationEligibilityServiceTest::class, 'eligibilityCases')]
    public function test_evaluates_registration_eligibility_with_real_course_result_provider(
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
        $this->seedPassedCourses($passedCourseIds);

        $result = $this->makeService()->evaluate(
            self::TEST_STUDENT_ID,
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
