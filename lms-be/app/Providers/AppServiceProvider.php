<?php

namespace App\Providers;

use App\Services\Auth\AuthCookieService;
use App\Services\Auth\KeycloakAuthService;
use App\Services\Auth\KeycloakJwksService;
use App\Services\Auth\KeycloakJwtGuard;
use App\Services\Academic\AcademicClassService;
use App\Services\Academic\AttendanceQrService;
use App\Services\Academic\Cache\ArrayAttendanceQrStore;
use App\Services\Academic\Cache\ArrayClassSlotStore;
use App\Services\Academic\Cache\CacheAttendanceQrStore;
use App\Services\Academic\Cache\CacheClassSlotStore;
use App\Services\Academic\Cache\RedisAttendanceQrStore;
use App\Services\Academic\Cache\RedisClassSlotStore;
use App\Services\Academic\CourseRegistrationService;
use App\Services\Academic\WeeklyScheduleService;
use App\Services\Contracts\AcademicClassServiceInterface;
use App\Services\Contracts\AttendanceQrServiceInterface;
use App\Services\Contracts\AttendanceQrStoreInterface;
use App\Services\Contracts\AuthServiceInterface;
use App\Services\Contracts\ClassSlotStoreInterface;
use App\Services\Contracts\CourseRegistrationServiceInterface;
use App\Services\Contracts\WeeklyScheduleServiceInterface;
use App\Services\Contracts\FileStorageServiceInterface;
use App\Services\Database\PostgresContextService;
use App\Services\Storage\R2FileStorageService;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        if (class_exists(\Laravel\Fortify\Fortify::class)) {
            \Laravel\Fortify\Fortify::ignoreRoutes();
        }

        $this->app->bind(AuthServiceInterface::class, KeycloakAuthService::class);
        $this->app->bind(FileStorageServiceInterface::class, R2FileStorageService::class);
        $this->app->bind(AcademicClassServiceInterface::class, AcademicClassService::class);
        $this->app->bind(CourseRegistrationServiceInterface::class, CourseRegistrationService::class);
        $this->app->bind(WeeklyScheduleServiceInterface::class, WeeklyScheduleService::class);
        $this->app->bind(AttendanceQrServiceInterface::class, AttendanceQrService::class);

        $this->app->singleton(ClassSlotStoreInterface::class, static function (): ClassSlotStoreInterface {
            return match (config('academic.slot_store_driver', 'redis')) {
                'array' => new ArrayClassSlotStore,
                'cache' => new CacheClassSlotStore,
                default => new RedisClassSlotStore,
            };
        });

        $this->app->singleton(AttendanceQrStoreInterface::class, static function (): AttendanceQrStoreInterface {
            return match (config('academic.slot_store_driver', 'redis')) {
                'array' => new ArrayAttendanceQrStore,
                'cache' => new CacheAttendanceQrStore,
                default => new RedisAttendanceQrStore,
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureRateLimiting();

        // When running in CLI (migrate, seed), automatically switch to owner connection for DDL privileges and RLS bypass
        if ($this->app->runningInConsole()) {
            $default = config('database.default');
            if (in_array($default, ['pgsql', 'pgsql_owner'], true)) {
                config(['database.default' => 'pgsql_owner']);
            } elseif (in_array($default, ['pgsql_server', 'pgsql_server_owner'], true)) {
                config(['database.default' => 'pgsql_server_owner']);
            }
        }

        // Register stateless Keycloak JWT Guard for API requests
        Auth::extend('keycloak', function ($app, $name, array $config) {
            $guard = new KeycloakJwtGuard(
                $app->make(KeycloakJwksService::class),
                $app->make(AuthServiceInterface::class),
                $app->make(AuthCookieService::class),
                $app['request']
            );

            $app->refresh('request', $guard, 'setRequest');

            return $guard;
        });

        Queue::before(fn () => PostgresContextService::clearContext());
        Queue::after(fn () => PostgresContextService::clearContext());
    }

    /**
     * Configure the rate limiters for the application.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(100)->by((string) ($request->user()?->getAuthIdentifier() ?: $request->ip()));
        });

        RateLimiter::for('auth', function (Request $request) {
            return Limit::perMinute(20)->by((string) $request->ip());
        });

        RateLimiter::for('course-registration', function (Request $request) {
            return Limit::perMinute(30)->by((string) ($request->user()?->getAuthIdentifier() ?: $request->ip()));
        });

        RateLimiter::for('attendance-checkin', function (Request $request) {
            return Limit::perMinute(20)->by((string) ($request->user()?->getAuthIdentifier() ?: $request->ip()));
        });

        RateLimiter::for('ai-chat', function (Request $request) {
            return Limit::perMinute(10)->by((string) ($request->user()?->getAuthIdentifier() ?: $request->ip()));
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
