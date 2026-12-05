<?php

namespace App\Services\Academic\Actions;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

class DynamicQrTokenAction
{
    private const EARTH_RADIUS_METERS = 6371000.0;

    /**
     * Generate an HMAC-SHA256 rotating QR token for the given time step.
     *
     * @return array{token: string, timeStep: int, expiresInSeconds: int, validUntilTimestamp: int}
     */
    public function generateToken(
        string $scheduleUuid,
        string $attendanceDate,
        string $secretNonce,
        int $timestamp,
        int $rotationSeconds = 15,
    ): array {
        $normalizedSchedule = strtolower(trim($scheduleUuid));
        $rotation = max(1, $rotationSeconds);
        $timeStep = intdiv($timestamp, $rotation);
        $validUntilTimestamp = ($timeStep + 1) * $rotation;
        $expiresInSeconds = max(1, $validUntilTimestamp - $timestamp);

        $signature = $this->computeSignature($normalizedSchedule, $attendanceDate, $timeStep, $secretNonce);
        $rawPayload = sprintf('%s:%s:%d:%s', $normalizedSchedule, $attendanceDate, $timeStep, $signature);

        return [
            'token' => $this->base64UrlEncode($rawPayload),
            'timeStep' => $timeStep,
            'expiresInSeconds' => $expiresInSeconds,
            'validUntilTimestamp' => $validUntilTimestamp,
        ];
    }

    /**
     * Parse a scanned base64url dynamic QR token into structured fields.
     *
     * @return array{scheduleUuid: string, attendanceDate: string, timeStep: int, signature: string}|null
     */
    public function parseToken(string $qrToken): ?array
    {
        $decoded = $this->base64UrlDecode(trim($qrToken));
        if ($decoded === null) {
            return null;
        }

        $parts = explode(':', $decoded);
        if (count($parts) !== 4) {
            return null;
        }

        [$scheduleUuid, $attendanceDate, $stepRaw, $signature] = $parts;
        $scheduleUuid = strtolower(trim($scheduleUuid));

        if (! Str::isUuid($scheduleUuid)) {
            return null;
        }

        $parsedDate = CarbonImmutable::createFromFormat('!Y-m-d', $attendanceDate);
        if ($parsedDate === null || $parsedDate->format('Y-m-d') !== $attendanceDate) {
            return null;
        }

        if ($stepRaw === '' || ! ctype_digit($stepRaw)) {
            return null;
        }

        if (preg_match('/^[0-9a-f]{64}$/', $signature) !== 1) {
            return null;
        }

        return [
            'scheduleUuid' => $scheduleUuid,
            'attendanceDate' => $attendanceDate,
            'timeStep' => (int) $stepRaw,
            'signature' => $signature,
        ];
    }

    /**
     * Verify HMAC-SHA256 signature within the current T and grace T-1 windows (15-30s tolerance).
     */
    public function verifySignature(
        string $scheduleUuid,
        string $attendanceDate,
        int $tokenStep,
        string $providedSignature,
        string $secretNonce,
        int $nowTimestamp,
        int $rotationSeconds = 15,
    ): bool {
        $rotation = max(1, $rotationSeconds);
        $currentStep = intdiv($nowTimestamp, $rotation);

        if (! in_array($tokenStep, [$currentStep, $currentStep - 1], true)) {
            return false;
        }

        $expected = $this->computeSignature(
            strtolower(trim($scheduleUuid)),
            $attendanceDate,
            $tokenStep,
            $secretNonce,
        );

        return hash_equals($expected, $providedSignature);
    }

    /**
     * Compute Haversine surface distance in meters between two WGS84 GPS coordinates.
     */
    public function calculateDistanceMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $phi1 = deg2rad($lat1);
        $phi2 = deg2rad($lat2);
        $deltaPhi = deg2rad($lat2 - $lat1);
        $deltaLambda = deg2rad($lng2 - $lng1);

        $a = (sin($deltaPhi / 2.0) ** 2)
            + (cos($phi1) * cos($phi2) * (sin($deltaLambda / 2.0) ** 2));

        $c = 2.0 * asin(min(1.0, sqrt($a)));

        return self::EARTH_RADIUS_METERS * $c;
    }

    private function computeSignature(
        string $scheduleUuid,
        string $attendanceDate,
        int $timeStep,
        string $secretNonce,
    ): string {
        $appKey = (string) config('app.key', '');
        $hmacKey = ($appKey !== '' ? $appKey : 'lms-dynamic-qr-key') . '|' . $secretNonce;
        $message = sprintf('%s|%s|%d', $scheduleUuid, $attendanceDate, $timeStep);

        return hash_hmac('sha256', $message, $hmacKey);
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $value): ?string
    {
        if ($value === '') {
            return null;
        }

        $padded = strtr($value, '-_', '+/');
        $remainder = strlen($padded) % 4;
        if ($remainder > 0) {
            $padded .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode($padded, true);

        return is_string($decoded) ? $decoded : null;
    }
}
