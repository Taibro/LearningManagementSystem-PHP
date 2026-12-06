<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Cache;

class TenantCache
{
    public static function schoolVersion(int $schoolId): int
    {
        return (int) Cache::get("ver:school:{$schoolId}", 1);
    }

    public static function bumpSchool(int $schoolId): void
    {
        if ($schoolId <= 0) {
            return;
        }
        $next = self::schoolVersion($schoolId) + 1;
        Cache::forever("ver:school:{$schoolId}", $next);
    }

    public static function userVersion(int $userId): int
    {
        return (int) Cache::get("ver:user:{$userId}", 1);
    }

    public static function bumpUser(int $userId): void
    {
        if ($userId <= 0) {
            return;
        }
        $next = self::userVersion($userId) + 1;
        Cache::forever("ver:user:{$userId}", $next);
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public static function rememberSchool(int $schoolId, string $bucket, int $ttlSeconds, Closure $callback): mixed
    {
        $ver = self::schoolVersion($schoolId);

        return Cache::remember("sc:{$schoolId}:v{$ver}:{$bucket}", $ttlSeconds, $callback);
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public static function rememberUser(int $schoolId, int $userId, string $bucket, int $ttlSeconds, Closure $callback): mixed
    {
        $sVer = self::schoolVersion($schoolId);
        $uVer = self::userVersion($userId);

        return Cache::remember("sc:{$schoolId}:sv{$sVer}:u{$userId}:uv{$uVer}:{$bucket}", $ttlSeconds, $callback);
    }
}
