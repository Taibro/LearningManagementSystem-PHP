<?php

namespace App\Repositories\Contracts;

use App\Models\ScheduleException;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepositoryInterface<ScheduleException>
 */
interface ScheduleExceptionRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * Find approved schedule exceptions affecting a student's enrolled/completed classes within [weekStart, weekEnd].
     *
     * @return Collection<int, ScheduleException>
     */
    public function findApprovedForStudentInWindow(int $schoolId, int $studentId, string $weekStart, string $weekEnd): Collection;

    /**
     * Find approved schedule exceptions affecting a lecturer's assigned classes OR where the lecturer is the substitute teacher within [weekStart, weekEnd].
     *
     * @return Collection<int, ScheduleException>
     */
    public function findApprovedForLecturerInWindow(int $schoolId, int $teacherId, string $weekStart, string $weekEnd): Collection;

    public function isTeacherApprovedSubstituteForScheduleOnDate(int $schoolId, int $scheduleId, int $teacherId, string $date): bool;
}
