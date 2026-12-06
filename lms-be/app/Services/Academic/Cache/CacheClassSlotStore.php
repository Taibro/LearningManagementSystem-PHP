<?php

namespace App\Services\Academic\Cache;

use App\Services\Contracts\ClassSlotStoreInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class CacheClassSlotStore implements ClassSlotStoreInterface
{
    public function initializeClass(string $classUuid, int $availableSlots, array $enrolledStudentUuids = []): void
    {
        $normalizedClass = strtolower(trim($classUuid));
        $set = [];
        foreach ($enrolledStudentUuids as $studentUuid) {
            $normalizedStudent = strtolower(trim($studentUuid));
            if ($normalizedStudent !== '') {
                $set[$normalizedStudent] = true;
            }
        }

        Cache::put($this->slotStateKey($normalizedClass), [
            'slots' => max(0, $availableSlots),
            'enrolled' => $set,
        ], 3600);
    }

    public function getAvailableSlots(string $classUuid): ?int
    {
        $state = Cache::get($this->slotStateKey(strtolower(trim($classUuid))));

        return is_array($state) && isset($state['slots']) ? (int) $state['slots'] : null;
    }

    public function reserveSlot(string $classUuid, string $studentUuid): int
    {
        $normalizedClass = strtolower(trim($classUuid));
        $normalizedStudent = strtolower(trim($studentUuid));
        $key = $this->slotStateKey($normalizedClass);

        $state = Cache::get($key);
        if (! is_array($state)) {
            return self::RESULT_NOT_INITIALIZED;
        }

        if (isset($state['enrolled'][$normalizedStudent])) {
            return self::RESULT_ALREADY_ENROLLED;
        }

        $current = (int) ($state['slots'] ?? 0);
        if ($current <= 0) {
            return self::RESULT_SOLD_OUT;
        }

        $state['slots'] = $current - 1;
        $state['enrolled'][$normalizedStudent] = true;
        Cache::put($key, $state, 3600);

        return $state['slots'];
    }

    public function releaseSlot(string $classUuid, string $studentUuid): int
    {
        $normalizedClass = strtolower(trim($classUuid));
        $normalizedStudent = strtolower(trim($studentUuid));
        $key = $this->slotStateKey($normalizedClass);

        $state = Cache::get($key);
        if (! is_array($state)) {
            return self::RESULT_NOT_INITIALIZED;
        }

        if (isset($state['enrolled'][$normalizedStudent])) {
            unset($state['enrolled'][$normalizedStudent]);
            $state['slots'] = (int) ($state['slots'] ?? 0) + 1;
            Cache::put($key, $state, 3600);
        }

        return (int) $state['slots'];
    }

    public function acquireStudentLock(string $studentUuid, int $ttlSeconds = 10): ?string
    {
        $normalizedStudent = strtolower(trim($studentUuid));
        $token = Str::uuid()->toString();
        $key = "slot_lock:student:{$normalizedStudent}";

        if (Cache::add($key, $token, max(1, $ttlSeconds))) {
            return $token;
        }

        return null;
    }

    public function releaseStudentLock(string $studentUuid, string $token): void
    {
        $normalizedStudent = strtolower(trim($studentUuid));
        $key = "slot_lock:student:{$normalizedStudent}";
        if (Cache::get($key) === $token) {
            Cache::forget($key);
        }
    }

    public function invalidateStudentScheduleCache(string $studentUuid): void
    {
        $verKey = 'schedule_ver:student:' . strtolower(trim($studentUuid));
        Cache::forever($verKey, ((int) Cache::get($verKey, 1)) + 1);
    }

    public function invalidateLecturerScheduleCache(string $teacherUuid): void
    {
        $verKey = 'schedule_ver:lecturer:' . strtolower(trim($teacherUuid));
        Cache::forever($verKey, ((int) Cache::get($verKey, 1)) + 1);
    }

    public function getWeeklyScheduleCache(string $role, string $ownerUuid, string $weekStart): ?array
    {
        $data = Cache::get($this->weeklyScheduleKey($role, $ownerUuid, $weekStart));

        return is_array($data) ? $data : null;
    }

    public function putWeeklyScheduleCache(string $role, string $ownerUuid, string $weekStart, array $payload, int $ttlSeconds = 900): void
    {
        Cache::put($this->weeklyScheduleKey($role, $ownerUuid, $weekStart), $payload, max(1, $ttlSeconds));
    }

    private function slotStateKey(string $classUuid): string
    {
        return "class_slots:{$classUuid}";
    }

    private function weeklyScheduleKey(string $role, string $ownerUuid, string $weekStart): string
    {
        $normRole = strtolower(trim($role));
        $normOwner = strtolower(trim($ownerUuid));
        $ver = (int) Cache::get("schedule_ver:{$normRole}:{$normOwner}", 1);

        return "schedule:{$normRole}:{$normOwner}:v{$ver}:" . trim($weekStart);
    }
}
