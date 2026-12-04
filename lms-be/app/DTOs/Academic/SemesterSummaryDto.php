<?php

namespace App\DTOs\Academic;

use JsonSerializable;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'SemesterSummaryDto',
    title: 'Semester Summary',
    description: 'Public UUID summary of the class semester',
)]
final class SemesterSummaryDto implements JsonSerializable
{
    public function __construct(
        #[OA\Property(description: 'Public UUID of the semester')]
        public readonly string $id,

        #[OA\Property]
        public readonly string $code,

        #[OA\Property]
        public readonly string $name,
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
