<?php

namespace App\DTOs\Academic;

use JsonSerializable;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'CourseRegistrationResultDto',
    title: 'Course Registration Result',
    description: 'Confirmed enrollment and updated tuition invoice payload with UUID identifiers',
)]
final class CourseRegistrationResultDto implements JsonSerializable
{
    public function __construct(
        #[OA\Property(description: 'Public UUID of the enrollment (enrollments.enrollments_id)')]
        public readonly string $enrollmentId,

        #[OA\Property(description: 'Public UUID of the enrolled class (classes.classes_id)')]
        public readonly string $classId,

        #[OA\Property]
        public readonly string $classCode,

        #[OA\Property(nullable: true)]
        public readonly ?string $className,

        #[OA\Property(ref: CourseSummaryDto::class)]
        public readonly CourseSummaryDto $course,

        #[OA\Property(ref: SemesterSummaryDto::class)]
        public readonly SemesterSummaryDto $semester,

        #[OA\Property]
        public readonly string $status,

        #[OA\Property]
        public readonly string $enrollmentType,

        #[OA\Property]
        public readonly string $enrolledAt,

        #[OA\Property]
        public readonly int $remainingSlots,

        #[OA\Property(ref: TuitionInvoiceSummaryDto::class)]
        public readonly TuitionInvoiceSummaryDto $tuitionInvoice,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'enrollmentId' => $this->enrollmentId,
            'classId' => $this->classId,
            'classCode' => $this->classCode,
            'className' => $this->className,
            'course' => $this->course->toArray(),
            'semester' => $this->semester->toArray(),
            'status' => $this->status,
            'enrollmentType' => $this->enrollmentType,
            'enrolledAt' => $this->enrolledAt,
            'remainingSlots' => $this->remainingSlots,
            'tuitionInvoice' => $this->tuitionInvoice->toArray(),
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
