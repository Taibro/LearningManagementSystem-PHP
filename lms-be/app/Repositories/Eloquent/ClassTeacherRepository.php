<?php

namespace App\Repositories\Eloquent;

use App\Models\ClassTeacher;
use App\Repositories\Contracts\ClassTeacherRepositoryInterface;

/**
 * @extends BaseRepository<ClassTeacher>
 */
class ClassTeacherRepository extends BaseRepository implements ClassTeacherRepositoryInterface
{
    public function __construct(ClassTeacher $model)
    {
        parent::__construct($model);
    }

    public function getSemesterAssignedPeriodsByTeachers(int $schoolId, int $semesterId, array $teacherIds): array
    {
        if ($teacherIds === []) {
            return [];
        }

        $rows = $this->query()
            ->join('classes', 'classes.id', '=', 'class_teacher.class_id')
            ->where('class_teacher.school_id', $schoolId)
            ->where('classes.semester_id', $semesterId)
            ->where('classes.status', '!=', 'CANCELLED')
            ->whereIn('class_teacher.teacher_id', $teacherIds)
            ->groupBy('class_teacher.teacher_id')
            ->selectRaw('class_teacher.teacher_id, COALESCE(SUM(class_teacher.assigned_periods), 0) as total_periods')
            ->get();

        $result = [];
        foreach ($rows as $row) {
            $result[(int) $row->getAttribute('teacher_id')] = (int) $row->getAttribute('total_periods');
        }

        return $result;
    }
}
