<?php

namespace App\Repositories\Contracts;

use App\Models\Teacher;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepositoryInterface<Teacher>
 */
interface TeacherRepositoryInterface extends BaseRepositoryInterface
{
    public function existsByCode(string $teacherCode): bool;

    public function findByCodeInSchool(string $teacherCode, int $schoolId): ?Teacher;

    public function firstOrCreateForUser(int $schoolId, int $userId, string $teacherCode): Teacher;

    public function findByUuidInSchool(string $uuid, int $schoolId): ?Teacher;

    public function findByUserIdInSchool(int $userId, int $schoolId): ?Teacher;

    /**
     * Find active teachers in a school (optionally narrowed by department) for class assignment.
     *
     * @return Collection<int, Teacher>
     */
    public function findActiveCandidatesInSchool(int $schoolId, ?int $departmentId): Collection;
}
