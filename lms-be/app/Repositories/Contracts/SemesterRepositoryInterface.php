<?php

namespace App\Repositories\Contracts;

use App\Models\Semester;

/**
 * @extends BaseRepositoryInterface<Semester>
 */
interface SemesterRepositoryInterface extends BaseRepositoryInterface
{
    public function findByUuidInSchool(string $uuid, int $schoolId): ?Semester;
}
