<?php

namespace App\Http\Middleware;

use App\Services\Auth\AuthCookieService;
use App\Services\Auth\KeycloakAuthService;
use App\Services\Auth\KeycloakJwksService;
use App\Support\TenantCache;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class TenantReadCacheMiddleware
{
    /**
     * Paths excluded from GET response caching (real-time, dynamic, auth, health).
     *
     * @var list<string>
     */
    private const EXCLUDED_SUBSTRINGS = [
        '/health',
        '/auth/',
        '/chat/',
        '/ai-chat',
        '/qr-token',
        '/files/',
        '/avatar',
        '/timetable-jobs/',
    ];

    /**
     * Paths whose data is shared cleanly across users of the same school (keyed by role + path).
     *
     * @var list<string>
     */
    private const SCHOOL_SHARED_PREFIXES = [
        '/semesters',
        '/courses',
        '/branches',
        '/rooms',
        '/teachers',
        '/classes',
        '/departments',
        '/school-branches',
        '/academic-years',
        '/school-admin/',
    ];

    public function __construct(
        private readonly KeycloakJwksService $jwksService,
        private readonly KeycloakAuthService $authService,
        private readonly AuthCookieService $cookieService,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $method = strtoupper($request->getMethod());
        $path = '/' . ltrim($request->path(), '/');

        // Mutations automatically invalidate school & user caches after succeeding.
        if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            $response = $next($request);
            if ($response->getStatusCode() < 400) {
                $user = $request->user();
                if ($user !== null) {
                    $schoolId = (int) ($user->getAttribute('jwt_school_id') ?: $user->school_id);
                    TenantCache::bumpSchool($schoolId);
                    TenantCache::bumpUser((int) $user->id);
                }
            }

            return $response;
        }

        if ($method !== 'GET' || $this->isExcluded($path)) {
            return $next($request);
        }

        // Public endpoints (no auth needed)
        if (str_ends_with($path, '/schools/active')) {
            $cached = Cache::get('http_pub:schools_active_v1');
            if (is_array($cached) && isset($cached['body'])) {
                return new HttpResponse($cached['body'], 200, [
                    'Content-Type' => 'application/json',
                    'X-LMS-Cache' => 'HIT',
                ]);
            }

            $response = $next($request);
            if ($response->getStatusCode() === 200 && $this->isJsonResponse($response)) {
                Cache::put('http_pub:schools_active_v1', ['body' => (string) $response->getContent()], 300);
            }

            return $response;
        }

        // Fast pure-PHP JWT verification (0 SQL queries on cache hit)
        ['token' => $token] = $this->cookieService->extractAccessTokenWithSource($request);
        if (! $token) {
            return $next($request);
        }

        try {
            $payload = $this->jwksService->decodeToken($token);
            $roles = $this->authService->extractRolesFromPayload($payload);
            $primaryRole = $this->authService->resolvePrimaryRole($roles);
            $user = $this->authService->resolveAuthenticatedUser($payload, $primaryRole);
        } catch (Throwable) {
            return $next($request);
        }

        if (! $user->is_active) {
            return $next($request);
        }

        if (! $this->passesRouteRoleCheck($request, $primaryRole, $roles)) {
            return $next($request);
        }

        $schoolId = (int) ($payload->school_id ?? 0) ?: (int) $user->school_id;
        $userId = (int) $user->id;
        if ($schoolId <= 0 || $userId <= 0) {
            return $next($request);
        }

        $isSchoolShared = $this->isSchoolSharedPath($path);
        $ttl = $this->resolveTtlSeconds($path, $isSchoolShared);
        $requestSignature = hash('sha256', $request->getRequestUri() . '|' . $primaryRole);

        $cacheKey = $isSchoolShared
            ? sprintf('sc:%d:v%d:http:%s', $schoolId, TenantCache::schoolVersion($schoolId), $requestSignature)
            : sprintf('sc:%d:sv%d:u%d:uv%d:http:%s', $schoolId, TenantCache::schoolVersion($schoolId), $userId, TenantCache::userVersion($userId), $requestSignature);

        $cached = Cache::get($cacheKey);
        if (is_array($cached) && isset($cached['body'])) {
            return new HttpResponse($cached['body'], 200, [
                'Content-Type' => 'application/json',
                'X-LMS-Cache' => 'HIT',
            ]);
        }

        $response = $next($request);
        if ($response->getStatusCode() === 200 && $this->isJsonResponse($response)) {
            Cache::put($cacheKey, ['body' => (string) $response->getContent()], $ttl);
        }

        return $response;
    }

    private function isExcluded(string $path): bool
    {
        foreach (self::EXCLUDED_SUBSTRINGS as $needle) {
            if (str_contains($path, $needle)) {
                return true;
            }
        }

        return false;
    }

    private function isSchoolSharedPath(string $path): bool
    {
        // Class-specific or personal inspection routes are still safe under school version
        foreach (self::SCHOOL_SHARED_PREFIXES as $prefix) {
            if (str_contains($path, $prefix)) {
                return true;
            }
        }

        return false;
    }

    private function resolveTtlSeconds(string $path, bool $isSchoolShared): int
    {
        if (str_contains($path, '/notifications') || str_contains($path, '/attendance')) {
            return 20;
        }

        return $isSchoolShared ? 120 : 60;
    }

    private function isJsonResponse(Response $response): bool
    {
        $ct = strtolower((string) $response->headers->get('Content-Type', ''));

        return str_contains($ct, 'application/json');
    }

    /**
     * Mirror RequireRole check cleanly when serving cached hits before auth middleware runs.
     *
     * @param  list<string>  $userRoles
     */
    private function passesRouteRoleCheck(Request $request, string $primaryRole, array $userRoles): bool
    {
        $route = $request->route();
        if ($route === null) {
            return true;
        }

        foreach ($route->gatherMiddleware() as $mw) {
            if (! is_string($mw) || ! str_starts_with($mw, 'role:')) {
                continue;
            }
            $allowed = array_map('trim', explode(',', substr($mw, 5)));
            $matchesPrimary = in_array($primaryRole, $allowed, true);
            $matchesAny = array_intersect($userRoles, $allowed) !== [];
            if (! $matchesPrimary && ! $matchesAny) {
                return false;
            }
        }

        return true;
    }
}
