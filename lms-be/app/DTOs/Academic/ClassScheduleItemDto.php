<?php

namespace App\DTOs\Academic;

use JsonSerializable;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ClassScheduleItemDto',
    title: 'Class Schedule Item',
    description: 'Generated non-conflicting schedule slot with UUID identifiers for schedule, room, and branch',
)]
final class ClassScheduleItemDto implements JsonSerializable
{
    public function __construct(
        #[OA\Property(description: 'Public UUID of the schedule record')]
        public readonly string $id,

        #[OA\Property(description: 'Public UUID of the assigned room')]
        public readonly string $roomId,

        #[OA\Property]
        public readonly string $roomCode,

        #[OA\Property]
        public readonly string $roomName,

        #[OA\Property]
        public readonly string $roomType,

        #[OA\Property(description: 'Public UUID of the campus branch', nullable: true)]
        public readonly ?string $branchId,

        #[OA\Property]
        public readonly int $dayOfWeek,

        #[OA\Property]
        public readonly int $startPeriod,

        #[OA\Property]
        public readonly int $endPeriod,

        #[OA\Property]
        public readonly string $startTime,

        #[OA\Property]
        public readonly string $endTime,

        #[OA\Property]
        public readonly string $effectiveFrom,

        #[OA\Property]
        public readonly string $effectiveTo,

        #[OA\Property]
        public readonly string $sessionType,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'roomId' => $this->roomId,
            'roomCode' => $this->roomCode,
            'roomName' => $this->roomName,
            'roomType' => $this->roomType,
            'branchId' => $this->branchId,
            'dayOfWeek' => $this->dayOfWeek,
            'startPeriod' => $this->startPeriod,
            'endPeriod' => $this->endPeriod,
            'startTime' => $this->startTime,
            'endTime' => $this->endTime,
            'effectiveFrom' => $this->effectiveFrom,
            'effectiveTo' => $this->effectiveTo,
            'sessionType' => $this->sessionType,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
