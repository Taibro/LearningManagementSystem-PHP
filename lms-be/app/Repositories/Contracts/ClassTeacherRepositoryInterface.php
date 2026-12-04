<?php

namespace App\Repositories\Contracts;

use App\Models\ClassTeacher;

/**
 * @extends BaseRepositoryInterface<ClassTeacher>
 */
interface ClassTeacherRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * Sum assigned periods per teacher in the given semester (excluding cancelled classes).
     *
     * @param  list<int>  $teacherIds
     * @return array<int, int>
     */
    public function getSemesterAssignedPeriodsByTeachers(int $schoolId, int $semesterId, array $teacherIds): array;
}
