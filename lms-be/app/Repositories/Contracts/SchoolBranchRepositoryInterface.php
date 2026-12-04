<?php

namespace App\Repositories\Contracts;

use App\Models\SchoolBranch;

/**
 * @extends BaseRepositoryInterface<SchoolBranch>
 */
interface SchoolBranchRepositoryInterface extends BaseRepositoryInterface
{
    public function findActiveByUuidInSchool(string $uuid, int $schoolId): ?SchoolBranch;
}
