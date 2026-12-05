<?php

namespace App\Providers;

use App\Repositories\Contracts\AttendanceRecordRepositoryInterface;
use App\Repositories\Contracts\AuditLogRepositoryInterface;
use App\Repositories\Contracts\ClassTeacherRepositoryInterface;
use App\Repositories\Contracts\CourseClassRepositoryInterface;
use App\Repositories\Contracts\CourseRepositoryInterface;
use App\Repositories\Contracts\EnrollmentRepositoryInterface;
use App\Repositories\Contracts\ImageUploadRepositoryInterface;
use App\Repositories\Contracts\NotificationRepositoryInterface;
use App\Repositories\Contracts\RepositoryWrapperInterface;
use App\Repositories\Contracts\RoleRepositoryInterface;
use App\Repositories\Contracts\RoomRepositoryInterface;
use App\Repositories\Contracts\ScheduleExceptionRepositoryInterface;
use App\Repositories\Contracts\ScheduleRepositoryInterface;
use App\Repositories\Contracts\SchoolBranchRepositoryInterface;
use App\Repositories\Contracts\SchoolRepositoryInterface;
use App\Repositories\Contracts\SemesterRepositoryInterface;
use App\Repositories\Contracts\StudentRepositoryInterface;
use App\Repositories\Contracts\TeacherRepositoryInterface;
use App\Repositories\Contracts\TuitionInvoiceRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Repositories\Contracts\UserRoleRepositoryInterface;
use App\Repositories\Eloquent\AttendanceRecordRepository;
use App\Repositories\Eloquent\AuditLogRepository;
use App\Repositories\Eloquent\ClassTeacherRepository;
use App\Repositories\Eloquent\CourseClassRepository;
use App\Repositories\Eloquent\CourseRepository;
use App\Repositories\Eloquent\EnrollmentRepository;
use App\Repositories\Eloquent\ImageUploadRepository;
use App\Repositories\Eloquent\NotificationRepository;
use App\Repositories\Eloquent\RepositoryWrapper;
use App\Repositories\Eloquent\RoleRepository;
use App\Repositories\Eloquent\RoomRepository;
use App\Repositories\Eloquent\ScheduleExceptionRepository;
use App\Repositories\Eloquent\ScheduleRepository;
use App\Repositories\Eloquent\SchoolBranchRepository;
use App\Repositories\Eloquent\SchoolRepository;
use App\Repositories\Eloquent\SemesterRepository;
use App\Repositories\Eloquent\StudentRepository;
use App\Repositories\Eloquent\TeacherRepository;
use App\Repositories\Eloquent\TuitionInvoiceRepository;
use App\Repositories\Eloquent\UserRepository;
use App\Repositories\Eloquent\UserRoleRepository;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Individual repository interface bindings.
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        SchoolRepositoryInterface::class => SchoolRepository::class,
        UserRepositoryInterface::class => UserRepository::class,
        RoleRepositoryInterface::class => RoleRepository::class,
        UserRoleRepositoryInterface::class => UserRoleRepository::class,
        StudentRepositoryInterface::class => StudentRepository::class,
        TeacherRepositoryInterface::class => TeacherRepository::class,
        ImageUploadRepositoryInterface::class => ImageUploadRepository::class,
        SemesterRepositoryInterface::class => SemesterRepository::class,
        CourseRepositoryInterface::class => CourseRepository::class,
        SchoolBranchRepositoryInterface::class => SchoolBranchRepository::class,
        RoomRepositoryInterface::class => RoomRepository::class,
        CourseClassRepositoryInterface::class => CourseClassRepository::class,
        ClassTeacherRepositoryInterface::class => ClassTeacherRepository::class,
        ScheduleRepositoryInterface::class => ScheduleRepository::class,
        AuditLogRepositoryInterface::class => AuditLogRepository::class,
        NotificationRepositoryInterface::class => NotificationRepository::class,
        EnrollmentRepositoryInterface::class => EnrollmentRepository::class,
        TuitionInvoiceRepositoryInterface::class => TuitionInvoiceRepository::class,
        ScheduleExceptionRepositoryInterface::class => ScheduleExceptionRepository::class,
        AttendanceRecordRepositoryInterface::class => AttendanceRecordRepository::class,
    ];

    /**
     * Register repository wrapper (Unit of Work) as scoped per request / job.
     */
    public function register(): void
    {
        $this->app->scoped(RepositoryWrapperInterface::class, RepositoryWrapper::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
