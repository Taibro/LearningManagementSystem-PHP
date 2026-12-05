<?php

namespace App\Services\Academic\Cache;

use App\Services\Contracts\ClassSlotStoreInterface;
use Illuminate\Redis\Connections\Connection;
use Illuminate\Redis\Connections\PhpRedisConnection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Throwable;

class RedisClassSlotStore implements ClassSlotStoreInterface
{
    private const LUA_INITIALIZE = <<<'LUA'
redis.call('SET', KEYS[1], ARGV[1])
redis.call('DEL', KEYS[2])
for i = 2, #ARGV do
    if ARGV[i] ~= '' then
        redis.call('SADD', KEYS[2], ARGV[i])
    end
end
return 1
LUA;

    private const LUA_RESERVE_SLOT = <<<'LUA'
if redis.call('EXISTS', KEYS[1]) == 0 then
    return -3
end
if redis.call('SISMEMBER', KEYS[2], ARGV[1]) == 1 then
    return -2
end
local slots = tonumber(redis.call('GET', KEYS[1]))
if not slots or slots <= 0 then
    return -1
end
redis.call('DECR', KEYS[1])
redis.call('SADD', KEYS[2], ARGV[1])
return slots - 1
LUA;

    private const LUA_RELEASE_SLOT = <<<'LUA'
if redis.call('EXISTS', KEYS[1]) == 0 then
    return -3
end
local removed = redis.call('SREM', KEYS[2], ARGV[1])
if removed == 1 then
    return redis.call('INCR', KEYS[1])
end
return tonumber(redis.call('GET', KEYS[1])) or 0
LUA;

    private const LUA_ACQUIRE_LOCK = <<<'LUA'
if redis.call('SET', KEYS[1], ARGV[1], 'NX', 'EX', tonumber(ARGV[2])) then
    return 1
end
return 0
LUA;

    private const LUA_RELEASE_LOCK = <<<'LUA'
if redis.call('GET', KEYS[1]) == ARGV[1] then
    return redis.call('DEL', KEYS[1])
end
return 0
LUA;

    private const LUA_INVALIDATE_PATTERN = <<<'LUA'
local cursor = '0'
local deleted = 0
repeat
    local res = redis.call('SCAN', cursor, 'MATCH', ARGV[1], 'COUNT', 100)
    cursor = res[1]
    local keys = res[2]
    for i = 1, #keys do
        deleted = deleted + redis.call('DEL', keys[i])
    end
until cursor == '0'
return deleted
LUA;

    public function initializeClass(string $classUuid, int $availableSlots, array $enrolledStudentUuids = []): void
    {
        $normalizedClass = strtolower(trim($classUuid));
        $normalizedStudents = array_values(array_unique(array_filter(array_map(
            static fn (string $uuid): string => strtolower(trim($uuid)),
            $enrolledStudentUuids,
        ))));

        try {
            $args = [
                $this->luaKey("class:slots:{$normalizedClass}"),
                $this->luaKey("class:enrolled_set:{$normalizedClass}"),
                (string) max(0, $availableSlots),
                ...$normalizedStudents,
            ];

            $this->evalLua(self::LUA_INITIALIZE, 2, ...$args);
        } catch (Throwable $e) {
            Log::warning('RedisClassSlotStore::initializeClass failed', [
                'classUuid' => $normalizedClass,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function getAvailableSlots(string $classUuid): ?int
    {
        $normalizedClass = strtolower(trim($classUuid));

        try {
            $value = $this->evalLua(
                "return redis.call('GET', KEYS[1])",
                1,
                $this->luaKey("class:slots:{$normalizedClass}"),
            );

            if ($value === false || $value === null) {
                return null;
            }

            return (int) $value;
        } catch (Throwable $e) {
            Log::warning('RedisClassSlotStore::getAvailableSlots failed', [
                'classUuid' => $normalizedClass,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    public function reserveSlot(string $classUuid, string $studentUuid): int
    {
        $normalizedClass = strtolower(trim($classUuid));
        $normalizedStudent = strtolower(trim($studentUuid));

        try {
            $result = $this->evalLua(
                self::LUA_RESERVE_SLOT,
                2,
                $this->luaKey("class:slots:{$normalizedClass}"),
                $this->luaKey("class:enrolled_set:{$normalizedClass}"),
                $normalizedStudent,
            );

            return (int) $result;
        } catch (Throwable $e) {
            Log::warning('RedisClassSlotStore::reserveSlot failed; falling back to DB lock', [
                'classUuid' => $normalizedClass,
                'studentUuid' => $normalizedStudent,
                'error' => $e->getMessage(),
            ]);

            return self::RESULT_NOT_INITIALIZED;
        }
    }

    public function releaseSlot(string $classUuid, string $studentUuid): int
    {
        $normalizedClass = strtolower(trim($classUuid));
        $normalizedStudent = strtolower(trim($studentUuid));

        try {
            $result = $this->evalLua(
                self::LUA_RELEASE_SLOT,
                2,
                $this->luaKey("class:slots:{$normalizedClass}"),
                $this->luaKey("class:enrolled_set:{$normalizedClass}"),
                $normalizedStudent,
            );

            return (int) $result;
        } catch (Throwable $e) {
            Log::warning('RedisClassSlotStore::releaseSlot failed', [
                'classUuid' => $normalizedClass,
                'studentUuid' => $normalizedStudent,
                'error' => $e->getMessage(),
            ]);

            return self::RESULT_NOT_INITIALIZED;
        }
    }

    public function acquireStudentLock(string $studentUuid, int $ttlSeconds = 10): ?string
    {
        $normalizedStudent = strtolower(trim($studentUuid));
        $token = Str::uuid()->toString();

        try {
            $acquired = (int) $this->evalLua(
                self::LUA_ACQUIRE_LOCK,
                1,
                $this->luaKey("enroll:lock:student:{$normalizedStudent}"),
                $token,
                (string) max(1, $ttlSeconds),
            );

            return $acquired === 1 ? $token : null;
        } catch (Throwable $e) {
            Log::warning('RedisClassSlotStore::acquireStudentLock failed; proceeding with DB lock', [
                'studentUuid' => $normalizedStudent,
                'error' => $e->getMessage(),
            ]);

            return $token;
        }
    }

    public function releaseStudentLock(string $studentUuid, string $token): void
    {
        $normalizedStudent = strtolower(trim($studentUuid));

        try {
            $this->evalLua(
                self::LUA_RELEASE_LOCK,
                1,
                $this->luaKey("enroll:lock:student:{$normalizedStudent}"),
                $token,
            );
        } catch (Throwable $e) {
            Log::warning('RedisClassSlotStore::releaseStudentLock failed', [
                'studentUuid' => $normalizedStudent,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function invalidateStudentScheduleCache(string $studentUuid): void
    {
        $normalizedStudent = strtolower(trim($studentUuid));

        try {
            $this->evalLua(
                self::LUA_INVALIDATE_PATTERN,
                0,
                $this->prefixedKey("schedule:student:{$normalizedStudent}:*"),
            );
        } catch (Throwable $e) {
            Log::warning('RedisClassSlotStore::invalidateStudentScheduleCache failed', [
                'studentUuid' => $normalizedStudent,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function invalidateLecturerScheduleCache(string $teacherUuid): void
    {
        $normalizedTeacher = strtolower(trim($teacherUuid));

        try {
            $this->evalLua(
                self::LUA_INVALIDATE_PATTERN,
                0,
                $this->prefixedKey("schedule:lecturer:{$normalizedTeacher}:*"),
            );
        } catch (Throwable $e) {
            Log::warning('RedisClassSlotStore::invalidateLecturerScheduleCache failed', [
                'teacherUuid' => $normalizedTeacher,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function getWeeklyScheduleCache(string $role, string $ownerUuid, string $weekStart): ?array
    {
        $rawKey = $this->weeklyScheduleKey($role, $ownerUuid, $weekStart);

        try {
            $raw = $this->evalLua(
                "return redis.call('GET', KEYS[1])",
                1,
                $this->luaKey($rawKey),
            );

            if (! is_string($raw) || $raw === '') {
                return null;
            }

            $decoded = json_decode($raw, true);

            return is_array($decoded) ? $decoded : null;
        } catch (Throwable $e) {
            Log::warning('RedisClassSlotStore::getWeeklyScheduleCache failed', [
                'key' => $rawKey,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    public function putWeeklyScheduleCache(string $role, string $ownerUuid, string $weekStart, array $payload, int $ttlSeconds = 900): void
    {
        $rawKey = $this->weeklyScheduleKey($role, $ownerUuid, $weekStart);

        try {
            $encoded = json_encode($payload, JSON_UNESCAPED_UNICODE);
            if (! is_string($encoded)) {
                return;
            }

            $this->evalLua(
                "return redis.call('SET', KEYS[1], ARGV[1], 'EX', tonumber(ARGV[2]))",
                1,
                $this->luaKey($rawKey),
                $encoded,
                (string) max(1, $ttlSeconds),
            );
        } catch (Throwable $e) {
            Log::warning('RedisClassSlotStore::putWeeklyScheduleCache failed', [
                'key' => $rawKey,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function weeklyScheduleKey(string $role, string $ownerUuid, string $weekStart): string
    {
        return sprintf('schedule:%s:%s:%s', strtolower(trim($role)), strtolower(trim($ownerUuid)), trim($weekStart));
    }

    private function evalLua(string $script, int $numberOfKeys, string ...$arguments): mixed
    {
        $connection = $this->connection();

        if ($connection instanceof PhpRedisConnection) {
            return $connection->eval($script, $numberOfKeys, ...$arguments);
        }

        return $connection->command('eval', [$script, $numberOfKeys, ...$arguments]);
    }

    private function connection(): Connection
    {
        return Redis::connection((string) config('academic.redis_connection', 'default'));
    }

    private function luaKey(string $rawKey): string
    {
        if ($this->connection() instanceof PhpRedisConnection) {
            return $rawKey;
        }

        return $this->prefixedKey($rawKey);
    }

    private function prefixedKey(string $rawKey): string
    {
        $prefix = (string) config('database.redis.options.prefix', '');

        return $prefix . $rawKey;
    }
}
