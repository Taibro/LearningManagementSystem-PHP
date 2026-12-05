<?php

namespace App\Repositories\Eloquent;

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
use Closure;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Facades\DB;

class RepositoryWrapper implements RepositoryWrapperInterface
{
    private ?SchoolRepositoryInterface $schoolRepository = null;

    private ?UserRepositoryInterface $userRepository = null;

    private ?RoleRepositoryInterface $roleRepository = null;

    private ?UserRoleRepositoryInterface $userRoleRepository = null;

    private ?StudentRepositoryInterface $studentRepository = null;

    private ?TeacherRepositoryInterface $teacherRepository = null;

    private ?ImageUploadRepositoryInterface $imageUploadRepository = null;

    private ?SemesterRepositoryInterface $semesterRepository = null;

    private ?CourseRepositoryInterface $courseRepository = null;

    private ?SchoolBranchRepositoryInterface $schoolBranchRepository = null;

    private ?RoomRepositoryInterface $roomRepository = null;

    private ?CourseClassRepositoryInterface $courseClassRepository = null;

    private ?ClassTeacherRepositoryInterface $classTeacherRepository = null;

    private ?ScheduleRepositoryInterface $scheduleRepository = null;

    private ?AuditLogRepositoryInterface $auditLogRepository = null;

    private ?NotificationRepositoryInterface $notificationRepository = null;

    private ?EnrollmentRepositoryInterface $enrollmentRepository = null;

    private ?TuitionInvoiceRepositoryInterface $tuitionInvoiceRepository = null;

    private ?ScheduleExceptionRepositoryInterface $scheduleExceptionRepository = null;

    private ?AttendanceRecordRepositoryInterface $attendanceRecordRepository = null;

    public function __construct(
        private readonly Container $container,
    ) {}

    public function schools(): SchoolRepositoryInterface
    {
        return $this->schoolRepository ??= $this->container->make(SchoolRepositoryInterface::class);
    }

    public function users(): UserRepositoryInterface
    {
        return $this->userRepository ??= $this->container->make(UserRepositoryInterface::class);
    }

    public function roles(): RoleRepositoryInterface
    {
        return $this->roleRepository ??= $this->container->make(RoleRepositoryInterface::class);
    }

    public function userRoles(): UserRoleRepositoryInterface
    {
        return $this->userRoleRepository ??= $this->container->make(UserRoleRepositoryInterface::class);
    }

    public function students(): StudentRepositoryInterface
    {
        return $this->studentRepository ??= $this->container->make(StudentRepositoryInterface::class);
    }

    public function teachers(): TeacherRepositoryInterface
    {
        return $this->teacherRepository ??= $this->container->make(TeacherRepositoryInterface::class);
    }

    public function imageUploads(): ImageUploadRepositoryInterface
    {
        return $this->imageUploadRepository ??= $this->container->make(ImageUploadRepositoryInterface::class);
    }

    public function semesters(): SemesterRepositoryInterface
    {
        return $this->semesterRepository ??= $this->container->make(SemesterRepositoryInterface::class);
    }

    public function courses(): CourseRepositoryInterface
    {
        return $this->courseRepository ??= $this->container->make(CourseRepositoryInterface::class);
    }

    public function schoolBranches(): SchoolBranchRepositoryInterface
    {
        return $this->schoolBranchRepository ??= $this->container->make(SchoolBranchRepositoryInterface::class);
    }

    public function rooms(): RoomRepositoryInterface
    {
        return $this->roomRepository ??= $this->container->make(RoomRepositoryInterface::class);
    }

    public function courseClasses(): CourseClassRepositoryInterface
    {
        return $this->courseClassRepository ??= $this->container->make(CourseClassRepositoryInterface::class);
    }

    public function classTeachers(): ClassTeacherRepositoryInterface
    {
        return $this->classTeacherRepository ??= $this->container->make(ClassTeacherRepositoryInterface::class);
    }

    public function schedules(): ScheduleRepositoryInterface
    {
        return $this->scheduleRepository ??= $this->container->make(ScheduleRepositoryInterface::class);
    }

    public function auditLogs(): AuditLogRepositoryInterface
    {
        return $this->auditLogRepository ??= $this->container->make(AuditLogRepositoryInterface::class);
    }

    public function notifications(): NotificationRepositoryInterface
    {
        return $this->notificationRepository ??= $this->container->make(NotificationRepositoryInterface::class);
    }

    public function enrollments(): EnrollmentRepositoryInterface
    {
        return $this->enrollmentRepository ??= $this->container->make(EnrollmentRepositoryInterface::class);
    }

    public function tuitionInvoices(): TuitionInvoiceRepositoryInterface
    {
        return $this->tuitionInvoiceRepository ??= $this->container->make(TuitionInvoiceRepositoryInterface::class);
    }

    public function scheduleExceptions(): ScheduleExceptionRepositoryInterface
    {
        return $this->scheduleExceptionRepository ??= $this->container->make(ScheduleExceptionRepositoryInterface::class);
    }

    public function attendanceRecords(): AttendanceRecordRepositoryInterface
    {
        return $this->attendanceRecordRepository ??= $this->container->make(AttendanceRecordRepositoryInterface::class);
    }

    public function transaction(Closure $callback, ?string $connection = null): mixed
    {
        return DB::connection($connection)->transaction($callback);
    }

    public function asSystemOwner(Closure $callback): mixed
    {
        $ownerConnection = $this->resolveOwnerConnectionName();

        return BaseRepository::withConnection($ownerConnection, $callback);
    }

    public function beginTransaction(?string $connection = null): void
    {
        DB::connection($connection)->beginTransaction();
    }

    public function commit(?string $connection = null): void
    {
        DB::connection($connection)->commit();
    }

    public function rollBack(?string $connection = null): void
    {
        DB::connection($connection)->rollBack();
    }

    private function resolveOwnerConnectionName(): ?string
    {
        $default = (string) config('database.default');

        return match ($default) {
            'pgsql', 'pgsql_owner' => 'pgsql_owner',
            'pgsql_server', 'pgsql_server_owner' => 'pgsql_server_owner',
            default => null,
        };
    }
}
