<?php

namespace App\Repositories\Contracts;

use App\Models\CourseClass;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepositoryInterface<CourseClass>
 */
interface CourseClassRepositoryInterface extends BaseRepositoryInterface
{
    public function existsByCodeInSchool(string $code, int $schoolId): bool;

    public function findByUuidInSchool(string $uuid, int $schoolId): ?CourseClass;

    public function findByUuidInSchoolForUpdate(string $uuid, int $schoolId): ?CourseClass;

    /**
     * Find UPCOMING/ONGOING classes for a semester with enrolled student counts.
     *
     * @return Collection<int, CourseClass>
     */
    public function findOpenClassesBySemesterInSchool(int $schoolId, int $semesterId): Collection;

    /**
     * Find all open classes (for Redis slot synchronization command).
     *
     * @return Collection<int, CourseClass>
     */
    public function findAllOpenClasses(?int $schoolId = null): Collection;

    /**
     * Return distinct teacher IDs (from the provided list) who have previously taught the given course in this school.
     *
     * @param  list<int>  $teacherIds
     * @return list<int>
     */
    public function getTeacherIdsWhoTaughtCourse(int $schoolId, int $courseId, array $teacherIds): array;
}
