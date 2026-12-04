<?php

namespace App\Repositories\Eloquent;

use App\Models\Semester;
use App\Repositories\Contracts\SemesterRepositoryInterface;

/**
 * @extends BaseRepository<Semester>
 */
class SemesterRepository extends BaseRepository implements SemesterRepositoryInterface
{
    public function __construct(Semester $model)
    {
        parent::__construct($model);
    }

    public function findByUuidInSchool(string $uuid, int $schoolId): ?Semester
    {
        return $this->query()
            ->where('school_id', $schoolId)
            ->where('semesters_id', strtolower(trim($uuid)))
            ->first();
    }
}
