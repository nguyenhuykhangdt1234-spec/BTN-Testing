<?php

namespace App\Services;

use App\Contracts\CourseResultProvider;
use App\Models\CourseResult;

class EloquentCourseResultProvider implements CourseResultProvider
{
    public function passedCourseIds(int $studentId): array
    {
        return CourseResult::query()
            ->where('student_id', $studentId)
            ->where('result', 'Passed')
            ->pluck('course_id')
            ->map(fn ($courseId) => (int) $courseId)
            ->all();
    }
}
