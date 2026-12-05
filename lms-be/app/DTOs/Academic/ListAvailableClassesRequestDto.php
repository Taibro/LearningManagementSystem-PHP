<?php

namespace App\DTOs\Academic;

use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ListAvailableClassesRequestDto',
    title: 'List Available Classes Request',
    description: 'Query parameters to list open classes for course registration by semester UUID and enrollment type',
    required: ['semesterId'],
)]
final class ListAvailableClassesRequestDto
{
    public function __construct(
        #[OA\Property(description: 'Public UUID of the semester (semesters.semesters_id)')]
        public readonly string $semesterId,

        #[OA\Property(description: 'Enrollment type: NORMAL, RETAKE, or IMPROVE')]
        public readonly string $type = 'NORMAL',
    ) {}

    public static function fromRequest(Request $request): self
    {
        $validated = $request->validate([
            'semesterId' => ['required', 'uuid'],
            'type' => ['nullable', 'string', 'in:NORMAL,RETAKE,IMPROVE'],
        ]);

        $rawType = isset($validated['type']) ? strtoupper(trim((string) $validated['type'])) : '';

        return new self(
            semesterId: strtolower(trim((string) $validated['semesterId'])),
            type: $rawType !== '' ? $rawType : 'NORMAL',
        );
    }
}
