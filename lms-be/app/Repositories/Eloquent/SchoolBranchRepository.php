<?php

namespace App\Repositories\Eloquent;

use App\Models\SchoolBranch;
use App\Repositories\Contracts\SchoolBranchRepositoryInterface;

/**
 * @extends BaseRepository<SchoolBranch>
 */
class SchoolBranchRepository extends BaseRepository implements SchoolBranchRepositoryInterface
{
    public function __construct(SchoolBranch $model)
    {
        parent::__construct($model);
    }

    public function findActiveByUuidInSchool(string $uuid, int $schoolId): ?SchoolBranch
    {
        return $this->query()
            ->where('school_id', $schoolId)
            ->where('school_branches_id', strtolower(trim($uuid)))
            ->where('is_active', true)
            ->first();
    }
}
