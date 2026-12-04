<?php

namespace App\DTOs\Academic;

use JsonSerializable;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'CreatedClassResponseDto',
    title: 'Created Class Response',
    description: 'Created academic class payload using public UUID identifiers exclusively',
)]
final class CreatedClassResponseDto implements JsonSerializable
{
    /**
     * @param  list<ClassScheduleItemDto>  $schedules
     */
    public function __construct(
        #[OA\Property(description: 'Public UUID of the created class (classes.classes_id)')]
        public readonly string $id,

        #[OA\Property]
        public readonly string $code,

        #[OA\Property(nullable: true)]
        public readonly ?string $name,

        #[OA\Property]
        public readonly string $status,

        #[OA\Property]
        public readonly int $maxStudents,

        #[OA\Property(nullable: true)]
        public readonly ?string $notes,

        #[OA\Property(ref: SemesterSummaryDto::class)]
        public readonly SemesterSummaryDto $semester,

        #[OA\Property(ref: CourseSummaryDto::class)]
        public readonly CourseSummaryDto $course,

        #[OA\Property(ref: AssignedTeacherSummaryDto::class)]
        public readonly AssignedTeacherSummaryDto $teacher,

        #[OA\Property(type: 'array', items: new OA\Items(ref: ClassScheduleItemDto::class))]
        public readonly array $schedules,

        #[OA\Property]
        public readonly int $availableSlots,

        #[OA\Property]
        public readonly string $createdAt,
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
            'status' => $this->status,
            'maxStudents' => $this->maxStudents,
            'notes' => $this->notes,
            'semester' => $this->semester->toArray(),
            'course' => $this->course->toArray(),
            'teacher' => $this->teacher->toArray(),
            'schedules' => array_map(
                static fn (ClassScheduleItemDto $item): array => $item->toArray(),
                $this->schedules,
            ),
            'availableSlots' => $this->availableSlots,
            'createdAt' => $this->createdAt,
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
