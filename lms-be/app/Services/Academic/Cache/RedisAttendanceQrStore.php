<?php

namespace App\Services\Academic\Cache;

use App\Services\Contracts\AttendanceQrStoreInterface;
use Illuminate\Redis\Connections\Connection;
use Illuminate\Redis\Connections\PhpRedisConnection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Throwable;

class RedisAttendanceQrStore implements AttendanceQrStoreInterface
{
    private const LUA_CLAIM_DEVICE = <<<'LUA'
local existing = redis.call('HGET', KEYS[1], ARGV[1])
if existing and existing ~= ARGV[2] then
    return 0
end
redis.call('HSET', KEYS[1], ARGV[1], ARGV[2])
redis.call('EXPIRE', KEYS[1], tonumber(ARGV[3]))
return 1
LUA;

    public function putSession(string $scheduleUuid, string $attendanceDate, array $sessionData, int $ttlSeconds): void
    {
        $sessionKey = $this->sessionKey($scheduleUuid, $attendanceDate);
        $devicesKey = $this->devicesKey($scheduleUuid, $attendanceDate);

        try {
            $encoded = json_encode($sessionData, JSON_UNESCAPED_UNICODE);
            if (! is_string($encoded)) {
                throw new \RuntimeException('Failed to encode QR session payload.');
            }

            $ttl = (string) max(1, $ttlSeconds);

            $this->evalLua(
                "redis.call('SET', KEYS[1], ARGV[1], 'EX', tonumber(ARGV[2]))\nredis.call('DEL', KEYS[2])\nreturn 1",
                2,
                $this->luaKey($sessionKey),
                $this->luaKey($devicesKey),
                $encoded,
                $ttl,
            );
        } catch (Throwable $e) {
            Log::warning('RedisAttendanceQrStore::putSession failed', [
                'key' => $sessionKey,
                'error' => $e->getMessage(),
            ]);

            throw new ServiceUnavailableHttpException(null, 'Dịch vụ Redis điểm danh hiện không khả dụng.', $e);
        }
    }

    public function getSession(string $scheduleUuid, string $attendanceDate): ?array
    {
        $sessionKey = $this->sessionKey($scheduleUuid, $attendanceDate);

        try {
            $raw = $this->evalLua(
                "return redis.call('GET', KEYS[1])",
                1,
                $this->luaKey($sessionKey),
            );

            if (! is_string($raw) || $raw === '') {
                return null;
            }

            $decoded = json_decode($raw, true);

            return is_array($decoded) ? $decoded : null;
        } catch (Throwable $e) {
            Log::warning('RedisAttendanceQrStore::getSession failed', [
                'key' => $sessionKey,
                'error' => $e->getMessage(),
            ]);

            throw new ServiceUnavailableHttpException(null, 'Dịch vụ Redis điểm danh hiện không khả dụng.', $e);
        }
    }

    public function claimDeviceForStudent(
        string $scheduleUuid,
        string $attendanceDate,
        string $deviceHash,
        string $studentUuid,
        int $ttlSeconds,
    ): bool {
        $devicesKey = $this->devicesKey($scheduleUuid, $attendanceDate);

        try {
            $result = (int) $this->evalLua(
                self::LUA_CLAIM_DEVICE,
                1,
                $this->luaKey($devicesKey),
                $deviceHash,
                strtolower(trim($studentUuid)),
                (string) max(1, $ttlSeconds),
            );

            return $result === 1;
        } catch (Throwable $e) {
            Log::warning('RedisAttendanceQrStore::claimDeviceForStudent failed', [
                'key' => $devicesKey,
                'error' => $e->getMessage(),
            ]);

            throw new ServiceUnavailableHttpException(null, 'Dịch vụ Redis điểm danh hiện không khả dụng.', $e);
        }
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

        $prefix = (string) config('database.redis.options.prefix', '');

        return $prefix . $rawKey;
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
