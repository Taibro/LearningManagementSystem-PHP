<?php

namespace App\DTOs\Academic;

use JsonSerializable;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'CancelCourseRegistrationResponseDto',
    title: 'Cancel Course Registration Response',
    description: 'Dropped enrollment confirmation and updated tuition invoice payload',
)]
final class CancelCourseRegistrationResponseDto implements JsonSerializable
{
    public function __construct(
        #[OA\Property(description: 'Public UUID of the dropped enrollment (enrollments.enrollments_id)')]
        public readonly string $enrollmentId,

        #[OA\Property(description: 'Public UUID of the class (classes.classes_id)')]
        public readonly string $classId,

        #[OA\Property]
        public readonly string $classCode,

        #[OA\Property]
        public readonly string $status,

        #[OA\Property]
        public readonly int $remainingSlots,

        #[OA\Property(ref: TuitionInvoiceSummaryDto::class, nullable: true)]
        public readonly ?TuitionInvoiceSummaryDto $tuitionInvoice,

        #[OA\Property]
        public readonly string $message,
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
            'status' => $this->status,
            'remainingSlots' => $this->remainingSlots,
            'tuitionInvoice' => $this->tuitionInvoice?->toArray(),
            'message' => $this->message,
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
