<?php

namespace App\DTOs\Academic;

use JsonSerializable;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'TeacherBriefDto',
    title: 'Teacher Brief Summary',
    description: 'Brief public UUID summary of a lecturer',
)]
final class TeacherBriefDto implements JsonSerializable
{
    public function __construct(
        #[OA\Property(description: 'Public UUID of the teacher (teachers.teachers_id)')]
        public readonly string $id,

        #[OA\Property]
        public readonly string $teacherCode,

        #[OA\Property]
        public readonly string $fullName,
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
