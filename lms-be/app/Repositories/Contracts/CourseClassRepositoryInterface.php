<?php

namespace App\Repositories\Contracts;

use App\Models\CourseClass;

/**
 * @extends BaseRepositoryInterface<CourseClass>
 */
interface CourseClassRepositoryInterface extends BaseRepositoryInterface
{
    public function existsByCodeInSchool(string $code, int $schoolId): bool;

    /**
     * Return distinct teacher IDs (from the provided list) who have previously taught the given course in this school.
     *
     * @param  list<int>  $teacherIds
     * @return list<int>
     */
    public function getTeacherIdsWhoTaughtCourse(int $schoolId, int $courseId, array $teacherIds): array;
}
