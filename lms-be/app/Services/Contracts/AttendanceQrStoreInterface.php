<?php

namespace App\Services\Contracts;

interface AttendanceQrStoreInterface
{
    /**
     * Store or overwrite an active dynamic QR attendance session.
     *
     * @param  array<string, mixed>  $sessionData
     */
    public function putSession(string $scheduleUuid, string $attendanceDate, array $sessionData, int $ttlSeconds): void;

    /**
     * Retrieve an active dynamic QR attendance session, or null if missing/expired.
     *
     * @return array<string, mixed>|null
     */
    public function getSession(string $scheduleUuid, string $attendanceDate): ?array;

    /**
     * Atomically bind a device hash to a student UUID for a schedule+date session.
     * Returns true if unclaimed or already bound to the same student UUID; false if bound to a different student.
     */
    public function claimDeviceForStudent(
        string $scheduleUuid,
        string $attendanceDate,
        string $deviceHash,
        string $studentUuid,
        int $ttlSeconds,
    ): bool;
}
