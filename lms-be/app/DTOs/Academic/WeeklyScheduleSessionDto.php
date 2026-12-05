<?php

namespace App\DTOs\Academic;

use JsonSerializable;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'WeeklyScheduleSessionDto',
    title: 'Weekly Schedule Session',
    description: 'Single projected schedule session in a week with exception overlay metadata and UUID identifiers',
)]
final class WeeklyScheduleSessionDto implements JsonSerializable
{
    public function __construct(
        #[OA\Property(description: 'Public UUID of the schedule (schedules.schedules_id)')]
        public readonly string $scheduleId,

        #[OA\Property(description: 'Public UUID of the class (classes.classes_id)')]
        public readonly string $classId,

        #[OA\Property]
        public readonly string $classCode,

        #[OA\Property(nullable: true)]
        public readonly ?string $className,

        #[OA\Property(ref: CourseSummaryDto::class)]
        public readonly CourseSummaryDto $course,

        #[OA\Property(ref: TeacherBriefDto::class)]
        public readonly TeacherBriefDto $teacher,

        #[OA\Property(description: 'Public UUID of the effective room (rooms.rooms_id)')]
        public readonly string $roomId,

        #[OA\Property]
        public readonly string $roomCode,

        #[OA\Property]
        public readonly string $roomName,

        #[OA\Property]
        public readonly string $roomType,

        #[OA\Property(description: 'Public UUID of the campus branch (school_branches.school_branches_id)', nullable: true)]
        public readonly ?string $branchId,

        #[OA\Property(description: 'Concrete session date (Y-m-d)')]
        public readonly string $date,

        #[OA\Property(description: 'Day of week (2=Monday .. 8=Sunday)')]
        public readonly int $dayOfWeek,

        #[OA\Property]
        public readonly int $startPeriod,

        #[OA\Property]
        public readonly int $endPeriod,

        #[OA\Property]
        public readonly string $startTime,

        #[OA\Property]
        public readonly string $endTime,

        #[OA\Property(description: 'Session type: THEORY, PRACTICE, EXAM, or OTHER')]
        public readonly string $sessionType,

        #[OA\Property(description: 'Projection status: NORMAL, MODIFIED, CANCELLED, RESCHEDULED_FROM, RESCHEDULED_TO, or SUBSTITUTE')]
        public readonly string $status,

        #[OA\Property]
        public readonly bool $isSubstitute,

        #[OA\Property(description: 'Public UUID of applied schedule exception (schedule_exceptions.schedule_exceptions_id)', nullable: true)]
        public readonly ?string $exceptionId = null,

        #[OA\Property(description: 'Applied exception type: CANCELLED, RESCHEDULED, ROOM_CHANGED, or TEACHER_CHANGED', nullable: true)]
        public readonly ?string $exceptionType = null,

        #[OA\Property(nullable: true)]
        public readonly ?string $exceptionReason = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'scheduleId' => $this->scheduleId,
            'classId' => $this->classId,
            'classCode' => $this->classCode,
            'className' => $this->className,
            'course' => $this->course->toArray(),
            'teacher' => $this->teacher->toArray(),
            'roomId' => $this->roomId,
            'roomCode' => $this->roomCode,
            'roomName' => $this->roomName,
            'roomType' => $this->roomType,
            'branchId' => $this->branchId,
            'date' => $this->date,
            'dayOfWeek' => $this->dayOfWeek,
            'startPeriod' => $this->startPeriod,
            'endPeriod' => $this->endPeriod,
            'startTime' => $this->startTime,
            'endTime' => $this->endTime,
            'sessionType' => $this->sessionType,
            'status' => $this->status,
            'isSubstitute' => $this->isSubstitute,
            'exceptionId' => $this->exceptionId,
            'exceptionType' => $this->exceptionType,
            'exceptionReason' => $this->exceptionReason,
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
