<?php

namespace App\Repositories\Contracts;

use App\Models\Schedule;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepositoryInterface<Schedule>
 */
interface ScheduleRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * Find active schedules in the school whose effective date window overlaps [effectiveFrom, effectiveTo].
     *
     * @return Collection<int, Schedule>
     */
    public function findActiveOverlappingInSchool(int $schoolId, string $effectiveFrom, string $effectiveTo): Collection;
}
