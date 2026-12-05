<?php

namespace App\DTOs\Academic;

use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'RegisterCourseClassRequestDto',
    title: 'Register Course Class Request',
    description: 'Payload to enroll the authenticated student into an open course class using UUID',
    required: ['classId'],
)]
final class RegisterCourseClassRequestDto
{
    public function __construct(
        #[OA\Property(description: 'Public UUID of the target course class (classes.classes_id)')]
        public readonly string $classId,

        #[OA\Property(description: 'Enrollment type: NORMAL, RETAKE, or IMPROVE')]
        public readonly string $enrollmentType = 'NORMAL',
    ) {}

    public static function fromRequest(Request $request): self
    {
        $validated = $request->validate([
            'classId' => ['required', 'uuid'],
            'enrollmentType' => ['nullable', 'string', 'in:NORMAL,RETAKE,IMPROVE'],
        ]);

        $rawType = isset($validated['enrollmentType']) ? strtoupper(trim((string) $validated['enrollmentType'])) : '';

        return new self(
            classId: strtolower(trim((string) $validated['classId'])),
            enrollmentType: $rawType !== '' ? $rawType : 'NORMAL',
        );
    }
}
