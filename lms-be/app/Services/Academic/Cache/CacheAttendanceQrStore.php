<?php

namespace App\Services\Academic\Cache;

use App\Services\Contracts\AttendanceQrStoreInterface;
use Illuminate\Support\Facades\Cache;

class CacheAttendanceQrStore implements AttendanceQrStoreInterface
{
    public function putSession(string $scheduleUuid, string $attendanceDate, array $sessionData, int $ttlSeconds): void
    {
        $ttl = max(1, $ttlSeconds);
        Cache::put($this->sessionKey($scheduleUuid, $attendanceDate), $sessionData, $ttl);
        Cache::put($this->devicesKey($scheduleUuid, $attendanceDate), [], $ttl);
    }

    public function getSession(string $scheduleUuid, string $attendanceDate): ?array
    {
        $data = Cache::get($this->sessionKey($scheduleUuid, $attendanceDate));

        return is_array($data) ? $data : null;
    }

    public function claimDeviceForStudent(
        string $scheduleUuid,
        string $attendanceDate,
        string $deviceHash,
        string $studentUuid,
        int $ttlSeconds,
    ): bool {
        $key = $this->devicesKey($scheduleUuid, $attendanceDate);
        $devices = Cache::get($key);
        if (! is_array($devices)) {
            $devices = [];
        }

        $normalizedStudent = strtolower(trim($studentUuid));
        $existing = $devices[$deviceHash] ?? null;

        if ($existing !== null && $existing !== $normalizedStudent) {
            return false;
        }

        $devices[$deviceHash] = $normalizedStudent;
        Cache::put($key, $devices, max(1, $ttlSeconds));

        return true;
    }

    private function sessionKey(string $scheduleUuid, string $attendanceDate): string
    {
        return sprintf('qr:session:%s:%s', strtolower(trim($scheduleUuid)), trim($attendanceDate));
    }

    private function devicesKey(string $scheduleUuid, string $attendanceDate): string
    {
        return sprintf('qr:devices:%s:%s', strtolower(trim($scheduleUuid)), trim($attendanceDate));
    }
}
