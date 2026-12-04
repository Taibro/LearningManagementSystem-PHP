<?php

use App\Http\Controllers\Academic\CourseRegistrationController;
use App\Models\AuditLog;
use App\Models\Enrollment;
use App\Models\TuitionInvoice;
use App\Models\User;
use App\Services\Contracts\ClassSlotStoreInterface;
use App\Services\Contracts\CourseRegistrationServiceInterface;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

function setupCourseRegistrationSqliteSchema(): void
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

function makeStudentActorForReg(int $userId = 10, int $schoolId = 1, array $roles = ['STUDENT']): User
{
    $user = new User;
    $user->id = $userId;
    $user->school_id = $schoolId;
    $user->full_name = 'Nguyễn Thành Tài';
    $user->email = 'sv1@huit.edu.vn';
    $user->is_active = true;
    $user->setAttribute('jwt_role', $roles[0] ?? 'STUDENT');
    $user->setAttribute('jwt_roles', $roles);
    $user->setAttribute('jwt_school_id', $schoolId);

    return $user;
}

/**
 * @return array<string, string>
 */
function seedCourseRegistrationBaseline(): array
{
    $now = now()->toDateTimeString();

    $semesterOldUuid = Str::uuid()->toString();
    $semesterUuid = Str::uuid()->toString();
    $student1Uuid = Str::uuid()->toString();
    $student2Uuid = Str::uuid()->toString();
    $classWebUuid = Str::uuid()->toString();
    $classConflictUuid = Str::uuid()->toString();
    $classFullUuid = Str::uuid()->toString();
    $classHeavyCreditsUuid = Str::uuid()->toString();
    $classRetakeTargetUuid = Str::uuid()->toString();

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
        'school_branches_id' => Str::uuid()->toString(),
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
        [
            'id' => 1,
            'semesters_id' => $semesterOldUuid,
            'school_id' => 1,
            'academic_year_id' => 1,
            'code' => 'HK1_2526',
            'name' => 'Học kỳ 1 (2025-2026)',
            'start_date' => '2025-09-01',
            'end_date' => '2025-12-31',
            'is_current' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ],
        [
            'id' => 2,
            'semesters_id' => $semesterUuid,
            'school_id' => 1,
            'academic_year_id' => 1,
            'code' => 'HK2_2526',
            'name' => 'Học kỳ 2 (2025-2026)',
            'start_date' => '2026-01-05',
            'end_date' => '2026-06-30',
            'is_current' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ],
    ]);

    DB::table('users')->insert([
        [
            'id' => 2,
            'users_id' => Str::uuid()->toString(),
            'school_id' => 1,
            'email' => 'gv1@huit.edu.vn',
            'full_name' => 'Nguyễn Văn An',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ],
        [
            'id' => 10,
            'users_id' => Str::uuid()->toString(),
            'school_id' => 1,
            'email' => 'sv1@huit.edu.vn',
            'full_name' => 'Nguyễn Thành Tài',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ],
        [
            'id' => 11,
            'users_id' => Str::uuid()->toString(),
            'school_id' => 1,
            'email' => 'sv2@huit.edu.vn',
            'full_name' => 'Trần Minh Quân',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ],
    ]);

    DB::table('teachers')->insert([
        'id' => 1,
        'teachers_id' => Str::uuid()->toString(),
        'school_id' => 1,
        'user_id' => 2,
        'department_id' => 1,
        'teacher_code' => 'GV001',
        'status' => 'ACTIVE',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    DB::table('students')->insert([
        [
            'id' => 1,
            'students_id' => $student1Uuid,
            'school_id' => 1,
            'user_id' => 10,
            'department_id' => 1,
            'student_code' => '2001230773',
            'enrollment_status' => 'ENROLLED',
            'created_at' => $now,
            'updated_at' => $now,
        ],
        [
            'id' => 2,
            'students_id' => $student2Uuid,
            'school_id' => 1,
            'user_id' => 11,
            'department_id' => 1,
            'student_code' => '2001230774',
            'enrollment_status' => 'ENROLLED',
            'created_at' => $now,
            'updated_at' => $now,
        ],
    ]);

    DB::table('courses')->insert([
        [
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
        ],
        [
            'id' => 2,
            'courses_id' => Str::uuid()->toString(),
            'school_id' => 1,
            'department_id' => 1,
            'code' => 'IT002',
            'name' => 'Cơ sở dữ liệu',
            'credits' => 3,
            'total_periods' => 45,
            'theory_periods' => 30,
            'practice_periods' => 15,
            'price_per_credit' => 500000,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ],
        [
            'id' => 3,
            'courses_id' => Str::uuid()->toString(),
            'school_id' => 1,
            'department_id' => 1,
            'code' => 'IT003',
            'name' => 'Mạng máy tính',
            'credits' => 3,
            'total_periods' => 45,
            'theory_periods' => 45,
            'practice_periods' => 0,
            'price_per_credit' => 500000,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ],
        [
            'id' => 4,
            'courses_id' => Str::uuid()->toString(),
            'school_id' => 1,
            'department_id' => 1,
            'code' => 'IT004',
            'name' => 'Đồ án chuyên ngành',
            'credits' => 24,
            'total_periods' => 120,
            'theory_periods' => 120,
            'practice_periods' => 0,
            'price_per_credit' => 500000,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ],
        [
            'id' => 5,
            'courses_id' => Str::uuid()->toString(),
            'school_id' => 1,
            'department_id' => 1,
            'code' => 'IT005',
            'name' => 'Cấu trúc dữ liệu',
            'credits' => 4,
            'total_periods' => 60,
            'theory_periods' => 60,
            'practice_periods' => 0,
            'price_per_credit' => 500000,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ],
    ]);

    DB::table('rooms')->insert([
        [
            'id' => 1,
            'rooms_id' => Str::uuid()->toString(),
            'school_id' => 1,
            'branch_id' => 1,
            'code' => 'A201',
            'name' => 'Phòng A201',
            'capacity' => 60,
            'room_type' => 'LECTURE',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ],
        [
            'id' => 2,
            'rooms_id' => Str::uuid()->toString(),
            'school_id' => 1,
            'branch_id' => 1,
            'code' => 'A202',
            'name' => 'Phòng A202',
            'capacity' => 60,
            'room_type' => 'LECTURE',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ],
    ]);

    DB::table('classes')->insert([
        [
            'id' => 1,
            'classes_id' => $classWebUuid,
            'school_id' => 1,
            'semester_id' => 2,
            'course_id' => 1,
            'teacher_id' => 1,
            'code' => 'WEB_01',
            'name' => 'Lập trình Web - Nhóm 01',
            'max_students' => 2,
            'status' => 'UPCOMING',
            'created_at' => $now,
            'updated_at' => $now,
        ],
        [
            'id' => 2,
            'classes_id' => $classConflictUuid,
            'school_id' => 1,
            'semester_id' => 2,
            'course_id' => 2,
            'teacher_id' => 1,
            'code' => 'DB_CONFLICT',
            'name' => 'Cơ sở dữ liệu - Trùng lịch Thứ 2',
            'max_students' => 2,
            'status' => 'UPCOMING',
            'created_at' => $now,
            'updated_at' => $now,
        ],
        [
            'id' => 3,
            'classes_id' => $classFullUuid,
            'school_id' => 1,
            'semester_id' => 2,
            'course_id' => 3,
            'teacher_id' => 1,
            'code' => 'NET_FULL',
            'name' => 'Mạng máy tính - Đã đầy',
            'max_students' => 1,
            'status' => 'UPCOMING',
            'created_at' => $now,
            'updated_at' => $now,
        ],
        [
            'id' => 4,
            'classes_id' => $classHeavyCreditsUuid,
            'school_id' => 1,
            'semester_id' => 2,
            'course_id' => 4,
            'teacher_id' => 1,
            'code' => 'CAPSTONE_24',
            'name' => 'Đồ án chuyên ngành',
            'max_students' => 5,
            'status' => 'UPCOMING',
            'created_at' => $now,
            'updated_at' => $now,
        ],
        [
            'id' => 5,
            'classes_id' => Str::uuid()->toString(),
            'school_id' => 1,
            'semester_id' => 1,
            'course_id' => 5,
            'teacher_id' => 1,
            'code' => 'DSA_OLD_HK1',
            'name' => 'Cấu trúc dữ liệu HK1',
            'max_students' => 30,
            'status' => 'COMPLETED',
            'created_at' => $now,
            'updated_at' => $now,
        ],
        [
            'id' => 6,
            'classes_id' => $classRetakeTargetUuid,
            'school_id' => 1,
            'semester_id' => 2,
            'course_id' => 5,
            'teacher_id' => 1,
            'code' => 'DSA_RETAKE',
            'name' => 'Cấu trúc dữ liệu - HK2',
            'max_students' => 10,
            'status' => 'UPCOMING',
            'created_at' => $now,
            'updated_at' => $now,
        ],
    ]);

    DB::table('schedules')->insert([
        [
            'id' => 1,
            'schedules_id' => Str::uuid()->toString(),
            'school_id' => 1,
            'class_id' => 1,
            'room_id' => 1,
            'day_of_week' => 2,
            'start_period' => 1,
            'end_period' => 3,
            'start_time' => '07:00:00',
            'end_time' => '09:30:00',
            'effective_from' => '2026-01-12',
            'effective_to' => '2026-04-30',
            'session_type' => 'THEORY',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ],
        [
            'id' => 2,
            'schedules_id' => Str::uuid()->toString(),
            'school_id' => 1,
            'class_id' => 2,
            'room_id' => 2,
            'day_of_week' => 2,
            'start_period' => 2,
            'end_period' => 4,
            'start_time' => '07:50:00',
            'end_time' => '10:30:00',
            'effective_from' => '2026-01-12',
            'effective_to' => '2026-04-30',
            'session_type' => 'THEORY',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ],
        [
            'id' => 3,
            'schedules_id' => Str::uuid()->toString(),
            'school_id' => 1,
            'class_id' => 4,
            'room_id' => 1,
            'day_of_week' => 4,
            'start_period' => 7,
            'end_period' => 9,
            'start_time' => '12:30:00',
            'end_time' => '15:00:00',
            'effective_from' => '2026-01-12',
            'effective_to' => '2026-04-30',
            'session_type' => 'THEORY',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ],
        [
            'id' => 4,
            'schedules_id' => Str::uuid()->toString(),
            'school_id' => 1,
            'class_id' => 6,
            'room_id' => 2,
            'day_of_week' => 6,
            'start_period' => 1,
            'end_period' => 3,
            'start_time' => '07:00:00',
            'end_time' => '09:30:00',
            'effective_from' => '2026-01-12',
            'effective_to' => '2026-04-30',
            'session_type' => 'THEORY',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ],
    ]);

    // Pre-fill class 3 (max_students = 1) with student 2 so it is sold out
    // Also record student 1 failed course 5 in HK1 so RETAKE eligibility works
    DB::table('enrollments')->insert([
        [
            'enrollments_id' => Str::uuid()->toString(),
            'school_id' => 1,
            'class_id' => 3,
            'student_id' => 2,
            'enrolled_at' => $now,
            'status' => 'ENROLLED',
            'enrollment_type' => 'NORMAL',
            'is_passed' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ],
        [
            'enrollments_id' => Str::uuid()->toString(),
            'school_id' => 1,
            'class_id' => 5,
            'student_id' => 1,
            'enrolled_at' => $now,
            'status' => 'COMPLETED',
            'enrollment_type' => 'NORMAL',
            'is_passed' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ],
    ]);

    return [
        'semesterUuid' => $semesterUuid,
        'student1Uuid' => $student1Uuid,
        'student2Uuid' => $student2Uuid,
        'classWebUuid' => $classWebUuid,
        'classConflictUuid' => $classConflictUuid,
        'classFullUuid' => $classFullUuid,
        'classHeavyCreditsUuid' => $classHeavyCreditsUuid,
        'classRetakeTargetUuid' => $classRetakeTargetUuid,
    ];
}

test('CourseRegistrationController depends only on CourseRegistrationServiceInterface', function () {
    $reflection = new ReflectionClass(CourseRegistrationController::class);
    $params = $reflection->getConstructor()?->getParameters() ?? [];

    expect($params)->toHaveCount(1);

    $type = $params[0]->getType();
    expect($type)->toBeInstanceOf(ReflectionNamedType::class)
        ->and($type->getName())->toBe(CourseRegistrationServiceInterface::class);
});

test('Course registration endpoints require authentication and STUDENT role', function () {
    $this->getJson('/api/v1/course-registrations?semesterId=' . Str::uuid()->toString())->assertStatus(401);
    $this->postJson('/api/v1/course-registrations', [])->assertStatus(401);
    $this->deleteJson('/api/v1/course-registrations/' . Str::uuid()->toString())->assertStatus(401);

    $admin = makeStudentActorForReg(userId: 1, schoolId: 1, roles: ['SCHOOL_ADMIN']);
    $this->actingAs($admin, 'api')
        ->postJson('/api/v1/course-registrations', ['classId' => Str::uuid()->toString()])
        ->assertStatus(403)
        ->assertJson(['message' => 'Bạn không có quyền truy cập tài nguyên này.']);
});

test('GET /api/v1/course-registrations returns open classes with UUIDs, live slots, and eligibility status', function () {
    setupCourseRegistrationSqliteSchema();
    $ids = seedCourseRegistrationBaseline();
    $studentUser = makeStudentActorForReg(userId: 10);

    $this->artisan('lms:sync-class-slots')->assertExitCode(0);

    $response = $this->actingAs($studentUser, 'api')
        ->getJson('/api/v1/course-registrations?semesterId=' . $ids['semesterUuid'] . '&type=NORMAL');

    $response->assertOk()
        ->assertJsonPath('semester.id', $ids['semesterUuid'])
        ->assertJsonPath('enrollmentType', 'NORMAL')
        ->assertJsonPath('currentCredits', 0)
        ->assertJsonPath('maxCredits', 25)
        ->assertJsonCount(5, 'classes');

    $classes = collect($response->json('classes'));
    $web = $classes->firstWhere('id', $ids['classWebUuid']);
    $full = $classes->firstWhere('id', $ids['classFullUuid']);

    expect($web)->not->toBeNull()
        ->and($web['availableSlots'])->toBe(2)
        ->and($web['canEnroll'])->toBeTrue();

    expect($full)->not->toBeNull()
        ->and($full['availableSlots'])->toBe(0)
        ->and($full['canEnroll'])->toBeFalse();
});

test('POST /api/v1/course-registrations reserves Redis slot, locks DB row, creates enrollment + tuition invoice + audit log with UUIDs', function () {
    setupCourseRegistrationSqliteSchema();
    $ids = seedCourseRegistrationBaseline();
    $studentUser = makeStudentActorForReg(userId: 10);
    $slotStore = app(ClassSlotStoreInterface::class);

    $this->artisan('lms:sync-class-slots')->assertExitCode(0);
    expect($slotStore->getAvailableSlots($ids['classWebUuid']))->toBe(2);

    $response = $this->actingAs($studentUser, 'api')
        ->postJson('/api/v1/course-registrations', [
            'classId' => $ids['classWebUuid'],
            'enrollmentType' => 'NORMAL',
        ]);

    $response->assertStatus(201)
        ->assertJsonPath('classId', $ids['classWebUuid'])
        ->assertJsonPath('classCode', 'WEB_01')
        ->assertJsonPath('status', 'ENROLLED')
        ->assertJsonPath('enrollmentType', 'NORMAL')
        ->assertJsonPath('remainingSlots', 1)
        ->assertJsonPath('tuitionInvoice.totalCredits', 3)
        ->assertJsonPath('tuitionInvoice.totalAmount', 1500000)
        ->assertJsonPath('tuitionInvoice.status', 'UNPAID');

    expect(Str::isUuid($response->json('enrollmentId')))->toBeTrue()
        ->and(Str::isUuid($response->json('tuitionInvoice.id')))->toBeTrue()
        ->and($slotStore->getAvailableSlots($ids['classWebUuid']))->toBe(1)
        ->and(Enrollment::query()->where('status', 'ENROLLED')->where('class_id', 1)->count())->toBe(1)
        ->and(TuitionInvoice::query()->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'CLASS_ENROLLED')->count())->toBe(1);

    // Duplicate registration rejected by Redis Lua (-2)
    $this->actingAs($studentUser, 'api')
        ->postJson('/api/v1/course-registrations', [
            'classId' => $ids['classWebUuid'],
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['classId']);

    expect($slotStore->getAvailableSlots($ids['classWebUuid']))->toBe(1);
});

test('POST /api/v1/course-registrations rejects sold-out class at Layer 1 and compensates Redis slot if Layer 2 fails on schedule overlap or credit cap', function () {
    setupCourseRegistrationSqliteSchema();
    $ids = seedCourseRegistrationBaseline();
    $studentUser = makeStudentActorForReg(userId: 10);
    $slotStore = app(ClassSlotStoreInterface::class);

    $this->artisan('lms:sync-class-slots')->assertExitCode(0);

    // 1. Sold-out class rejected immediately at Layer 1 (-1)
    $this->actingAs($studentUser, 'api')
        ->postJson('/api/v1/course-registrations', [
            'classId' => $ids['classFullUuid'],
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['classId']);
    expect($slotStore->getAvailableSlots($ids['classFullUuid']))->toBe(0);

    // 2. Enroll in WEB_01 (3 credits, Day 2 periods 1-3)
    $this->actingAs($studentUser, 'api')
        ->postJson('/api/v1/course-registrations', [
            'classId' => $ids['classWebUuid'],
        ])
        ->assertStatus(201);

    // 3. Try DB_CONFLICT (Day 2 periods 2-4): Redis reserves 2 -> 1, Layer 2 detects 2D schedule overlap -> rolls back DB & compensates Redis back to 2!
    expect($slotStore->getAvailableSlots($ids['classConflictUuid']))->toBe(2);
    $this->actingAs($studentUser, 'api')
        ->postJson('/api/v1/course-registrations', [
            'classId' => $ids['classConflictUuid'],
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['classId']);
    expect($slotStore->getAvailableSlots($ids['classConflictUuid']))->toBe(2);

    // 4. Try CAPSTONE_24 (3 + 24 = 27 > 25 credits): Layer 2 rejects & compensates Redis slots back to 5!
    expect($slotStore->getAvailableSlots($ids['classHeavyCreditsUuid']))->toBe(5);
    $this->actingAs($studentUser, 'api')
        ->postJson('/api/v1/course-registrations', [
            'classId' => $ids['classHeavyCreditsUuid'],
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['classId']);
    expect($slotStore->getAvailableSlots($ids['classHeavyCreditsUuid']))->toBe(5);
});

test('POST /api/v1/course-registrations returns 409 Conflict when student distributed lock is already held', function () {
    setupCourseRegistrationSqliteSchema();
    $ids = seedCourseRegistrationBaseline();
    $studentUser = makeStudentActorForReg(userId: 10);
    $slotStore = app(ClassSlotStoreInterface::class);

    $this->artisan('lms:sync-class-slots')->assertExitCode(0);

    $heldToken = $slotStore->acquireStudentLock($ids['student1Uuid'], 10);
    expect($heldToken)->not->toBeNull();

    $this->actingAs($studentUser, 'api')
        ->postJson('/api/v1/course-registrations', [
            'classId' => $ids['classWebUuid'],
        ])
        ->assertStatus(409);

    $slotStore->releaseStudentLock($ids['student1Uuid'], (string) $heldToken);
});

test('DELETE /api/v1/course-registrations/{classId} drops enrollment, recalculates invoice, releases Redis slot, and allows re-registration', function () {
    setupCourseRegistrationSqliteSchema();
    $ids = seedCourseRegistrationBaseline();
    $studentUser = makeStudentActorForReg(userId: 10);
    $slotStore = app(ClassSlotStoreInterface::class);

    // Enroll first (tests lazy hydration when slot store was not pre-synced!)
    $this->actingAs($studentUser, 'api')
        ->postJson('/api/v1/course-registrations', [
            'classId' => $ids['classWebUuid'],
        ])
        ->assertStatus(201);
    expect($slotStore->getAvailableSlots($ids['classWebUuid']))->toBe(1);

    // Cancel enrollment
    $dropResponse = $this->actingAs($studentUser, 'api')
        ->deleteJson('/api/v1/course-registrations/' . $ids['classWebUuid']);

    $dropResponse->assertOk()
        ->assertJsonPath('classId', $ids['classWebUuid'])
        ->assertJsonPath('status', 'DROPPED')
        ->assertJsonPath('remainingSlots', 2)
        ->assertJsonPath('tuitionInvoice.totalCredits', 0)
        ->assertJsonPath('tuitionInvoice.totalAmount', 0)
        ->assertJsonPath('tuitionInvoice.status', 'CANCELLED');

    expect($slotStore->getAvailableSlots($ids['classWebUuid']))->toBe(2)
        ->and(AuditLog::query()->where('action', 'CLASS_DROPPED')->count())->toBe(1);

    // Re-enroll into the same class restores existing DROPPED row cleanly without unique key error
    $this->actingAs($studentUser, 'api')
        ->postJson('/api/v1/course-registrations', [
            'classId' => $ids['classWebUuid'],
            'enrollmentType' => 'NORMAL',
        ])
        ->assertStatus(201)
        ->assertJsonPath('remainingSlots', 1)
        ->assertJsonPath('tuitionInvoice.status', 'UNPAID');

    expect(Enrollment::query()->where('class_id', 1)->where('student_id', 1)->count())->toBe(1);
});

test('POST /api/v1/course-registrations enforces RETAKE and IMPROVE history rules', function () {
    setupCourseRegistrationSqliteSchema();
    $ids = seedCourseRegistrationBaseline();
    $studentUser = makeStudentActorForReg(userId: 10);

    // Student 1 failed course 5 in HK1 -> IMPROVE fails, RETAKE succeeds
    $this->actingAs($studentUser, 'api')
        ->postJson('/api/v1/course-registrations', [
            'classId' => $ids['classRetakeTargetUuid'],
            'enrollmentType' => 'IMPROVE',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['classId']);

    $this->actingAs($studentUser, 'api')
        ->postJson('/api/v1/course-registrations', [
            'classId' => $ids['classRetakeTargetUuid'],
            'enrollmentType' => 'RETAKE',
        ])
        ->assertStatus(201)
        ->assertJsonPath('enrollmentType', 'RETAKE');
});
