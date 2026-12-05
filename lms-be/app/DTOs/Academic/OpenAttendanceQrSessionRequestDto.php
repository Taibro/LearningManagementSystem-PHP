<?php

namespace App\DTOs\Academic;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'OpenAttendanceQrSessionRequestDto',
    title: 'Open Attendance QR Session Request',
    description: 'Parameters to open a rotating dynamic QR attendance session for a scheduled class session',
)]
final class OpenAttendanceQrSessionRequestDto
{
    public function __construct(
        #[OA\Property(description: 'Optional session attendance date in Y-m-d format (defaults to today in Asia/Ho_Chi_Minh)', nullable: true)]
        public readonly ?string $attendanceDate = null,

        #[OA\Property(description: 'Minutes after opening before check-ins are marked LATE (defaults to 15)', minimum: 1, maximum: 180)]
        public readonly int $lateAfterMinutes = 15,

        #[OA\Property(description: 'Session validity duration in minutes (defaults to 120)', minimum: 5, maximum: 360)]
        public readonly int $sessionDurationMinutes = 120,

        #[OA\Property(description: 'Optional lecturer GPS latitude for geofencing', nullable: true)]
        public readonly ?float $latitude = null,

        #[OA\Property(description: 'Optional lecturer GPS longitude for geofencing', nullable: true)]
        public readonly ?float $longitude = null,

        #[OA\Property(description: 'Maximum allowed distance in meters when geofence is enabled (defaults to 100)', minimum: 10, maximum: 2000)]
        public readonly int $maxDistanceMeters = 100,

        #[OA\Property(description: 'Whether to enforce GPS Haversine geofencing on check-in (defaults to true when coordinates are supplied)')]
        public readonly bool $enforceGeofence = false,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $validated = $request->validate([
            'attendanceDate' => ['nullable', 'date_format:Y-m-d'],
            'lateAfterMinutes' => ['nullable', 'integer', 'min:1', 'max:180'],
            'sessionDurationMinutes' => ['nullable', 'integer', 'min:5', 'max:360'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'maxDistanceMeters' => ['nullable', 'integer', 'min:10', 'max:2000'],
            'enforceGeofence' => ['nullable', 'boolean'],
        ]);

        $lat = array_key_exists('latitude', $validated) && $validated['latitude'] !== null
            ? (float) $validated['latitude']
            : null;
        $lng = array_key_exists('longitude', $validated) && $validated['longitude'] !== null
            ? (float) $validated['longitude']
            : null;

        if (($lat === null) !== ($lng === null)) {
            throw ValidationException::withMessages([
                'latitude' => ['Cần cung cấp đầy đủ cả tọa độ latitude và longitude khi thiết lập vị trí lớp học.'],
            ]);
        }

        $hasCoords = $lat !== null && $lng !== null;
        $enforceGeofence = array_key_exists('enforceGeofence', $validated) && $validated['enforceGeofence'] !== null
            ? (bool) $validated['enforceGeofence']
            : $hasCoords;

        if ($enforceGeofence && ! $hasCoords) {
            throw ValidationException::withMessages([
                'latitude' => ['Bắt buộc cung cấp latitude và longitude của giảng viên khi bật kiểm tra khoảng cách (enforceGeofence).'],
            ]);
        }

        $rawDate = isset($validated['attendanceDate']) ? trim((string) $validated['attendanceDate']) : '';

        return new self(
            attendanceDate: $rawDate !== '' ? $rawDate : null,
            lateAfterMinutes: isset($validated['lateAfterMinutes'])
                ? (int) $validated['lateAfterMinutes']
                : (int) config('academic.qr_default_late_after_minutes', 15),
            sessionDurationMinutes: isset($validated['sessionDurationMinutes'])
                ? (int) $validated['sessionDurationMinutes']
                : (int) config('academic.qr_default_session_duration_minutes', 120),
            latitude: $lat,
            longitude: $lng,
            maxDistanceMeters: isset($validated['maxDistanceMeters'])
                ? (int) $validated['maxDistanceMeters']
                : (int) config('academic.qr_default_max_distance_meters', 100),
            enforceGeofence: $enforceGeofence,
        );
    }
}
