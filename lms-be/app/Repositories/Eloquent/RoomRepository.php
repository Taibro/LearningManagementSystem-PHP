<?php

namespace App\Repositories\Eloquent;

use App\Models\Room;
use App\Repositories\Contracts\RoomRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepository<Room>
 */
class RoomRepository extends BaseRepository implements RoomRepositoryInterface
{
    public function __construct(Room $model)
    {
        parent::__construct($model);
    }

    public function findActiveCandidates(
        int $schoolId,
        int $minCapacity,
        array $roomTypes,
        ?int $preferredBranchId = null,
    ): Collection {
        if ($roomTypes === []) {
            return new Collection;
        }

        $query = $this->query()
            ->with('school_branch')
            ->where('school_id', $schoolId)
            ->where('is_active', true)
            ->where('capacity', '>=', $minCapacity)
            ->whereIn('room_type', $roomTypes);

        if ($preferredBranchId !== null) {
            $query->orderByRaw('CASE WHEN branch_id = ? THEN 0 ELSE 1 END', [$preferredBranchId]);
        }

        return $query
            ->orderByRaw('(capacity - ?) ASC', [$minCapacity])
            ->orderBy('id')
            ->get();
    }
}
