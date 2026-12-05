<?php

namespace App\DTOs\Academic;

use JsonSerializable;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'AttendanceCheckInResponseDto',
    title: 'Attendance Check-In Response',
    description: 'Idempotent student attendance check-in result using public UUID identifiers',
)]
final class AttendanceCheckInResponseDto implements JsonSerializable
{
    public function __construct(
        #[OA\Property(description: 'Public UUID of the attendance record (attendance_records.attendance_records_id)')]
        public readonly string $attendanceRecordId,

        #[OA\Property(description: 'Public UUID of the schedule (schedules.schedules_id)')]
        public readonly string $scheduleId,

        #[OA\Property(description: 'Public UUID of the class (classes.classes_id)')]
        public readonly string $classId,

        #[OA\Property]
        public readonly string $classCode,

        #[OA\Property(description: 'Public UUID of the student (students.students_id)')]
        public readonly string $studentId,

        #[OA\Property]
        public readonly string $studentCode,

        #[OA\Property]
        public readonly string $attendanceDate,

        #[OA\Property(description: 'Attendance status: PRESENT or LATE')]
        public readonly string $status,

        #[OA\Property]
        public readonly bool $alreadyCheckedIn,

        #[OA\Property(nullable: true)]
        public readonly ?float $distanceMeters,

        #[OA\Property]
        public readonly string $checkedInAt,

        #[OA\Property]
        public readonly string $message,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'attendanceRecordId' => $this->attendanceRecordId,
            'scheduleId' => $this->scheduleId,
            'classId' => $this->classId,
            'classCode' => $this->classCode,
            'studentId' => $this->studentId,
            'studentCode' => $this->studentCode,
            'attendanceDate' => $this->attendanceDate,
            'status' => $this->status,
            'alreadyCheckedIn' => $this->alreadyCheckedIn,
            'distanceMeters' => $this->distanceMeters,
            'checkedInAt' => $this->checkedInAt,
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
