<?php

namespace App\Repositories\Contracts;

use App\Models\Enrollment;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepositoryInterface<Enrollment>
 */
interface EnrollmentRepositoryInterface extends BaseRepositoryInterface
{
    public function findByClassAndStudent(int $schoolId, int $classId, int $studentId): ?Enrollment;

    /**
     * Find active (ENROLLED) enrollments for a student in a specific semester.
     *
     * @return Collection<int, Enrollment>
     */
    public function findActiveByStudentInSemester(int $schoolId, int $studentId, int $semesterId): Collection;

    /**
     * Find full enrollment history for a student in the school.
     *
     * @return Collection<int, Enrollment>
     */
    public function findHistoryByStudent(int $schoolId, int $studentId): Collection;

    public function countEnrolledInClass(int $schoolId, int $classId): int;

    /**
     * Return public student UUIDs currently enrolled in the given class.
     *
     * @return list<string>
     */
    public function getEnrolledStudentUuidsForClass(int $schoolId, int $classId): array;
}
