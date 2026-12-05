<?php

namespace App\Repositories\Eloquent;

use App\Models\ScheduleException;
use App\Repositories\Contracts\ScheduleExceptionRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepository<ScheduleException>
 */
class ScheduleExceptionRepository extends BaseRepository implements ScheduleExceptionRepositoryInterface
{
    public function __construct(ScheduleException $model)
    {
        parent::__construct($model);
    }

    public function findApprovedForStudentInWindow(int $schoolId, int $studentId, string $weekStart, string $weekEnd): Collection
    {
        return $this->query()
            ->with([
                'room.school_branch',
                'teacher.user',
                'schedule.class.course',
                'schedule.class.teacher.user',
                'schedule.room.school_branch',
            ])
            ->where('school_id', $schoolId)
            ->where('status', 'APPROVED')
            ->where(static function ($dateScope) use ($weekStart, $weekEnd): void {
                $dateScope->whereBetween('exception_date', [$weekStart, $weekEnd])
                    ->orWhereBetween('new_date', [$weekStart, $weekEnd]);
            })
            ->whereHas('schedule', static function ($scheduleQuery) use ($studentId): void {
                $scheduleQuery->where('is_active', true)
                    ->whereHas('class', static function ($classQuery) use ($studentId): void {
                        $classQuery->where('status', '!=', 'CANCELLED')
                            ->whereHas('enrollments', static function ($enrollmentQuery) use ($studentId): void {
                                $enrollmentQuery->where('student_id', $studentId)
                                    ->whereIn('status', ['ENROLLED', 'COMPLETED']);
                            });
                    });
            })
            ->get();
    }

    public function findApprovedForLecturerInWindow(int $schoolId, int $teacherId, string $weekStart, string $weekEnd): Collection
    {
        return $this->query()
            ->with([
                'room.school_branch',
                'teacher.user',
                'schedule.class.course',
                'schedule.class.teacher.user',
                'schedule.room.school_branch',
            ])
            ->where('school_id', $schoolId)
            ->where('status', 'APPROVED')
            ->where(static function ($dateScope) use ($weekStart, $weekEnd): void {
                $dateScope->whereBetween('exception_date', [$weekStart, $weekEnd])
                    ->orWhereBetween('new_date', [$weekStart, $weekEnd]);
            })
            ->where(static function ($ownerScope) use ($teacherId): void {
                $ownerScope->where('substitute_teacher_id', $teacherId)
                    ->orWhereHas('schedule', static function ($scheduleQuery) use ($teacherId): void {
                        $scheduleQuery->where('is_active', true)
                            ->whereHas('class', static function ($classQuery) use ($teacherId): void {
                                $classQuery->where('status', '!=', 'CANCELLED')
                                    ->where(static function ($teacherScope) use ($teacherId): void {
                                        $teacherScope->where('teacher_id', $teacherId)
                                            ->orWhereHas('teachers', static function ($coTeacherQuery) use ($teacherId): void {
                                                $coTeacherQuery->where('teachers.id', $teacherId);
                                            });
                                    });
                            });
                    });
            })
            ->get();
    }

    public function isTeacherApprovedSubstituteForScheduleOnDate(int $schoolId, int $scheduleId, int $teacherId, string $date): bool
    {
        return $this->query()
            ->where('school_id', $schoolId)
            ->where('schedule_id', $scheduleId)
            ->where('substitute_teacher_id', $teacherId)
            ->where('status', 'APPROVED')
            ->where(static function ($dateQuery) use ($date): void {
                $dateQuery->whereDate('exception_date', $date)
                    ->orWhereDate('new_date', $date);
            })
            ->exists();
    }
}
