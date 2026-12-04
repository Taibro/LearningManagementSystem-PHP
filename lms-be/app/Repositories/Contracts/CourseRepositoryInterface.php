<?php

namespace App\Repositories\Contracts;

use App\Models\Course;

/**
 * @extends BaseRepositoryInterface<Course>
 */
interface CourseRepositoryInterface extends BaseRepositoryInterface
{
    public function findActiveByUuidInSchool(string $uuid, int $schoolId): ?Course;
}
