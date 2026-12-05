<?php

namespace App\Repositories\Contracts;

use App\Models\Schedule;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepositoryInterface<Schedule>
 */
interface ScheduleRepositoryInterface extends BaseRepositoryInterface
{
    public function findByUuidInSchool(string $uuid, int $schoolId): ?Schedule;

    /**
     * Find active schedules in the school whose effective date window overlaps [effectiveFrom, effectiveTo].
     *
     * @return Collection<int, Schedule>
     */
    public function findActiveOverlappingInSchool(int $schoolId, string $effectiveFrom, string $effectiveTo): Collection;

    /**
     * Find active recurring schedules for a student's ENROLLED/COMPLETED classes overlapping [weekStart, weekEnd].
     *
     * @return Collection<int, Schedule>
     */
    public function findActiveForStudentInWindow(int $schoolId, int $studentId, string $weekStart, string $weekEnd): Collection;

    /**
     * Find active recurring schedules for a lecturer's assigned classes (primary or co-teacher) overlapping [weekStart, weekEnd].
     *
     * @return Collection<int, Schedule>
     */
    public function findActiveForLecturerInWindow(int $schoolId, int $teacherId, string $weekStart, string $weekEnd): Collection;
}
