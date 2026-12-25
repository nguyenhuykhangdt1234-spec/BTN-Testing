<?php

namespace App\Contracts;

interface CourseResultProvider
{
    /** @return array<int, int> */
    public function passedCourseIds(int $studentId): array;
}
