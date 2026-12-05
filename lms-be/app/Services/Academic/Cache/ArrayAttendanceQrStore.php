<?php

namespace App\Services\Academic\Cache;

use App\Services\Contracts\AttendanceQrStoreInterface;

class ArrayAttendanceQrStore implements AttendanceQrStoreInterface
{
    /**
     * @var array<string, array{data: array<string, mixed>, expiresAt: int}>
     */
    private array $sessions = [];

    /**
     * @var array<string, array{devices: array<string, string>, expiresAt: int}>
     */
    private array $devices = [];

    public function putSession(string $scheduleUuid, string $attendanceDate, array $sessionData, int $ttlSeconds): void
    {
        $key = $this->sessionKey($scheduleUuid, $attendanceDate);
        $this->sessions[$key] = [
            'data' => $sessionData,
            'expiresAt' => time() + max(1, $ttlSeconds),
        ];

        $deviceKey = $this->devicesKey($scheduleUuid, $attendanceDate);
        $this->devices[$deviceKey] = [
            'devices' => [],
            'expiresAt' => time() + max(1, $ttlSeconds),
        ];
    }

    public function getSession(string $scheduleUuid, string $attendanceDate): ?array
    {
        $key = $this->sessionKey($scheduleUuid, $attendanceDate);
        if (! isset($this->sessions[$key])) {
            return null;
        }

        if ($this->sessions[$key]['expiresAt'] <= time()) {
            unset($this->sessions[$key]);

            return null;
        }

        return $this->sessions[$key]['data'];
    }

    public function claimDeviceForStudent(
        string $scheduleUuid,
        string $attendanceDate,
        string $deviceHash,
        string $studentUuid,
        int $ttlSeconds,
    ): bool {
        $key = $this->devicesKey($scheduleUuid, $attendanceDate);
        $now = time();

        if (! isset($this->devices[$key]) || $this->devices[$key]['expiresAt'] <= $now) {
            $this->devices[$key] = [
                'devices' => [],
                'expiresAt' => $now + max(1, $ttlSeconds),
            ];
        }

        $normalizedStudent = strtolower(trim($studentUuid));
        $existing = $this->devices[$key]['devices'][$deviceHash] ?? null;

        if ($existing !== null && $existing !== $normalizedStudent) {
            return false;
        }

        $this->devices[$key]['devices'][$deviceHash] = $normalizedStudent;
        $this->devices[$key]['expiresAt'] = max($this->devices[$key]['expiresAt'], $now + max(1, $ttlSeconds));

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
