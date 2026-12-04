<?php

namespace App\DTOs\Academic;

use JsonSerializable;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'CourseSummaryDto',
    title: 'Course Summary',
    description: 'Public UUID summary of the course associated with the class',
)]
final class CourseSummaryDto implements JsonSerializable
{
    public function __construct(
        #[OA\Property(description: 'Public UUID of the course')]
        public readonly string $id,

        #[OA\Property]
        public readonly string $code,

        #[OA\Property]
        public readonly string $name,

        #[OA\Property]
        public readonly int $credits,

        #[OA\Property]
        public readonly int $totalPeriods,

        #[OA\Property]
        public readonly int $theoryPeriods,

        #[OA\Property]
        public readonly int $practicePeriods,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'credits' => $this->credits,
            'totalPeriods' => $this->totalPeriods,
            'theoryPeriods' => $this->theoryPeriods,
            'practicePeriods' => $this->practicePeriods,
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
