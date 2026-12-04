<?php

namespace App\Repositories\Eloquent;

use App\Models\Schedule;
use App\Repositories\Contracts\ScheduleRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepository<Schedule>
 */
class ScheduleRepository extends BaseRepository implements ScheduleRepositoryInterface
{
    public function __construct(Schedule $model)
    {
        parent::__construct($model);
    }

    public function findActiveOverlappingInSchool(int $schoolId, string $effectiveFrom, string $effectiveTo): Collection
    {
        return $this->query()
            ->with(['class.teachers'])
            ->where('school_id', $schoolId)
            ->where('is_active', true)
            ->whereDate('effective_from', '<=', $effectiveTo)
            ->whereDate('effective_to', '>=', $effectiveFrom)
            ->whereHas('class', static function ($query): void {
                $query->where('status', '!=', 'CANCELLED');
            })
            ->get();
    }
}
