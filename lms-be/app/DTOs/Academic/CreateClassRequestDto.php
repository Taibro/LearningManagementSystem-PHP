<?php

namespace App\DTOs\Academic;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'CreateClassRequestDto',
    title: 'Create Class Request',
    description: 'Payload to create an academic course class with UUID identifiers, optional teacher override, and automatic scheduling parameters',
    required: ['semesterId', 'courseId', 'code', 'maxStudents'],
)]
final class CreateClassRequestDto
{
    public function __construct(
        #[OA\Property(description: 'Public UUID of the semester (semesters.semesters_id)')]
        public readonly string $semesterId,

        #[OA\Property(description: 'Public UUID of the course (courses.courses_id)')]
        public readonly string $courseId,

        #[OA\Property(description: 'Unique class code within the school')]
        public readonly string $code,

        #[OA\Property(description: 'Optional display name of the class', nullable: true)]
        public readonly ?string $name,

        #[OA\Property(description: 'Maximum student capacity (1-500)', minimum: 1, maximum: 500)]
        public readonly int $maxStudents,

        #[OA\Property(description: 'Optional public UUID of the assigned lecturer (teachers.teachers_id). Leave null for automatic assignment.', nullable: true)]
        public readonly ?string $teacherId = null,

        #[OA\Property(description: 'Whether to automatically generate non-conflicting schedules (defaults to true)')]
        public readonly bool $autoSchedule = true,

        #[OA\Property(description: 'Optional public UUID of the preferred campus branch (school_branches.school_branches_id)', nullable: true)]
        public readonly ?string $preferredBranchId = null,

        #[OA\Property(description: 'Number of weekly sessions per track (1-6, defaults to 1)', minimum: 1, maximum: 6)]
        public readonly int $sessionsPerWeek = 1,

        #[OA\Property(description: 'Number of periods per session (1-5, defaults to 3)', minimum: 1, maximum: 5)]
        public readonly int $periodsPerSession = 3,

        #[OA\Property(description: 'Start date of the schedule in Y-m-d format (required when autoSchedule is true)', nullable: true)]
        public readonly ?string $effectiveFrom = null,

        #[OA\Property(description: 'Optional class notes', nullable: true)]
        public readonly ?string $notes = null,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $validated = $request->validate([
            'semesterId' => ['required', 'uuid'],
            'courseId' => ['required', 'uuid'],
            'code' => ['required', 'string', 'max:50'],
            'name' => ['nullable', 'string', 'max:200'],
            'maxStudents' => ['required', 'integer', 'min:1', 'max:500'],
            'teacherId' => ['nullable', 'uuid'],
            'autoSchedule' => ['sometimes', 'boolean'],
            'preferredBranchId' => ['nullable', 'uuid'],
            'sessionsPerWeek' => ['nullable', 'integer', 'min:1', 'max:6'],
            'periodsPerSession' => ['nullable', 'integer', 'min:1', 'max:5'],
            'effectiveFrom' => ['nullable', 'date_format:Y-m-d'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $autoSchedule = array_key_exists('autoSchedule', $validated)
            ? (bool) $validated['autoSchedule']
            : true;

        $effectiveFrom = isset($validated['effectiveFrom'])
            ? trim((string) $validated['effectiveFrom'])
            : '';

        if ($autoSchedule && $effectiveFrom === '') {
            throw ValidationException::withMessages([
                'effectiveFrom' => ['Ngày bắt đầu học (effectiveFrom) là bắt buộc khi bật tự động xếp lịch.'],
            ]);
        }

        $rawName = isset($validated['name']) ? trim((string) $validated['name']) : '';
        $rawTeacherId = isset($validated['teacherId']) ? trim((string) $validated['teacherId']) : '';
        $rawBranchId = isset($validated['preferredBranchId']) ? trim((string) $validated['preferredBranchId']) : '';
        $rawNotes = isset($validated['notes']) ? trim((string) $validated['notes']) : '';

        return new self(
            semesterId: strtolower(trim((string) $validated['semesterId'])),
            courseId: strtolower(trim((string) $validated['courseId'])),
            code: strtoupper(trim((string) $validated['code'])),
            name: $rawName !== '' ? $rawName : null,
            maxStudents: (int) $validated['maxStudents'],
            teacherId: $rawTeacherId !== '' ? strtolower($rawTeacherId) : null,
            autoSchedule: $autoSchedule,
            preferredBranchId: $rawBranchId !== '' ? strtolower($rawBranchId) : null,
            sessionsPerWeek: isset($validated['sessionsPerWeek']) ? (int) $validated['sessionsPerWeek'] : 1,
            periodsPerSession: isset($validated['periodsPerSession']) ? (int) $validated['periodsPerSession'] : 3,
            effectiveFrom: $effectiveFrom !== '' ? $effectiveFrom : null,
            notes: $rawNotes !== '' ? $rawNotes : null,
        );
    }
}
