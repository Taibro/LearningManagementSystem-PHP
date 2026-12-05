<?php

use App\Http\Controllers\Academic\WeeklyScheduleController;
use App\Models\User;
use App\Services\Contracts\WeeklyScheduleServiceInterface;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

function setupWeeklyScheduleSqliteSchema(): void
{
    Config::set('database.default', 'sqlite');
    Config::set('database.connections.sqlite.database', ':memory:');
    DB::purge('sqlite');

    $schema = Schema::connection('sqlite');

    $schema->create('schools', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('school_id')->unique();
        $table->string('code')->unique();
        $table->string('name');
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    $schema->create('school_branches', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('school_branches_id')->unique();
        $table->integer('school_id');
        $table->string('code');
        $table->string('name');
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    $schema->create('departments', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('departments_id')->unique();
        $table->integer('school_id');
        $table->string('code');
        $table->string('name');
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    $schema->create('academic_years', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('academic_years_id')->unique();
        $table->integer('school_id');
        $table->string('name');
        $table->date('start_date');
        $table->date('end_date');
        $table->boolean('is_current')->default(true);
        $table->timestamps();
    });

    $schema->create('semesters', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('semesters_id')->unique();
        $table->integer('school_id');
        $table->integer('academic_year_id');
        $table->string('code');
        $table->string('name');
        $table->date('start_date');
        $table->date('end_date');
        $table->boolean('is_current')->default(true);
        $table->timestamps();
    });

    $schema->create('users', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('users_id')->unique();
        $table->integer('school_id');
        $table->string('email');
        $table->string('full_name');
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    $schema->create('teachers', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('teachers_id')->unique();
        $table->integer('school_id');
        $table->integer('user_id');
        $table->integer('department_id')->nullable();
        $table->string('teacher_code');
        $table->string('status')->default('ACTIVE');
        $table->timestamps();
    });

    $schema->create('students', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('students_id')->unique();
        $table->integer('school_id');
        $table->integer('user_id');
        $table->integer('department_id')->nullable();
        $table->string('student_code');
        $table->integer('avatar_upload_id')->nullable();
        $table->string('enrollment_status')->default('ENROLLED');
        $table->integer('updated_by')->nullable();
        $table->timestamps();
    });

    $schema->create('courses', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('courses_id')->unique();
        $table->integer('school_id');
        $table->integer('department_id')->nullable();
        $table->string('code');
        $table->string('name');
        $table->integer('credits');
        $table->integer('total_periods');
        $table->integer('theory_periods')->default(0);
        $table->integer('practice_periods')->default(0);
        $table->decimal('price_per_credit', 12, 2)->default(500000);
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    $schema->create('rooms', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('rooms_id')->unique();
        $table->integer('school_id');
        $table->integer('branch_id')->nullable();
        $table->string('code');
        $table->string('name');
        $table->integer('capacity');
        $table->string('room_type');
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    $schema->create('classes', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('classes_id')->unique();
        $table->integer('school_id');
        $table->integer('semester_id');
        $table->integer('course_id');
        $table->integer('teacher_id');
        $table->string('code');
        $table->string('name')->nullable();
        $table->integer('max_students');
        $table->string('status')->default('UPCOMING');
        $table->timestamps();
    });

    $schema->create('class_teacher', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('class_teacher_id')->unique();
        $table->integer('school_id');
        $table->integer('class_id');
        $table->integer('teacher_id');
        $table->string('role')->default('MAIN');
        $table->integer('assigned_periods')->default(0);
        $table->text('note')->nullable();
        $table->integer('created_by')->nullable();
        $table->integer('updated_by')->nullable();
        $table->timestamps();
    });

    $schema->create('schedules', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('schedules_id')->unique();
        $table->integer('school_id');
        $table->integer('class_id');
        $table->integer('room_id');
        $table->integer('day_of_week');
        $table->integer('start_period');
        $table->integer('end_period');
        $table->string('start_time');
        $table->string('end_time');
        $table->date('effective_from');
        $table->date('effective_to');
        $table->string('session_type');
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    $schema->create('schedule_exceptions', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('schedule_exceptions_id')->unique();
        $table->integer('school_id');
        $table->integer('schedule_id');
        $table->date('exception_date');
        $table->string('exception_type');
        $table->date('new_date')->nullable();
        $table->string('new_start_time')->nullable();
        $table->string('new_end_time')->nullable();
        $table->integer('new_start_period')->nullable();
        $table->integer('new_end_period')->nullable();
        $table->integer('new_room_id')->nullable();
        $table->integer('substitute_teacher_id')->nullable();
        $table->string('reason')->nullable();
        $table->string('status')->default('PENDING');
        $table->integer('approved_by')->nullable();
        $table->timestamp('approved_at')->nullable();
        $table->timestamps();
    });

    $schema->create('enrollments', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('enrollments_id')->unique();
        $table->integer('school_id');
        $table->integer('class_id');
        $table->integer('student_id');
        $table->timestamp('enrolled_at');
        $table->string('status')->default('ENROLLED');
        $table->string('enrollment_type')->default('NORMAL');
        $table->decimal('total_score', 4, 2)->nullable();
        $table->decimal('final_score', 4, 2)->nullable();
        $table->boolean('is_passed')->nullable();
        $table->integer('created_by')->nullable();
        $table->integer('updated_by')->nullable();
        $table->timestamps();
        $table->unique(['class_id', 'student_id']);
    });

    $schema->create('tuition_invoices', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('tuition_invoices_id')->unique();
        $table->integer('school_id');
        $table->integer('student_id');
        $table->integer('semester_id');
        $table->string('invoice_code');
        $table->integer('total_credits')->default(0);
        $table->decimal('total_amount', 14, 2)->default(0);
        $table->decimal('paid_amount', 14, 2)->default(0);
        $table->date('due_date');
        $table->string('status')->default('UNPAID');
        $table->integer('created_by')->nullable();
        $table->integer('updated_by')->nullable();
        $table->timestamps();
        $table->unique(['student_id', 'semester_id']);
    });

    $schema->create('audit_logs', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('audit_logs_id')->unique();
        $table->integer('school_id')->nullable();
        $table->integer('user_id');
        $table->string('action');
        $table->string('entity_name');
        $table->integer('entity_id')->nullable();
        $table->text('old_values')->nullable();
        $table->text('new_values')->nullable();
        $table->string('ip_address')->nullable();
        $table->timestamp('created_at')->nullable();
    });
}

function makeScheduleActor(int $userId, int $schoolId = 1, array $roles = ['STUDENT'], string $name = 'User'): User
{
    $user = new User;
    $user->id = $userId;
    $user->school_id = $schoolId;
    $user->full_name = $name;
    $user->email = "user{$userId}@huit.edu.vn";
    $user->is_active = true;
    $user->setAttribute('jwt_role', $roles[0] ?? 'STUDENT');
    $user->setAttribute('jwt_roles', $roles);
    $user->setAttribute('jwt_school_id', $schoolId);

    return $user;
}

/**
 * @return array<string, string>
 */
function seedWeeklyScheduleScenario(): array
{
    $now = now()->toDateTimeString();

    $branchUuid = Str::uuid()->toString();
    $studentUuid = Str::uuid()->toString();
    $teacher1Uuid = Str::uuid()->toString();
    $teacher2Uuid = Str::uuid()->toString();
    $roomA201Uuid = Str::uuid()->toString();
    $roomB202Uuid = Str::uuid()->toString();
    $class1Uuid = Str::uuid()->toString();
    $class2Uuid = Str::uuid()->toString();
    $class3Uuid = Str::uuid()->toString();
    $class4Uuid = Str::uuid()->toString();
    $class5Uuid = Str::uuid()->toString();
    $class6DroppedUuid = Str::uuid()->toString();
    $excRoomUuid = Str::uuid()->toString();
    $excCancelUuid = Str::uuid()->toString();
    $excTeacherUuid = Str::uuid()->toString();
    $excRescheduleUuid = Str::uuid()->toString();
    $excCrossWeekUuid = Str::uuid()->toString();

    DB::table('schools')->insert([
        'id' => 1,
        'school_id' => Str::uuid()->toString(),
        'code' => 'HUIT',
        'name' => 'HUIT',
        'is_active' => true,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    DB::table('school_branches')->insert([
        'id' => 1,
        'school_branches_id' => $branchUuid,
        'school_id' => 1,
        'code' => 'CS1',
        'name' => '140 Lê Trọng Tấn',
        'is_active' => true,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    DB::table('departments')->insert([
        'id' => 1,
        'departments_id' => Str::uuid()->toString(),
        'school_id' => 1,
        'code' => 'FIT',
        'name' => 'Khoa CNTT',
        'is_active' => true,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    DB::table('academic_years')->insert([
        'id' => 1,
        'academic_years_id' => Str::uuid()->toString(),
        'school_id' => 1,
        'name' => '2025-2026',
        'start_date' => '2025-09-01',
        'end_date' => '2026-08-31',
        'is_current' => true,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    DB::table('semesters')->insert([
        'id' => 1,
        'semesters_id' => Str::uuid()->toString(),
        'school_id' => 1,
        'academic_year_id' => 1,
        'code' => 'HK2_2526',
        'name' => 'Học kỳ 2 (2025-2026)',
        'start_date' => '2026-01-05',
        'end_date' => '2026-06-30',
        'is_current' => true,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    DB::table('users')->insert([
        ['id' => 2, 'users_id' => Str::uuid()->toString(), 'school_id' => 1, 'email' => 'gv1@huit.edu.vn', 'full_name' => 'Nguyễn Văn An', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ['id' => 3, 'users_id' => Str::uuid()->toString(), 'school_id' => 1, 'email' => 'gv2@huit.edu.vn', 'full_name' => 'Trần Thị Bình', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ['id' => 10, 'users_id' => Str::uuid()->toString(), 'school_id' => 1, 'email' => 'sv1@huit.edu.vn', 'full_name' => 'Nguyễn Thành Tài', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
    ]);

    DB::table('teachers')->insert([
        ['id' => 1, 'teachers_id' => $teacher1Uuid, 'school_id' => 1, 'user_id' => 2, 'department_id' => 1, 'teacher_code' => 'GV001', 'status' => 'ACTIVE', 'created_at' => $now, 'updated_at' => $now],
        ['id' => 2, 'teachers_id' => $teacher2Uuid, 'school_id' => 1, 'user_id' => 3, 'department_id' => 1, 'teacher_code' => 'GV002', 'status' => 'ACTIVE', 'created_at' => $now, 'updated_at' => $now],
    ]);

    DB::table('students')->insert([
        'id' => 1,
        'students_id' => $studentUuid,
        'school_id' => 1,
        'user_id' => 10,
        'department_id' => 1,
        'student_code' => '2001230773',
        'enrollment_status' => 'ENROLLED',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    DB::table('courses')->insert([
        'id' => 1,
        'courses_id' => Str::uuid()->toString(),
        'school_id' => 1,
        'department_id' => 1,
        'code' => 'IT001',
        'name' => 'Lập trình Web',
        'credits' => 3,
        'total_periods' => 45,
        'theory_periods' => 30,
        'practice_periods' => 15,
        'price_per_credit' => 500000,
        'is_active' => true,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    DB::table('rooms')->insert([
        ['id' => 1, 'rooms_id' => $roomA201Uuid, 'school_id' => 1, 'branch_id' => 1, 'code' => 'A201', 'name' => 'Phòng A201', 'capacity' => 60, 'room_type' => 'LECTURE', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ['id' => 2, 'rooms_id' => $roomB202Uuid, 'school_id' => 1, 'branch_id' => 1, 'code' => 'B202', 'name' => 'Phòng B202', 'capacity' => 60, 'room_type' => 'LAB', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
    ]);

    DB::table('classes')->insert([
        ['id' => 1, 'classes_id' => $class1Uuid, 'school_id' => 1, 'semester_id' => 1, 'course_id' => 1, 'teacher_id' => 1, 'code' => 'CLS_ROOM_CHG', 'name' => 'Lớp Đổi Phòng', 'max_students' => 50, 'status' => 'ONGOING', 'created_at' => $now, 'updated_at' => $now],
        ['id' => 2, 'classes_id' => $class2Uuid, 'school_id' => 1, 'semester_id' => 1, 'course_id' => 1, 'teacher_id' => 1, 'code' => 'CLS_CANCELLED', 'name' => 'Lớp Báo Nghỉ', 'max_students' => 50, 'status' => 'ONGOING', 'created_at' => $now, 'updated_at' => $now],
        ['id' => 3, 'classes_id' => $class3Uuid, 'school_id' => 1, 'semester_id' => 1, 'course_id' => 1, 'teacher_id' => 1, 'code' => 'CLS_SUB_TEACHER', 'name' => 'Lớp Dạy Thay', 'max_students' => 50, 'status' => 'ONGOING', 'created_at' => $now, 'updated_at' => $now],
        ['id' => 4, 'classes_id' => $class4Uuid, 'school_id' => 1, 'semester_id' => 1, 'course_id' => 1, 'teacher_id' => 2, 'code' => 'CLS_RESCHED', 'name' => 'Lớp Học Bù Trong Tuần', 'max_students' => 50, 'status' => 'ONGOING', 'created_at' => $now, 'updated_at' => $now],
        ['id' => 5, 'classes_id' => $class5Uuid, 'school_id' => 1, 'semester_id' => 1, 'course_id' => 1, 'teacher_id' => 1, 'code' => 'CLS_CROSS_WEEK', 'name' => 'Lớp Bù Từ Tuần Trước', 'max_students' => 50, 'status' => 'ONGOING', 'created_at' => $now, 'updated_at' => $now],
        ['id' => 6, 'classes_id' => $class6DroppedUuid, 'school_id' => 1, 'semester_id' => 1, 'course_id' => 1, 'teacher_id' => 1, 'code' => 'CLS_DROPPED', 'name' => 'Lớp Đã Hủy ĐK', 'max_students' => 50, 'status' => 'ONGOING', 'created_at' => $now, 'updated_at' => $now],
    ]);

    // Teacher 2 is also CO_TEACHER on class 1
    DB::table('class_teacher')->insert([
        'class_teacher_id' => Str::uuid()->toString(),
        'school_id' => 1,
        'class_id' => 1,
        'teacher_id' => 2,
        'role' => 'CO_TEACHER',
        'assigned_periods' => 15,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    // Target week: Mon 2026-01-12 .. Sun 2026-01-18
    DB::table('schedules')->insert([
        ['id' => 1, 'schedules_id' => Str::uuid()->toString(), 'school_id' => 1, 'class_id' => 1, 'room_id' => 1, 'day_of_week' => 2, 'start_period' => 1, 'end_period' => 3, 'start_time' => '07:00:00', 'end_time' => '09:30:00', 'effective_from' => '2026-01-05', 'effective_to' => '2026-04-30', 'session_type' => 'THEORY', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ['id' => 2, 'schedules_id' => Str::uuid()->toString(), 'school_id' => 1, 'class_id' => 2, 'room_id' => 1, 'day_of_week' => 3, 'start_period' => 4, 'end_period' => 6, 'start_time' => '09:40:00', 'end_time' => '12:10:00', 'effective_from' => '2026-01-05', 'effective_to' => '2026-04-30', 'session_type' => 'THEORY', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ['id' => 3, 'schedules_id' => Str::uuid()->toString(), 'school_id' => 1, 'class_id' => 3, 'room_id' => 1, 'day_of_week' => 4, 'start_period' => 1, 'end_period' => 3, 'start_time' => '07:00:00', 'end_time' => '09:30:00', 'effective_from' => '2026-01-05', 'effective_to' => '2026-04-30', 'session_type' => 'THEORY', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ['id' => 4, 'schedules_id' => Str::uuid()->toString(), 'school_id' => 1, 'class_id' => 4, 'room_id' => 1, 'day_of_week' => 5, 'start_period' => 7, 'end_period' => 9, 'start_time' => '12:30:00', 'end_time' => '15:00:00', 'effective_from' => '2026-01-05', 'effective_to' => '2026-04-30', 'session_type' => 'PRACTICE', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        // Class 5 ended on 2026-01-11 (prev Sunday), rescheduled into Fri 2026-01-16
        ['id' => 5, 'schedules_id' => Str::uuid()->toString(), 'school_id' => 1, 'class_id' => 5, 'room_id' => 1, 'day_of_week' => 8, 'start_period' => 1, 'end_period' => 3, 'start_time' => '07:00:00', 'end_time' => '09:30:00', 'effective_from' => '2026-01-05', 'effective_to' => '2026-01-11', 'session_type' => 'THEORY', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        // Class 6 is DROPPED by student
        ['id' => 6, 'schedules_id' => Str::uuid()->toString(), 'school_id' => 1, 'class_id' => 6, 'room_id' => 1, 'day_of_week' => 6, 'start_period' => 1, 'end_period' => 3, 'start_time' => '07:00:00', 'end_time' => '09:30:00', 'effective_from' => '2026-01-05', 'effective_to' => '2026-04-30', 'session_type' => 'THEORY', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
    ]);

    DB::table('enrollments')->insert([
        ['enrollments_id' => Str::uuid()->toString(), 'school_id' => 1, 'class_id' => 1, 'student_id' => 1, 'enrolled_at' => $now, 'status' => 'ENROLLED', 'enrollment_type' => 'NORMAL', 'created_at' => $now, 'updated_at' => $now],
        ['enrollments_id' => Str::uuid()->toString(), 'school_id' => 1, 'class_id' => 2, 'student_id' => 1, 'enrolled_at' => $now, 'status' => 'ENROLLED', 'enrollment_type' => 'NORMAL', 'created_at' => $now, 'updated_at' => $now],
        ['enrollments_id' => Str::uuid()->toString(), 'school_id' => 1, 'class_id' => 3, 'student_id' => 1, 'enrolled_at' => $now, 'status' => 'ENROLLED', 'enrollment_type' => 'NORMAL', 'created_at' => $now, 'updated_at' => $now],
        ['enrollments_id' => Str::uuid()->toString(), 'school_id' => 1, 'class_id' => 4, 'student_id' => 1, 'enrolled_at' => $now, 'status' => 'ENROLLED', 'enrollment_type' => 'NORMAL', 'created_at' => $now, 'updated_at' => $now],
        ['enrollments_id' => Str::uuid()->toString(), 'school_id' => 1, 'class_id' => 5, 'student_id' => 1, 'enrolled_at' => $now, 'status' => 'COMPLETED', 'enrollment_type' => 'NORMAL', 'created_at' => $now, 'updated_at' => $now],
        ['enrollments_id' => Str::uuid()->toString(), 'school_id' => 1, 'class_id' => 6, 'student_id' => 1, 'enrolled_at' => $now, 'status' => 'DROPPED', 'enrollment_type' => 'NORMAL', 'created_at' => $now, 'updated_at' => $now],
    ]);

    DB::table('schedule_exceptions')->insert([
        [
            'id' => 1,
            'schedule_exceptions_id' => $excRoomUuid,
            'school_id' => 1,
            'schedule_id' => 1,
            'exception_date' => '2026-01-12',
            'exception_type' => 'ROOM_CHANGED',
            'new_date' => null,
            'new_start_time' => null,
            'new_end_time' => null,
            'new_start_period' => null,
            'new_end_period' => null,
            'new_room_id' => 2,
            'substitute_teacher_id' => null,
            'reason' => 'Bảo trì máy chiếu A201',
            'status' => 'APPROVED',
            'created_at' => $now,
            'updated_at' => $now,
        ],
        [
            'id' => 2,
            'schedule_exceptions_id' => $excCancelUuid,
            'school_id' => 1,
            'schedule_id' => 2,
            'exception_date' => '2026-01-13',
            'exception_type' => 'CANCELLED',
            'new_date' => null,
            'new_start_time' => null,
            'new_end_time' => null,
            'new_start_period' => null,
            'new_end_period' => null,
            'new_room_id' => null,
            'substitute_teacher_id' => null,
            'reason' => 'Giảng viên đi công tác',
            'status' => 'APPROVED',
            'created_at' => $now,
            'updated_at' => $now,
        ],
        [
            'id' => 3,
            'schedule_exceptions_id' => $excTeacherUuid,
            'school_id' => 1,
            'schedule_id' => 3,
            'exception_date' => '2026-01-14',
            'exception_type' => 'TEACHER_CHANGED',
            'new_date' => null,
            'new_start_time' => null,
            'new_end_time' => null,
            'new_start_period' => null,
            'new_end_period' => null,
            'new_room_id' => null,
            'substitute_teacher_id' => 2,
            'reason' => 'GV Bình dạy thay',
            'status' => 'APPROVED',
            'created_at' => $now,
            'updated_at' => $now,
        ],
        [
            'id' => 4,
            'schedule_exceptions_id' => $excRescheduleUuid,
            'school_id' => 1,
            'schedule_id' => 4,
            'exception_date' => '2026-01-15',
            'exception_type' => 'RESCHEDULED',
            'new_date' => '2026-01-17',
            'new_start_time' => '07:00:00',
            'new_end_time' => '09:30:00',
            'new_start_period' => 1,
            'new_end_period' => 3,
            'new_room_id' => 2,
            'substitute_teacher_id' => null,
            'reason' => 'Chuyển sang sáng thứ 7',
            'status' => 'APPROVED',
            'created_at' => $now,
            'updated_at' => $now,
        ],
        [
            'id' => 5,
            'schedule_exceptions_id' => $excCrossWeekUuid,
            'school_id' => 1,
            'schedule_id' => 5,
            'exception_date' => '2026-01-11',
            'exception_type' => 'RESCHEDULED',
            'new_date' => '2026-01-16',
            'new_start_time' => '09:40:00',
            'new_end_time' => '12:10:00',
            'new_start_period' => 4,
            'new_end_period' => 6,
            'new_room_id' => 2,
            'substitute_teacher_id' => null,
            'reason' => 'Học bù buổi Chủ nhật tuần trước',
            'status' => 'APPROVED',
            'created_at' => $now,
            'updated_at' => $now,
        ],
        // PENDING exception must be ignored
        [
            'id' => 6,
            'schedule_exceptions_id' => Str::uuid()->toString(),
            'school_id' => 1,
            'schedule_id' => 1,
            'exception_date' => '2026-01-19',
            'exception_type' => 'CANCELLED',
            'new_date' => null,
            'new_start_time' => null,
            'new_end_time' => null,
            'new_start_period' => null,
            'new_end_period' => null,
            'new_room_id' => null,
            'substitute_teacher_id' => null,
            'reason' => 'Chưa duyệt',
            'status' => 'PENDING',
            'created_at' => $now,
            'updated_at' => $now,
        ],
    ]);

    return [
        'studentUuid' => $studentUuid,
        'teacher1Uuid' => $teacher1Uuid,
        'teacher2Uuid' => $teacher2Uuid,
        'roomA201Uuid' => $roomA201Uuid,
        'roomB202Uuid' => $roomB202Uuid,
        'class1Uuid' => $class1Uuid,
        'class2Uuid' => $class2Uuid,
        'class3Uuid' => $class3Uuid,
        'class4Uuid' => $class4Uuid,
        'class5Uuid' => $class5Uuid,
        'class6DroppedUuid' => $class6DroppedUuid,
        'excRoomUuid' => $excRoomUuid,
        'excCancelUuid' => $excCancelUuid,
        'excTeacherUuid' => $excTeacherUuid,
        'excRescheduleUuid' => $excRescheduleUuid,
        'excCrossWeekUuid' => $excCrossWeekUuid,
    ];
}

test('WeeklyScheduleController depends only on WeeklyScheduleServiceInterface', function () {
    $reflection = new ReflectionClass(WeeklyScheduleController::class);
    $params = $reflection->getConstructor()?->getParameters() ?? [];

    expect($params)->toHaveCount(1);

    $type = $params[0]->getType();
    expect($type)->toBeInstanceOf(ReflectionNamedType::class)
        ->and($type->getName())->toBe(WeeklyScheduleServiceInterface::class);
});

test('GET /api/v1/schedules/weekly enforces auth, STUDENT/LECTURER role, and query validation', function () {
    $this->getJson('/api/v1/schedules/weekly')
        ->assertStatus(401)
        ->assertJsonStructure(['message', 'requestId']);

    $admin = makeScheduleActor(userId: 1, roles: ['SCHOOL_ADMIN']);
    $this->actingAs($admin, 'api')
        ->getJson('/api/v1/schedules/weekly')
        ->assertStatus(403);

    $student = makeScheduleActor(userId: 10, roles: ['STUDENT']);
    $this->actingAs($student, 'api')
        ->getJson('/api/v1/schedules/weekly?date=12-01-2026&view=ADMIN')
        ->assertStatus(422)
        ->assertJsonValidationErrors(['date', 'view']);
});

test('GET /api/v1/schedules/weekly projects student week with ROOM_CHANGED, CANCELLED, TEACHER_CHANGED, RESCHEDULED overlays, Redis cache, and invalidation on drop', function () {
    setupWeeklyScheduleSqliteSchema();
    $ids = seedWeeklyScheduleScenario();
    $student = makeScheduleActor(userId: 10, roles: ['STUDENT'], name: 'Nguyễn Thành Tài');

    // First call: fresh DB projection (cached = false)
    $response = $this->actingAs($student, 'api')
        ->getJson('/api/v1/schedules/weekly?date=2026-01-14');

    $response->assertOk()
        ->assertJsonPath('role', 'STUDENT')
        ->assertJsonPath('ownerId', $ids['studentUuid'])
        ->assertJsonPath('timezone', 'Asia/Ho_Chi_Minh')
        ->assertJsonPath('weekStart', '2026-01-12')
        ->assertJsonPath('weekEnd', '2026-01-18')
        ->assertJsonPath('cached', false)
        ->assertJsonPath('totalSessions', 6);

    $sessions = collect($response->json('sessions'));

    // Must NOT contain DROPPED class 6
    expect($sessions->firstWhere('classId', $ids['class6DroppedUuid']))->toBeNull();

    // 1. ROOM_CHANGED on Mon 2026-01-12 -> Room B202
    $s1 = $sessions->firstWhere('classId', $ids['class1Uuid']);
    expect($s1)->not->toBeNull()
        ->and($s1['date'])->toBe('2026-01-12')
        ->and($s1['status'])->toBe('MODIFIED')
        ->and($s1['exceptionType'])->toBe('ROOM_CHANGED')
        ->and($s1['exceptionId'])->toBe($ids['excRoomUuid'])
        ->and($s1['roomId'])->toBe($ids['roomB202Uuid'])
        ->and(Str::isUuid($s1['scheduleId']))->toBeTrue();

    // 2. CANCELLED on Tue 2026-01-13
    $s2 = $sessions->firstWhere('classId', $ids['class2Uuid']);
    expect($s2)->not->toBeNull()
        ->and($s2['date'])->toBe('2026-01-13')
        ->and($s2['status'])->toBe('CANCELLED')
        ->and($s2['exceptionId'])->toBe($ids['excCancelUuid']);

    // 3. TEACHER_CHANGED on Wed 2026-01-14 -> Teacher 2
    $s3 = $sessions->firstWhere('classId', $ids['class3Uuid']);
    expect($s3)->not->toBeNull()
        ->and($s3['date'])->toBe('2026-01-14')
        ->and($s3['status'])->toBe('MODIFIED')
        ->and($s3['teacher']['id'])->toBe($ids['teacher2Uuid']);

    // 4. RESCHEDULED in-week: Thu 2026-01-15 (RESCHEDULED_FROM) + Sat 2026-01-17 (RESCHEDULED_TO)
    $s4From = $sessions->first(fn (array $s) => $s['classId'] === $ids['class4Uuid'] && $s['status'] === 'RESCHEDULED_FROM');
    $s4To = $sessions->first(fn (array $s) => $s['classId'] === $ids['class4Uuid'] && $s['status'] === 'RESCHEDULED_TO');
    expect($s4From)->not->toBeNull()->and($s4From['date'])->toBe('2026-01-15');
    expect($s4To)->not->toBeNull()
        ->and($s4To['date'])->toBe('2026-01-17')
        ->and($s4To['dayOfWeek'])->toBe(7)
        ->and($s4To['startPeriod'])->toBe(1)
        ->and($s4To['endPeriod'])->toBe(3)
        ->and($s4To['roomId'])->toBe($ids['roomB202Uuid']);

    // 5. Cross-week RESCHEDULED from Sun 2026-01-11 into Fri 2026-01-16
    $s5 = $sessions->firstWhere('classId', $ids['class5Uuid']);
    expect($s5)->not->toBeNull()
        ->and($s5['date'])->toBe('2026-01-16')
        ->and($s5['dayOfWeek'])->toBe(6)
        ->and($s5['status'])->toBe('RESCHEDULED_TO')
        ->and($s5['exceptionId'])->toBe($ids['excCrossWeekUuid']);

    // Second call hits cache (cached = true)
    $this->actingAs($student, 'api')
        ->getJson('/api/v1/schedules/weekly?date=2026-01-14')
        ->assertOk()
        ->assertJsonPath('cached', true)
        ->assertJsonPath('totalSessions', 6);

    // Dropping class 1 via Stage 2 DELETE must invalidate the student's schedule cache
    $this->actingAs($student, 'api')
        ->deleteJson('/api/v1/course-registrations/' . $ids['class1Uuid'])
        ->assertOk();

    // Third call re-projects cleanly (cached = false) and excludes dropped class 1
    $afterDrop = $this->actingAs($student, 'api')
        ->getJson('/api/v1/schedules/weekly?date=2026-01-14')
        ->assertOk()
        ->assertJsonPath('cached', false)
        ->assertJsonPath('totalSessions', 5);

    expect(collect($afterDrop->json('sessions'))->firstWhere('classId', $ids['class1Uuid']))->toBeNull();
});

test('GET /api/v1/schedules/weekly projects lecturer primary, co-teacher, and approved substitute teaching sessions', function () {
    setupWeeklyScheduleSqliteSchema();
    $ids = seedWeeklyScheduleScenario();
    $lecturer2 = makeScheduleActor(userId: 3, roles: ['LECTURER'], name: 'Trần Thị Bình');

    $response = $this->actingAs($lecturer2, 'api')
        ->getJson('/api/v1/schedules/weekly?date=2026-01-14');

    $response->assertOk()
        ->assertJsonPath('role', 'LECTURER')
        ->assertJsonPath('ownerId', $ids['teacher2Uuid'])
        ->assertJsonPath('ownerCode', 'GV002')
        ->assertJsonPath('weekStart', '2026-01-12')
        ->assertJsonPath('weekEnd', '2026-01-18')
        ->assertJsonPath('cached', false);

    $sessions = collect($response->json('sessions'));

    // 1. Co-teacher on class 1 (Mon 2026-01-12, ROOM_CHANGED -> B202)
    expect($sessions->firstWhere('classId', $ids['class1Uuid']))->not->toBeNull();

    // 2. Substitute teacher on class 3 (Wed 2026-01-14, TEACHER_CHANGED -> SUBSTITUTE)
    $sub = $sessions->firstWhere('classId', $ids['class3Uuid']);
    expect($sub)->not->toBeNull()
        ->and($sub['date'])->toBe('2026-01-14')
        ->and($sub['status'])->toBe('SUBSTITUTE')
        ->and($sub['isSubstitute'])->toBeTrue()
        ->and($sub['teacher']['id'])->toBe($ids['teacher2Uuid']);

    // 3. Primary teacher on class 4 (Thu RESCHEDULED_FROM + Sat RESCHEDULED_TO)
    expect($sessions->where('classId', $ids['class4Uuid'])->count())->toBe(2);

    // Second call hits lecturer cache
    $this->actingAs($lecturer2, 'api')
        ->getJson('/api/v1/schedules/weekly?date=2026-01-14')
        ->assertOk()
        ->assertJsonPath('cached', true);
});
