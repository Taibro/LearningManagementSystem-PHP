<?php

namespace App\Repositories\Eloquent;

use App\Models\CourseClass;
use App\Repositories\Contracts\CourseClassRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepository<CourseClass>
 */
class CourseClassRepository extends BaseRepository implements CourseClassRepositoryInterface
{
    public function __construct(CourseClass $model)
    {
        parent::__construct($model);
    }

    public function existsByCodeInSchool(string $code, int $schoolId): bool
    {
        return $this->query()
            ->where('school_id', $schoolId)
            ->whereRaw('UPPER(code) = ?', [strtoupper(trim($code))])
            ->exists();
    }

    public function findByUuidInSchool(string $uuid, int $schoolId): ?CourseClass
    {
        return $this->query()
            ->with(['course', 'semester', 'teacher.user', 'schedules.room.school_branch'])
            ->where('school_id', $schoolId)
            ->where('classes_id', strtolower(trim($uuid)))
            ->first();
    }

    public function findByUuidInSchoolForUpdate(string $uuid, int $schoolId): ?CourseClass
    {
        return $this->query()
            ->with(['course', 'semester', 'schedules'])
            ->where('school_id', $schoolId)
            ->where('classes_id', strtolower(trim($uuid)))
            ->lockForUpdate()
            ->first();
    }

    public function findOpenClassesBySemesterInSchool(int $schoolId, int $semesterId): Collection
    {
        return $this->query()
            ->with(['course', 'teacher.user', 'schedules.room.school_branch'])
            ->withCount(['enrollments as enrolled_count' => static function ($query): void {
                $query->where('status', 'ENROLLED');
            }])
            ->where('school_id', $schoolId)
            ->where('semester_id', $semesterId)
            ->whereIn('status', ['UPCOMING', 'ONGOING'])
            ->orderBy('code')
            ->get();
    }

    public function findAllOpenClasses(?int $schoolId = null): Collection
    {
        $query = $this->query()
            ->with(['enrollments' => static function ($q): void {
                $q->where('status', 'ENROLLED')->with('student');
            }])
            ->whereIn('status', ['UPCOMING', 'ONGOING']);

        if ($schoolId !== null) {
            $query->where('school_id', $schoolId);
        }

        return $query->orderBy('school_id')->orderBy('id')->get();
    }

    public function getTeacherIdsWhoTaughtCourse(int $schoolId, int $courseId, array $teacherIds): array
    {
        if ($teacherIds === []) {
            return [];
        }

        $primaryTeachers = $this->query()
            ->where('school_id', $schoolId)
            ->where('course_id', $courseId)
            ->whereIn('teacher_id', $teacherIds)
            ->distinct()
            ->pluck('teacher_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        $coTeachers = $this->query()
            ->join('class_teacher', 'class_teacher.class_id', '=', 'classes.id')
            ->where('classes.school_id', $schoolId)
            ->where('classes.course_id', $courseId)
            ->whereIn('class_teacher.teacher_id', $teacherIds)
            ->distinct()
            ->pluck('class_teacher.teacher_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        return array_values(array_unique(array_merge($primaryTeachers, $coTeachers)));
    }
}
