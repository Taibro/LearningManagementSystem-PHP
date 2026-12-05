<?php

namespace App\Repositories\Eloquent;

use App\Models\Schedule;
use App\Repositories\Contracts\ScheduleRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepository<Schedule>
 */
class ScheduleRepository extends BaseRepository implements ScheduleRepositoryInterface
{
    public function __construct(Schedule $model)
    {
        parent::__construct($model);
    }

    public function findByUuidInSchool(string $uuid, int $schoolId): ?Schedule
    {
        return $this->query()
            ->with(['class.course', 'class.teachers', 'room.school_branch'])
            ->where('school_id', $schoolId)
            ->where('schedules_id', strtolower(trim($uuid)))
            ->where('is_active', true)
            ->whereHas('class', static function ($query): void {
                $query->where('status', '!=', 'CANCELLED');
            })
            ->first();
    }

    public function findActiveOverlappingInSchool(int $schoolId, string $effectiveFrom, string $effectiveTo): Collection
    {
        return $this->query()
            ->with(['class.teachers'])
            ->where('school_id', $schoolId)
            ->where('is_active', true)
            ->whereDate('effective_from', '<=', $effectiveTo)
            ->whereDate('effective_to', '>=', $effectiveFrom)
            ->whereHas('class', static function ($query): void {
                $query->where('status', '!=', 'CANCELLED');
            })
            ->get();
    }

    public function findActiveForStudentInWindow(int $schoolId, int $studentId, string $weekStart, string $weekEnd): Collection
    {
        return $this->query()
            ->with(['class.course', 'class.teacher.user', 'room.school_branch'])
            ->where('school_id', $schoolId)
            ->where('is_active', true)
            ->whereDate('effective_from', '<=', $weekEnd)
            ->whereDate('effective_to', '>=', $weekStart)
            ->whereHas('class', static function ($classQuery) use ($studentId): void {
                $classQuery->where('status', '!=', 'CANCELLED')
                    ->whereHas('enrollments', static function ($enrollmentQuery) use ($studentId): void {
                        $enrollmentQuery->where('student_id', $studentId)
                            ->whereIn('status', ['ENROLLED', 'COMPLETED']);
                    });
            })
            ->get();
    }

    public function findActiveForLecturerInWindow(int $schoolId, int $teacherId, string $weekStart, string $weekEnd): Collection
    {
        return $this->query()
            ->with(['class.course', 'class.teacher.user', 'room.school_branch'])
            ->where('school_id', $schoolId)
            ->where('is_active', true)
            ->whereDate('effective_from', '<=', $weekEnd)
            ->whereDate('effective_to', '>=', $weekStart)
            ->whereHas('class', static function ($classQuery) use ($teacherId): void {
                $classQuery->where('status', '!=', 'CANCELLED')
                    ->where(static function ($teacherScope) use ($teacherId): void {
                        $teacherScope->where('teacher_id', $teacherId)
                            ->orWhereHas('teachers', static function ($coTeacherQuery) use ($teacherId): void {
                                $coTeacherQuery->where('teachers.id', $teacherId);
                            });
                    });
            })
            ->get();
    }
}
