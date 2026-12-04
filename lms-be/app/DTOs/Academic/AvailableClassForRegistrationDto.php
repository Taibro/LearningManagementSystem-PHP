<?php

namespace App\DTOs\Academic;

use JsonSerializable;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'AvailableClassForRegistrationDto',
    title: 'Available Class For Registration',
    description: 'Open course class details with live remaining slots and student eligibility status',
)]
final class AvailableClassForRegistrationDto implements JsonSerializable
{
    /**
     * @param  list<ClassScheduleItemDto>  $schedules
     */
    public function __construct(
        #[OA\Property(description: 'Public UUID of the class (classes.classes_id)')]
        public readonly string $id,

        #[OA\Property]
        public readonly string $code,

        #[OA\Property(nullable: true)]
        public readonly ?string $name,

        #[OA\Property]
        public readonly string $status,

        #[OA\Property]
        public readonly int $maxStudents,

        #[OA\Property]
        public readonly int $enrolledCount,

        #[OA\Property]
        public readonly int $availableSlots,

        #[OA\Property]
        public readonly bool $isEnrolled,

        #[OA\Property]
        public readonly bool $canEnroll,

        #[OA\Property(nullable: true)]
        public readonly ?string $ineligibleReason,

        #[OA\Property(ref: CourseSummaryDto::class)]
        public readonly CourseSummaryDto $course,

        #[OA\Property(ref: TeacherBriefDto::class)]
        public readonly TeacherBriefDto $teacher,

        #[OA\Property(type: 'array', items: new OA\Items(ref: ClassScheduleItemDto::class))]
        public readonly array $schedules,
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
            'enrolledCount' => $this->enrolledCount,
            'availableSlots' => $this->availableSlots,
            'isEnrolled' => $this->isEnrolled,
            'canEnroll' => $this->canEnroll,
            'ineligibleReason' => $this->ineligibleReason,
            'course' => $this->course->toArray(),
            'teacher' => $this->teacher->toArray(),
            'schedules' => array_map(
                static fn (ClassScheduleItemDto $item): array => $item->toArray(),
                $this->schedules,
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
