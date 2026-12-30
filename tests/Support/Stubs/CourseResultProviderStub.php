<?php

namespace Tests\Support\Stubs;

use App\Contracts\CourseResultProvider;

class CourseResultProviderStub implements CourseResultProvider
{
    /** @param array<int, int> $passedCourseIds */
    public function __construct(private array $passedCourseIds = [])
    {
    }

    /** @return array<int, int> */
    public function passedCourseIds(int $studentId): array
    {
        return $this->passedCourseIds;
    }
}
