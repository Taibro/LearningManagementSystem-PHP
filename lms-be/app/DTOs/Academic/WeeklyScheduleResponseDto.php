<?php

namespace App\DTOs\Academic;

use JsonSerializable;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'WeeklyScheduleResponseDto',
    title: 'Weekly Schedule Response',
    description: 'Projected Monday-to-Sunday weekly schedule with approved exception overlays and UUID identifiers',
)]
final class WeeklyScheduleResponseDto implements JsonSerializable
{
    /**
     * @param  list<WeeklyScheduleSessionDto>  $sessions
     */
    public function __construct(
        #[OA\Property(description: 'Resolved schedule role: STUDENT or LECTURER')]
        public readonly string $role,

        #[OA\Property(description: 'Public UUID of the owner (students.students_id or teachers.teachers_id)')]
        public readonly string $ownerId,

        #[OA\Property(description: 'Student code or teacher code')]
        public readonly string $ownerCode,

        #[OA\Property]
        public readonly string $ownerName,

        #[OA\Property]
        public readonly string $timezone,

        #[OA\Property(description: 'Week start date (Monday, Y-m-d)')]
        public readonly string $weekStart,

        #[OA\Property(description: 'Week end date (Sunday, Y-m-d)')]
        public readonly string $weekEnd,

        #[OA\Property(description: 'Whether this response was served from Redis cache')]
        public readonly bool $cached,

        #[OA\Property]
        public readonly int $totalSessions,

        #[OA\Property(type: 'array', items: new OA\Items(ref: WeeklyScheduleSessionDto::class))]
        public readonly array $sessions,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'role' => $this->role,
            'ownerId' => $this->ownerId,
            'ownerCode' => $this->ownerCode,
            'ownerName' => $this->ownerName,
            'timezone' => $this->timezone,
            'weekStart' => $this->weekStart,
            'weekEnd' => $this->weekEnd,
            'cached' => $this->cached,
            'totalSessions' => $this->totalSessions,
            'sessions' => array_map(
                static fn (WeeklyScheduleSessionDto $item): array => $item->toArray(),
                $this->sessions,
            ),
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
