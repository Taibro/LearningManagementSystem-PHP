<?php

namespace App\Repositories\Eloquent;

use App\Models\Course;
use App\Repositories\Contracts\CourseRepositoryInterface;

/**
 * @extends BaseRepository<Course>
 */
class CourseRepository extends BaseRepository implements CourseRepositoryInterface
{
    public function __construct(Course $model)
    {
        parent::__construct($model);
    }

    public function findActiveByUuidInSchool(string $uuid, int $schoolId): ?Course
    {
        return $this->query()
            ->with('department')
            ->where('school_id', $schoolId)
            ->where('courses_id', strtolower(trim($uuid)))
            ->where('is_active', true)
            ->first();
    }
}
