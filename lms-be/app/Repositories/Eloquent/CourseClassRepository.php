<?php

namespace App\Repositories\Eloquent;

use App\Models\CourseClass;
use App\Repositories\Contracts\CourseClassRepositoryInterface;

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
