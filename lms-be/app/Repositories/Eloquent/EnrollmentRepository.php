<?php

namespace App\Repositories\Eloquent;

use App\Models\Enrollment;
use App\Repositories\Contracts\EnrollmentRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepository<Enrollment>
 */
class EnrollmentRepository extends BaseRepository implements EnrollmentRepositoryInterface
{
    public function __construct(Enrollment $model)
    {
        parent::__construct($model);
    }

    public function findByClassAndStudent(int $schoolId, int $classId, int $studentId): ?Enrollment
    {
        return $this->query()
            ->where('school_id', $schoolId)
            ->where('class_id', $classId)
            ->where('student_id', $studentId)
            ->first();
    }

    public function findActiveByStudentInSemester(int $schoolId, int $studentId, int $semesterId): Collection
    {
        return $this->query()
            ->with(['class.course', 'class.schedules'])
            ->where('school_id', $schoolId)
            ->where('student_id', $studentId)
            ->where('status', 'ENROLLED')
            ->whereHas('class', static function ($query) use ($semesterId): void {
                $query->where('semester_id', $semesterId)
                    ->where('status', '!=', 'CANCELLED');
            })
            ->get();
    }

    public function findHistoryByStudent(int $schoolId, int $studentId): Collection
    {
        return $this->query()
            ->with(['class.course'])
            ->where('school_id', $schoolId)
            ->where('student_id', $studentId)
            ->get();
    }

    public function countEnrolledInClass(int $schoolId, int $classId): int
    {
        return $this->query()
            ->where('school_id', $schoolId)
            ->where('class_id', $classId)
            ->where('status', 'ENROLLED')
            ->count();
    }

    public function getEnrolledStudentUuidsForClass(int $schoolId, int $classId): array
    {
        return $this->query()
            ->join('students', 'students.id', '=', 'enrollments.student_id')
            ->where('enrollments.school_id', $schoolId)
            ->where('enrollments.class_id', $classId)
            ->where('enrollments.status', 'ENROLLED')
            ->pluck('students.students_id')
            ->map(static fn (mixed $uuid): string => strtolower((string) $uuid))
            ->values()
            ->all();
    }
}
