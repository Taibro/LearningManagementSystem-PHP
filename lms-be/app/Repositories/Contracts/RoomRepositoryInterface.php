<?php

namespace App\Repositories\Contracts;

use App\Models\Room;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepositoryInterface<Room>
 */
interface RoomRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * Find active candidate rooms matching minimum capacity and room types, ordered by Best-Fit.
     *
     * @param  list<string>  $roomTypes
     * @return Collection<int, Room>
     */
    public function findActiveCandidates(
        int $schoolId,
        int $minCapacity,
        array $roomTypes,
        ?int $preferredBranchId = null,
    ): Collection;
}
