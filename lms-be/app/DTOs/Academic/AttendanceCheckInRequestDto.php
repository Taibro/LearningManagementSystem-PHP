<?php

namespace App\DTOs\Academic;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'AttendanceCheckInRequestDto',
    title: 'Attendance Check-In Request',
    description: 'Student QR attendance check-in payload containing the scanned dynamic token, device fingerprint, and optional GPS coordinates',
    required: ['qrToken', 'deviceFingerprint'],
)]
final class AttendanceCheckInRequestDto
{
    public function __construct(
        #[OA\Property(description: 'Dynamic HMAC-signed QR token scanned from the classroom projector')]
        public readonly string $qrToken,

        #[OA\Property(description: 'Unique device identifier used to prevent buddy-punching from a shared device')]
        public readonly string $deviceFingerprint,

        #[OA\Property(description: 'Student GPS latitude (required when session enforces geofencing)', nullable: true)]
        public readonly ?float $latitude = null,

        #[OA\Property(description: 'Student GPS longitude (required when session enforces geofencing)', nullable: true)]
        public readonly ?float $longitude = null,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $validated = $request->validate([
            'qrToken' => ['required', 'string', 'max:512'],
            'deviceFingerprint' => ['required', 'string', 'min:6', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $lat = array_key_exists('latitude', $validated) && $validated['latitude'] !== null
            ? (float) $validated['latitude']
            : null;
        $lng = array_key_exists('longitude', $validated) && $validated['longitude'] !== null
            ? (float) $validated['longitude']
            : null;

        if (($lat === null) !== ($lng === null)) {
            throw ValidationException::withMessages([
                'latitude' => ['Cần gửi đầy đủ cả latitude và longitude để xác thực vị trí điểm danh.'],
            ]);
        }

        return new self(
            qrToken: trim((string) $validated['qrToken']),
            deviceFingerprint: trim((string) $validated['deviceFingerprint']),
            latitude: $lat,
            longitude: $lng,
        );
    }
}
