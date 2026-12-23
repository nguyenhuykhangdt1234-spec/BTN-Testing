<?php

namespace Tests\Integration;

use App\Contracts\CourseResultProvider;
use App\Services\EloquentCourseResultProvider;
use App\Services\RegistrationEligibilityService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use Tests\Regression\RegistrationEligibilityServiceTest;
use Tests\TestCase;

/**
 * SRS 2.2: chạy lại nhóm test TC_RE với module kết quả học tập thật thay cho stub.
 * Cần MySQL đã migrate và seed, nên đặt ngoài tests/Unit và tests/Regression để GitHub Actions không chạy.
 * Mọi thay đổi dữ liệu nằm trong transaction và được rollback sau mỗi test.
 */
class RegistrationEligibilityRealModuleTest extends TestCase
{
    use DatabaseTransactions;

    #[DataProviderExternal(RegistrationEligibilityServiceTest::class, 'eligibilityCases')]
    public function test_dieu_kien_dang_ky_voi_module_that(
        int $current,
        int $requested,
        array $candidate,
        array $required,
        array $passed,
        ?string $code,
    ): void {
        $studentId = (int) DB::table('students')->min('id');
        // Mã học phần 101, 205 của bộ test không có trong bảng courses, nên tạm tắt kiểm tra khóa ngoại.
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::table('course_results')->where('student_id', $studentId)->delete();
        foreach ($passed as $courseId) {
            DB::table('course_results')->insert(['student_id' => $studentId, 'course_id' => $courseId, 'result' => 'Passed']);
        }
        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        $this->assertInstanceOf(EloquentCourseResultProvider::class, $this->app->make(CourseResultProvider::class));
        $registered = [['weekday' => 2, 'start_time' => '08:00', 'end_time' => '10:00']];

        $result = $this->app->make(RegistrationEligibilityService::class)
            ->evaluate($studentId, $current, $requested, $registered, $candidate, $required);

        $this->assertSame($code, $result['code']);
        $this->assertSame($code === null, $result['allowed']);
        $this->assertIsString($result['message']);
        $this->assertNotSame('', trim($result['message']));
        $this->assertIsArray($result['details']);
        if ($code === null) {
            $this->assertContains($current + $requested, $result['details']);
        }
    }
}
