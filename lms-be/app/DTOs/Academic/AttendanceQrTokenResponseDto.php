<?php

namespace App\DTOs\Academic;

use JsonSerializable;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'AttendanceQrTokenResponseDto',
    title: 'Attendance QR Token Response',
    description: 'Current 15-second rotating HMAC-SHA256 QR token payload for an active attendance session',
)]
final class AttendanceQrTokenResponseDto implements JsonSerializable
{
    public function __construct(
        #[OA\Property(description: 'Public UUID of the schedule (schedules.schedules_id)')]
        public readonly string $scheduleId,

        #[OA\Property(description: 'Public UUID of the class (classes.classes_id)')]
        public readonly string $classId,

        #[OA\Property]
        public readonly string $classCode,

        #[OA\Property]
        public readonly string $attendanceDate,

        #[OA\Property(description: 'Base64URL encoded rotating HMAC-SHA256 QR payload')]
        public readonly string $qrToken,

        #[OA\Property]
        public readonly int $rotationSeconds,

        #[OA\Property]
        public readonly int $expiresInSeconds,

        #[OA\Property]
        public readonly string $validUntil,

        #[OA\Property]
        public readonly string $sessionOpenedAt,

        #[OA\Property]
        public readonly string $sessionExpiresAt,

        #[OA\Property]
        public readonly int $lateAfterMinutes,

        #[OA\Property]
        public readonly bool $enforceGeofence,

        #[OA\Property(nullable: true)]
        public readonly ?int $maxDistanceMeters,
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
            'attendanceDate' => $this->attendanceDate,
            'qrToken' => $this->qrToken,
            'rotationSeconds' => $this->rotationSeconds,
            'expiresInSeconds' => $this->expiresInSeconds,
            'validUntil' => $this->validUntil,
            'sessionOpenedAt' => $this->sessionOpenedAt,
            'sessionExpiresAt' => $this->sessionExpiresAt,
            'lateAfterMinutes' => $this->lateAfterMinutes,
            'enforceGeofence' => $this->enforceGeofence,
            'maxDistanceMeters' => $this->maxDistanceMeters,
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
