<?php

namespace App\Services;

use App\Support\DefectSwitch;

class PrerequisiteChecker
{
    /**
     * @param  array<int, int>  $requiredCourseIds
     * @param  array<int, int>  $passedCourseIds
     * @return array<int, int>
     */
    public function missingCourseIds(array $requiredCourseIds, array $passedCourseIds): array
    {
        $required = array_values(array_map('intval', $requiredCourseIds));
        if (! (new DefectSwitch)->active('unit_prerequisite_duplicate_result')) {
            $required = array_values(array_unique($required));
        }
        $passed = array_values(array_unique(array_map('intval', $passedCourseIds)));

        return array_values(array_diff($required, $passed));
    }

    /** @param array<int, int> $requiredCourseIds @param array<int, int> $passedCourseIds */
    public function isSatisfied(array $requiredCourseIds, array $passedCourseIds): bool
    {
        return $this->missingCourseIds($requiredCourseIds, $passedCourseIds) === [];
    }
}
