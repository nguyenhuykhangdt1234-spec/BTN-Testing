<?php

namespace Tests\Support\Stubs;

use App\Contracts\CourseResultProvider;

/** Stub theo SRS 8.4: trả về đúng danh sách học phần đã đạt được truyền vào, không đọc cơ sở dữ liệu. */
class CourseResultProviderStub implements CourseResultProvider
{
    public function __construct(private array $passedCourseIds = []) {}

    public function passedCourseIds(int $studentId): array
    {
        return $this->passedCourseIds;
    }
}
