<?php

namespace App\Services\Academic\Cache;

use App\Services\Contracts\ClassSlotStoreInterface;
use Illuminate\Support\Str;

class ArrayClassSlotStore implements ClassSlotStoreInterface
{
    /**
     * @var array<string, int>
     */
    private array $slots = [];

    /**
     * @var array<string, array<string, true>>
     */
    private array $enrolledSets = [];

    /**
     * @var array<string, array{token: string, expiresAt: int}>
     */
    private array $studentLocks = [];

    public function initializeClass(string $classUuid, int $availableSlots, array $enrolledStudentUuids = []): void
    {
        $normalizedClass = strtolower(trim($classUuid));
        $this->slots[$normalizedClass] = max(0, $availableSlots);
        $set = [];

        foreach ($enrolledStudentUuids as $studentUuid) {
            $normalizedStudent = strtolower(trim($studentUuid));
            if ($normalizedStudent !== '') {
                $set[$normalizedStudent] = true;
            }
        }

        $this->enrolledSets[$normalizedClass] = $set;
    }

    public function getAvailableSlots(string $classUuid): ?int
    {
        $normalizedClass = strtolower(trim($classUuid));

        return $this->slots[$normalizedClass] ?? null;
    }

    public function reserveSlot(string $classUuid, string $studentUuid): int
    {
        $normalizedClass = strtolower(trim($classUuid));
        $normalizedStudent = strtolower(trim($studentUuid));

        if (! array_key_exists($normalizedClass, $this->slots)) {
            return self::RESULT_NOT_INITIALIZED;
        }

        if (isset($this->enrolledSets[$normalizedClass][$normalizedStudent])) {
            return self::RESULT_ALREADY_ENROLLED;
        }

        $current = $this->slots[$normalizedClass];
        if ($current <= 0) {
            return self::RESULT_SOLD_OUT;
        }

        $this->slots[$normalizedClass] = $current - 1;
        $this->enrolledSets[$normalizedClass][$normalizedStudent] = true;

        return $this->slots[$normalizedClass];
    }

    public function releaseSlot(string $classUuid, string $studentUuid): int
    {
        $normalizedClass = strtolower(trim($classUuid));
        $normalizedStudent = strtolower(trim($studentUuid));

        if (! array_key_exists($normalizedClass, $this->slots)) {
            return self::RESULT_NOT_INITIALIZED;
        }

        if (isset($this->enrolledSets[$normalizedClass][$normalizedStudent])) {
            unset($this->enrolledSets[$normalizedClass][$normalizedStudent]);
            $this->slots[$normalizedClass]++;
        }

        return $this->slots[$normalizedClass];
    }

    public function acquireStudentLock(string $studentUuid, int $ttlSeconds = 10): ?string
    {
        $normalizedStudent = strtolower(trim($studentUuid));
        $now = time();

        if (isset($this->studentLocks[$normalizedStudent]) && $this->studentLocks[$normalizedStudent]['expiresAt'] > $now) {
            return null;
        }

        $token = Str::uuid()->toString();
        $this->studentLocks[$normalizedStudent] = [
            'token' => $token,
            'expiresAt' => $now + max(1, $ttlSeconds),
        ];

        return $token;
    }

    public function releaseStudentLock(string $studentUuid, string $token): void
    {
        $normalizedStudent = strtolower(trim($studentUuid));

        if (
            isset($this->studentLocks[$normalizedStudent])
            && $this->studentLocks[$normalizedStudent]['token'] === $token
        ) {
            unset($this->studentLocks[$normalizedStudent]);
        }
    }

    public function invalidateStudentScheduleCache(string $studentUuid): void
    {
        // No-op in array driver.
    }
}
