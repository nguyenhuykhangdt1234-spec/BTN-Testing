<?php

namespace Tests\Regression;

use App\Services\PrerequisiteChecker;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Quy ước tên bộ dữ liệu: xem CreditLoadPolicyTest. */
class PrerequisiteCheckerTest extends TestCase
{
    public static function prerequisiteCases(): array
    {
        return [
            // [requiredCourseIds, passedCourseIds, isSatisfied, missingCourseIds]
            'TC_PR_01 | 5.2 | EP | Đạt đủ, có thêm học phần khác' => [[101, 205], [101, 205, 310], true, []],
            'TC_PR_02 | 5.2 | EP | Đạt đủ, khác thứ tự' => [[101, 205], [205, 101], true, []],
            'TC_PR_03 | 5.2 | EP | Thiếu một học phần' => [[101, 205], [101], false, [205]],
            'TC_PR_04 | 5.2 | EP | Thiếu nhiều học phần' => [[101, 205, 310], [205], false, [101, 310]],
            'TC_PR_05 | 5.2 | EP | Chỉ đạt học phần không liên quan' => [[101, 205], [999], false, [101, 205]],
            'TC_PR_06 | 5.2 | EP | Chưa đạt học phần nào' => [[101, 205], [], false, [101, 205]],
            'TC_PR_07 | 5.2 | EP | Không có tiên quyết' => [[], [101], true, []],
            'TC_PR_08 | 5.2 | EP | Cả hai danh sách rỗng' => [[], [], true, []],
            'TC_PR_09 | 5.2 | EP | Mã bắt buộc lặp, chưa đạt' => [[101, 101, 205], [205], false, [101]],
            'TC_PR_10 | 5.2 | EP | Mã bắt buộc lặp, đã đạt' => [[101, 101], [101], true, []],
            'TC_PR_11 | 5.2 | EP | Mã đã đạt lặp, vẫn thiếu mã khác' => [[101, 205], [101, 101], false, [205]],
            'TC_PR_12 | 5.2 | EP | Nhiều mã lặp xen kẽ, đều thiếu' => [[101, 205, 101, 205], [], false, [101, 205]],
        ];
    }

    #[DataProvider('prerequisiteCases')]
    public function test_kiem_tra_tien_quyet(array $required, array $passed, bool $satisfied, array $missing): void
    {
        $checker = new PrerequisiteChecker;
        $actualMissing = $checker->missingCourseIds($required, $passed);
        sort($actualMissing); // SRS không quy định thứ tự

        $this->assertSame($missing, $actualMissing);
        $this->assertSame($satisfied, $checker->isSatisfied($required, $passed));
    }
}
