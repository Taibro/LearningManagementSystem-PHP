<?php

namespace App\DTOs\Academic;

use JsonSerializable;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'AssignedTeacherSummaryDto',
    title: 'Assigned Teacher Summary',
    description: 'Public UUID summary of the primary teacher assigned to the class',
)]
final class AssignedTeacherSummaryDto implements JsonSerializable
{
    public function __construct(
        #[OA\Property(description: 'Public UUID of the teacher')]
        public readonly string $id,

        #[OA\Property]
        public readonly string $teacherCode,

        #[OA\Property]
        public readonly string $fullName,

        #[OA\Property(description: 'Assignment mode: MANUAL or AUTO')]
        public readonly string $assignmentMode,

        #[OA\Property]
        public readonly int $assignedPeriods,

        #[OA\Property(nullable: true)]
        public readonly ?float $score,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'teacherCode' => $this->teacherCode,
            'fullName' => $this->fullName,
            'assignmentMode' => $this->assignmentMode,
            'assignedPeriods' => $this->assignedPeriods,
            'score' => $this->score,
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
