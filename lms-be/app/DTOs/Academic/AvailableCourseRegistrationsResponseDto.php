<?php

namespace App\DTOs\Academic;

use JsonSerializable;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'AvailableCourseRegistrationsResponseDto',
    title: 'Available Course Registrations Response',
    description: 'List of open classes and current credit summary for course registration',
)]
final class AvailableCourseRegistrationsResponseDto implements JsonSerializable
{
    /**
     * @param  list<AvailableClassForRegistrationDto>  $classes
     */
    public function __construct(
        #[OA\Property(ref: SemesterSummaryDto::class)]
        public readonly SemesterSummaryDto $semester,

        #[OA\Property]
        public readonly string $enrollmentType,

        #[OA\Property]
        public readonly int $currentCredits,

        #[OA\Property]
        public readonly int $maxCredits,

        #[OA\Property(type: 'array', items: new OA\Items(ref: AvailableClassForRegistrationDto::class))]
        public readonly array $classes,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'semester' => $this->semester->toArray(),
            'enrollmentType' => $this->enrollmentType,
            'currentCredits' => $this->currentCredits,
            'maxCredits' => $this->maxCredits,
            'classes' => array_map(
                static fn (AvailableClassForRegistrationDto $item): array => $item->toArray(),
                $this->classes,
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
