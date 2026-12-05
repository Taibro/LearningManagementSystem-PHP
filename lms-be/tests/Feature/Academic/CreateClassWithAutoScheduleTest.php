<?php

use App\Http\Controllers\Academic\CourseClassController;
use App\Models\AuditLog;
use App\Models\ClassTeacher;
use App\Models\CourseClass;
use App\Models\Notification;
use App\Models\Schedule;
use App\Models\User;
use App\Services\Contracts\AcademicClassServiceInterface;
use App\Services\Contracts\ClassSlotStoreInterface;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

function setupAcademicSqliteSchema(): void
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
        $table->string('specialization')->nullable();
        $table->string('qualification')->nullable();
        $table->date('hire_date')->nullable();
        $table->string('status')->default('ACTIVE');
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
        $table->decimal('price_per_credit', 12, 2)->default(0);
        $table->text('description')->nullable();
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
        $table->text('notes')->nullable();
        $table->integer('created_by')->nullable();
        $table->integer('updated_by')->nullable();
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
        $table->text('notes')->nullable();
        $table->boolean('is_active')->default(true);
        $table->integer('created_by')->nullable();
        $table->integer('updated_by')->nullable();
        $table->timestamps();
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

    $schema->create('notifications', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('notifications_id')->unique();
        $table->integer('school_id');
        $table->integer('recipient_user_id');
        $table->string('title');
        $table->text('message');
        $table->string('notification_type');
        $table->string('reference_type')->nullable();
        $table->integer('reference_id')->nullable();
        $table->boolean('is_read')->default(false);
        $table->timestamp('read_at')->nullable();
        $table->integer('created_by')->nullable();
        $table->integer('updated_by')->nullable();
        $table->timestamps();
    });
}

function makeAcademicActor(int $id = 1, int $schoolId = 1, array $roles = ['SCHOOL_ADMIN']): User
{
    $user = new User;
    $user->id = $id;
    $user->school_id = $schoolId;
    $user->full_name = 'Quản Trị HUIT';
    $user->email = 'admin@huit.edu.vn';
    $user->is_active = true;
    $user->setAttribute('jwt_role', $roles[0] ?? 'SCHOOL_ADMIN');
    $user->setAttribute('jwt_roles', $roles);
    $user->setAttribute('jwt_school_id', $schoolId);

    return $user;
}

/**
 * @return array<string, string>
 */
function seedAcademicBaseline(): array
{
    $now = now()->toDateTimeString();

    $schoolUuid = Str::uuid()->toString();
    $branch1Uuid = Str::uuid()->toString();
    $branch2Uuid = Str::uuid()->toString();
    $deptUuid = Str::uuid()->toString();
    $yearUuid = Str::uuid()->toString();
    $semesterUuid = Str::uuid()->toString();
    $courseUuid = Str::uuid()->toString();
    $teacher1Uuid = Str::uuid()->toString();
    $teacher2Uuid = Str::uuid()->toString();
    $teacher3Uuid = Str::uuid()->toString();
    $roomLectureSmallUuid = Str::uuid()->toString();
    $roomLectureLargeUuid = Str::uuid()->toString();
    $roomLabUuid = Str::uuid()->toString();

    DB::table('schools')->insert([
        'id' => 1,
        'school_id' => $schoolUuid,
        'code' => 'HUIT',
        'name' => 'HUIT',
        'is_active' => true,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    DB::table('school_branches')->insert([
        [
            'id' => 1,
            'school_branches_id' => $branch1Uuid,
            'school_id' => 1,
            'code' => 'CS1',
            'name' => '140 Lê Trọng Tấn',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ],
        [
            'id' => 2,
            'school_branches_id' => $branch2Uuid,
            'school_id' => 1,
            'code' => 'CS2',
            'name' => 'Cơ sở 2',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ],
    ]);

    DB::table('departments')->insert([
        'id' => 1,
        'departments_id' => $deptUuid,
        'school_id' => 1,
        'code' => 'FIT',
        'name' => 'Khoa CNTT',
        'is_active' => true,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    DB::table('academic_years')->insert([
        'id' => 1,
        'academic_years_id' => $yearUuid,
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
    ]);

    DB::table('users')->insert([
        [
            'id' => 1,
            'users_id' => Str::uuid()->toString(),
            'school_id' => 1,
            'email' => 'admin@huit.edu.vn',
            'full_name' => 'Quản Trị HUIT',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ],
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
            'id' => 3,
            'users_id' => Str::uuid()->toString(),
            'school_id' => 1,
            'email' => 'gv2@huit.edu.vn',
            'full_name' => 'Trần Thị Bình',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ],
        [
            'id' => 4,
            'users_id' => Str::uuid()->toString(),
            'school_id' => 1,
            'email' => 'gv3@huit.edu.vn',
            'full_name' => 'Lê Hoàng Cường',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ],
    ]);

    DB::table('teachers')->insert([
        [
            'id' => 1,
            'teachers_id' => $teacher1Uuid,
            'school_id' => 1,
            'user_id' => 2,
            'department_id' => 1,
            'teacher_code' => 'GV001',
            'specialization' => 'Lập trình Web Laravel',
            'qualification' => 'Thạc sĩ',
            'hire_date' => '2020-09-01',
            'status' => 'ACTIVE',
            'created_at' => $now,
            'updated_at' => $now,
        ],
        [
            'id' => 2,
            'teachers_id' => $teacher2Uuid,
            'school_id' => 1,
            'user_id' => 3,
            'department_id' => 1,
            'teacher_code' => 'GV002',
            'specialization' => 'Cơ sở dữ liệu',
            'qualification' => 'Thạc sĩ',
            'hire_date' => '2021-09-01',
            'status' => 'ACTIVE',
            'created_at' => $now,
            'updated_at' => $now,
        ],
        [
            'id' => 3,
            'teachers_id' => $teacher3Uuid,
            'school_id' => 1,
            'user_id' => 4,
            'department_id' => 1,
            'teacher_code' => 'GV003',
            'specialization' => 'Lập trình Web Laravel',
            'qualification' => 'Tiến sĩ',
            'hire_date' => '2018-09-01',
            'status' => 'ACTIVE',
            'created_at' => $now,
            'updated_at' => $now,
        ],
    ]);

    DB::table('courses')->insert([
        'id' => 1,
        'courses_id' => $courseUuid,
        'school_id' => 1,
        'department_id' => 1,
        'code' => 'IT001',
        'name' => 'Lập trình Web nâng cao',
        'credits' => 3,
        'total_periods' => 45,
        'theory_periods' => 30,
        'practice_periods' => 15,
        'price_per_credit' => 500000,
        'description' => 'Xây dựng ứng dụng Web Laravel RESTful API',
        'is_active' => true,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    DB::table('rooms')->insert([
        [
            'id' => 1,
            'rooms_id' => $roomLectureSmallUuid,
            'school_id' => 1,
            'branch_id' => 1,
            'code' => 'A201',
            'name' => 'Phòng Lý Thuyết A201',
            'capacity' => 65,
            'room_type' => 'LECTURE',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ],
        [
            'id' => 2,
            'rooms_id' => $roomLectureLargeUuid,
            'school_id' => 1,
            'branch_id' => 2,
            'code' => 'B101',
            'name' => 'Giảng đường B101',
            'capacity' => 120,
            'room_type' => 'HALL',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ],
        [
            'id' => 3,
            'rooms_id' => $roomLabUuid,
            'school_id' => 1,
            'branch_id' => 1,
            'code' => 'LAB01',
            'name' => 'Phòng Thực Hành LAB01',
            'capacity' => 60,
            'room_type' => 'LAB',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ],
    ]);

    return [
        'schoolUuid' => $schoolUuid,
        'branch1Uuid' => $branch1Uuid,
        'branch2Uuid' => $branch2Uuid,
        'semesterUuid' => $semesterUuid,
        'courseUuid' => $courseUuid,
        'teacher1Uuid' => $teacher1Uuid,
        'teacher2Uuid' => $teacher2Uuid,
        'teacher3Uuid' => $teacher3Uuid,
        'roomA201Uuid' => $roomLectureSmallUuid,
        'roomB101Uuid' => $roomLectureLargeUuid,
        'roomLab01Uuid' => $roomLabUuid,
    ];
}

test('CourseClassController depends only on AcademicClassServiceInterface', function () {
    $reflection = new ReflectionClass(CourseClassController::class);
    $params = $reflection->getConstructor()?->getParameters() ?? [];

    expect($params)->toHaveCount(1);

    $type = $params[0]->getType();
    expect($type)->toBeInstanceOf(ReflectionNamedType::class)
        ->and($type->getName())->toBe(AcademicClassServiceInterface::class);
});

test('POST /api/v1/classes enforces authentication and SCHOOL_ADMIN/SAAS_ADMIN role', function () {
    $this->postJson('/api/v1/classes', [])
        ->assertStatus(401)
        ->assertJsonStructure(['message', 'requestId']);

    $lecturer = makeAcademicActor(id: 2, schoolId: 1, roles: ['LECTURER']);
    $this->actingAs($lecturer, 'api')
        ->postJson('/api/v1/classes', [])
        ->assertStatus(403)
        ->assertJson(['message' => 'Bạn không có quyền truy cập tài nguyên này.']);

    $student = makeAcademicActor(id: 5, schoolId: 1, roles: ['STUDENT']);
    $this->actingAs($student, 'api')
        ->postJson('/api/v1/classes', [])
        ->assertStatus(403);
});

test('POST /api/v1/classes validates UUID identifiers and missing effectiveFrom when autoSchedule is enabled', function () {
    $admin = makeAcademicActor();

    $this->actingAs($admin, 'api')
        ->postJson('/api/v1/classes', [
            'semesterId' => '1',
            'courseId' => '2',
            'teacherId' => 'not-a-uuid',
            'preferredBranchId' => '99',
            'code' => '14DHTH01',
            'maxStudents' => 60,
            'autoSchedule' => true,
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['semesterId', 'courseId', 'teacherId', 'preferredBranchId']);

    $this->actingAs($admin, 'api')
        ->postJson('/api/v1/classes', [
            'semesterId' => Str::uuid()->toString(),
            'courseId' => Str::uuid()->toString(),
            'code' => '14DHTH01',
            'maxStudents' => 60,
            'autoSchedule' => true,
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['effectiveFrom']);
});

test('POST /api/v1/classes creates class with manual teacher UUID, generates THEORY and PRACTICE schedules, and returns UUID-only payload', function () {
    setupAcademicSqliteSchema();
    $ids = seedAcademicBaseline();
    $admin = makeAcademicActor();

    $response = $this->actingAs($admin, 'api')
        ->postJson('/api/v1/classes', [
            'semesterId' => $ids['semesterUuid'],
            'courseId' => $ids['courseUuid'],
            'code' => '14dhth01_n01',
            'name' => 'Lập trình Web - Nhóm 01',
            'maxStudents' => 60,
            'teacherId' => $ids['teacher1Uuid'],
            'autoSchedule' => true,
            'preferredBranchId' => $ids['branch1Uuid'],
            'sessionsPerWeek' => 1,
            'periodsPerSession' => 3,
            'effectiveFrom' => '2026-01-12',
            'notes' => 'Lớp chuẩn',
        ]);

    $response->assertStatus(201)
        ->assertJsonPath('code', '14DHTH01_N01')
        ->assertJsonPath('status', 'UPCOMING')
        ->assertJsonPath('maxStudents', 60)
        ->assertJsonPath('availableSlots', 60)
        ->assertJsonPath('semester.id', $ids['semesterUuid'])
        ->assertJsonPath('course.id', $ids['courseUuid'])
        ->assertJsonPath('teacher.id', $ids['teacher1Uuid'])
        ->assertJsonPath('teacher.assignmentMode', 'MANUAL')
        ->assertJsonPath('teacher.score', null)
        ->assertJsonCount(2, 'schedules');

    $data = $response->json();
    expect(Str::isUuid($data['id']))->toBeTrue();

    // Theory = 30 periods => 10 weeks => 2026-01-12 + 69 days = 2026-03-22
    // Practice = 15 periods => 5 weeks => 2026-01-12 + 34 days = 2026-02-15
    $schedules = collect($data['schedules']);
    $theory = $schedules->firstWhere('sessionType', 'THEORY');
    $practice = $schedules->firstWhere('sessionType', 'PRACTICE');

    expect($theory)->not->toBeNull()
        ->and(Str::isUuid($theory['id']))->toBeTrue()
        ->and($theory['roomId'])->toBe($ids['roomA201Uuid'])
        ->and($theory['branchId'])->toBe($ids['branch1Uuid'])
        ->and($theory['effectiveTo'])->toBe('2026-03-22');

    expect($practice)->not->toBeNull()
        ->and(Str::isUuid($practice['id']))->toBeTrue()
        ->and($practice['roomId'])->toBe($ids['roomLab01Uuid'])
        ->and($practice['branchId'])->toBe($ids['branch1Uuid'])
        ->and($practice['effectiveTo'])->toBe('2026-02-15')
        ->and($practice['dayOfWeek'])->not->toBe($theory['dayOfWeek']);

    expect(CourseClass::query()->count())->toBe(1)
        ->and(ClassTeacher::query()->count())->toBe(1)
        ->and(Schedule::query()->count())->toBe(2)
        ->and(AuditLog::query()->where('action', 'CLASS_CREATED')->count())->toBe(1)
        ->and(Notification::query()->where('notification_type', 'GENERAL')->where('recipient_user_id', 2)->count())->toBe(1)
        ->and(app(ClassSlotStoreInterface::class)->getAvailableSlots($data['id']))->toBe(60);

    // Duplicate code check
    $this->actingAs($admin, 'api')
        ->postJson('/api/v1/classes', [
            'semesterId' => $ids['semesterUuid'],
            'courseId' => $ids['courseUuid'],
            'code' => '14DHTH01_N01',
            'maxStudents' => 60,
            'teacherId' => $ids['teacher1Uuid'],
            'autoSchedule' => false,
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['code']);
});

test('POST /api/v1/classes auto-assigns highest-scoring non-overloaded teacher and skips conflicting room slots', function () {
    setupAcademicSqliteSchema();
    $ids = seedAcademicBaseline();
    $now = now()->toDateTimeString();

    // Teacher 3 is overloaded (240 + 45 > 270) -> excluded despite matching specialization
    DB::table('classes')->insert([
        'id' => 99,
        'classes_id' => Str::uuid()->toString(),
        'school_id' => 1,
        'semester_id' => 1,
        'course_id' => 1,
        'teacher_id' => 3,
        'code' => 'EXISTING_LOAD',
        'name' => 'Existing Load',
        'max_students' => 50,
        'status' => 'ONGOING',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    DB::table('class_teacher')->insert([
        'id' => 99,
        'class_teacher_id' => Str::uuid()->toString(),
        'school_id' => 1,
        'class_id' => 99,
        'teacher_id' => 3,
        'role' => 'MAIN',
        'assigned_periods' => 240,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    // Room A201 is already occupied on Day 2, periods 1-3 during overlapping dates
    DB::table('schedules')->insert([
        'id' => 99,
        'schedules_id' => Str::uuid()->toString(),
        'school_id' => 1,
        'class_id' => 99,
        'room_id' => 1,
        'day_of_week' => 2,
        'start_period' => 1,
        'end_period' => 3,
        'start_time' => '07:00:00',
        'end_time' => '09:30:00',
        'effective_from' => '2026-01-05',
        'effective_to' => '2026-04-30',
        'session_type' => 'THEORY',
        'is_active' => true,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $admin = makeAcademicActor();

    $response = $this->actingAs($admin, 'api')
        ->postJson('/api/v1/classes', [
            'semesterId' => $ids['semesterUuid'],
            'courseId' => $ids['courseUuid'],
            'code' => '14DHTH02_AUTO',
            'maxStudents' => 60,
            'teacherId' => null,
            'autoSchedule' => true,
            'preferredBranchId' => $ids['branch1Uuid'],
            'sessionsPerWeek' => 1,
            'periodsPerSession' => 3,
            'effectiveFrom' => '2026-01-12',
        ]);

    // Teacher 1 has spec match ("Lập trình Web Laravel") + 0 load => score 0.8 > Teacher 2 (0.5)
    $response->assertStatus(201)
        ->assertJsonPath('teacher.id', $ids['teacher1Uuid'])
        ->assertJsonPath('teacher.assignmentMode', 'AUTO')
        ->assertJsonPath('teacher.score', 0.8);

    $schedules = collect($response->json('schedules'));
    $theory = $schedules->firstWhere('sessionType', 'THEORY');
    expect($theory)->not->toBeNull();
    // Must NOT collide with room 1 (A201) at day 2 periods 1-3
    $conflicted = ($theory['roomId'] === $ids['roomA201Uuid'] && $theory['dayOfWeek'] === 2 && $theory['startPeriod'] <= 3 && $theory['endPeriod'] >= 1);
    expect($conflicted)->toBeFalse();
});

test('POST /api/v1/classes falls back to second candidate teacher when top candidate has no conflict-free slot', function () {
    setupAcademicSqliteSchema();
    $ids = seedAcademicBaseline();
    $now = now()->toDateTimeString();

    // Put Teacher 1 busy on ALL days 2..7 across all standard blocks (periods 1-15) with small load (30 periods)
    DB::table('classes')->insert([
        'id' => 101,
        'classes_id' => Str::uuid()->toString(),
        'school_id' => 1,
        'semester_id' => 1,
        'course_id' => 1,
        'teacher_id' => 1,
        'code' => 'GV1_BLOCKER',
        'name' => 'GV1 Blocker',
        'max_students' => 40,
        'status' => 'ONGOING',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    DB::table('class_teacher')->insert([
        'id' => 101,
        'class_teacher_id' => Str::uuid()->toString(),
        'school_id' => 1,
        'class_id' => 101,
        'teacher_id' => 1,
        'role' => 'MAIN',
        'assigned_periods' => 30,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    // Also make Teacher 3 overloaded so only Teacher 1 and Teacher 2 are eligible, and Teacher 1 is blocked on all slots
    DB::table('classes')->insert([
        'id' => 102,
        'classes_id' => Str::uuid()->toString(),
        'school_id' => 1,
        'semester_id' => 1,
        'course_id' => 1,
        'teacher_id' => 3,
        'code' => 'GV3_OVERLOAD',
        'name' => 'GV3 Overload',
        'max_students' => 40,
        'status' => 'ONGOING',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    DB::table('class_teacher')->insert([
        'id' => 102,
        'class_teacher_id' => Str::uuid()->toString(),
        'school_id' => 1,
        'class_id' => 102,
        'teacher_id' => 3,
        'role' => 'MAIN',
        'assigned_periods' => 240,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $blockerSchedules = [];
    for ($day = 2; $day <= 7; $day++) {
        $blockerSchedules[] = [
            'schedules_id' => Str::uuid()->toString(),
            'school_id' => 1,
            'class_id' => 101,
            'room_id' => 2, // Occupy Room B101 so Room A201 & LAB01 remain free for Teacher 2
            'day_of_week' => $day,
            'start_period' => 1,
            'end_period' => 15,
            'start_time' => '07:00:00',
            'end_time' => '20:30:00',
            'effective_from' => '2026-01-05',
            'effective_to' => '2026-06-30',
            'session_type' => 'THEORY',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }
    DB::table('schedules')->insert($blockerSchedules);

    $admin = makeAcademicActor();

    $response = $this->actingAs($admin, 'api')
        ->postJson('/api/v1/classes', [
            'semesterId' => $ids['semesterUuid'],
            'courseId' => $ids['courseUuid'],
            'code' => '14DHTH03_FALLBACK',
            'maxStudents' => 60,
            'teacherId' => null,
            'autoSchedule' => true,
            'preferredBranchId' => $ids['branch1Uuid'],
            'sessionsPerWeek' => 1,
            'periodsPerSession' => 3,
            'effectiveFrom' => '2026-01-12',
        ]);

    // Teacher 1 had higher score (~0.9444) but zero free slots -> must fall back to Teacher 2!
    $response->assertStatus(201)
        ->assertJsonPath('teacher.id', $ids['teacher2Uuid'])
        ->assertJsonPath('teacher.assignmentMode', 'AUTO')
        ->assertJsonCount(2, 'schedules');
});

test('POST /api/v1/classes supports autoSchedule=false without generating schedules', function () {
    setupAcademicSqliteSchema();
    $ids = seedAcademicBaseline();
    $admin = makeAcademicActor();

    $response = $this->actingAs($admin, 'api')
        ->postJson('/api/v1/classes', [
            'semesterId' => $ids['semesterUuid'],
            'courseId' => $ids['courseUuid'],
            'code' => '14DHTH04_NO_SCHED',
            'maxStudents' => 50,
            'teacherId' => null,
            'autoSchedule' => false,
        ]);

    $response->assertStatus(201)
        ->assertJsonPath('code', '14DHTH04_NO_SCHED')
        ->assertJsonPath('schedules', [])
        ->assertJsonPath('teacher.assignmentMode', 'AUTO');

    expect(Schedule::query()->count())->toBe(0)
        ->and(CourseClass::query()->count())->toBe(1);
});
