<?php

namespace App\DTOs\Academic;

use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'GetAttendanceQrTokenRequestDto',
    title: 'Get Attendance QR Token Request',
    description: 'Query parameters to poll the latest rotating HMAC QR token for an active attendance session',
)]
final class GetAttendanceQrTokenRequestDto
{
    public function __construct(
        #[OA\Property(description: 'Optional attendance date in Y-m-d format (defaults to today in Asia/Ho_Chi_Minh)', nullable: true)]
        public readonly ?string $attendanceDate = null,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $rawDate = isset($validated['date']) ? trim((string) $validated['date']) : '';

        return new self(
            attendanceDate: $rawDate !== '' ? $rawDate : null,
        );
    }
}
