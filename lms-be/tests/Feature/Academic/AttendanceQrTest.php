<?php

use App\Http\Controllers\Academic\AttendanceController;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\Contracts\AttendanceQrServiceInterface;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

afterEach(function (): void {
    Carbon::setTestNow();
    CarbonImmutable::setTestNow();
});

function setupAttendanceSqliteSchema(): void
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
        $table->string('status')->default('ONGOING');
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
        $table->integer('new_room_id')->nullable();
        $table->integer('substitute_teacher_id')->nullable();
        $table->string('status')->default('APPROVED');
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
        $table->timestamps();
    });

    $schema->create('attendance_records', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('attendance_records_id')->unique();
        $table->integer('school_id');
        $table->integer('schedule_id');
        $table->integer('student_id');
        $table->date('attendance_date');
        $table->string('status')->default('PRESENT');
        $table->string('note')->nullable();
        $table->integer('recorded_by')->nullable();
        $table->integer('created_by')->nullable();
        $table->integer('updated_by')->nullable();
        $table->timestamps();
        $table->unique(['schedule_id', 'student_id', 'attendance_date']);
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

function makeAttendanceActor(int $userId, int $schoolId = 1, array $roles = ['STUDENT'], string $name = 'User'): User
{
    $user = new User;
    $user->id = $userId;
    $user->school_id = $schoolId;
    $user->full_name = $name;
    $user->email = "att{$userId}@huit.edu.vn";
    $user->is_active = true;
    $user->setAttribute('jwt_role', $roles[0] ?? 'STUDENT');
    $user->setAttribute('jwt_roles', $roles);
    $user->setAttribute('jwt_school_id', $schoolId);

    return $user;
}

/**
 * @return array<string, string>
 */
function seedAttendanceScenario(): array
{
    $now = now()->toDateTimeString();

    $scheduleUuid = Str::uuid()->toString();
    $classUuid = Str::uuid()->toString();
    $student1Uuid = Str::uuid()->toString();
    $student2Uuid = Str::uuid()->toString();
    $studentUnenrolledUuid = Str::uuid()->toString();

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
        'id' => 1,
        'semesters_id' => Str::uuid()->toString(),
        'school_id' => 1,
        'academic_year_id' => 1,
        'code' => 'HK2_2526',
        'name' => 'Học kỳ 2',
        'start_date' => '2026-01-05',
        'end_date' => '2026-06-30',
        'is_current' => true,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    DB::table('users')->insert([
        ['id' => 2, 'users_id' => Str::uuid()->toString(), 'school_id' => 1, 'email' => 'gv1@huit.edu.vn', 'full_name' => 'GV An', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ['id' => 3, 'users_id' => Str::uuid()->toString(), 'school_id' => 1, 'email' => 'gv2@huit.edu.vn', 'full_name' => 'GV Bình (Sub)', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ['id' => 4, 'users_id' => Str::uuid()->toString(), 'school_id' => 1, 'email' => 'gv3@huit.edu.vn', 'full_name' => 'GV Khác', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ['id' => 10, 'users_id' => Str::uuid()->toString(), 'school_id' => 1, 'email' => 'sv1@huit.edu.vn', 'full_name' => 'SV 1', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ['id' => 11, 'users_id' => Str::uuid()->toString(), 'school_id' => 1, 'email' => 'sv2@huit.edu.vn', 'full_name' => 'SV 2', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ['id' => 12, 'users_id' => Str::uuid()->toString(), 'school_id' => 1, 'email' => 'sv3@huit.edu.vn', 'full_name' => 'SV Ngoài Lớp', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
    ]);

    DB::table('teachers')->insert([
        ['id' => 1, 'teachers_id' => Str::uuid()->toString(), 'school_id' => 1, 'user_id' => 2, 'department_id' => 1, 'teacher_code' => 'GV001', 'status' => 'ACTIVE', 'created_at' => $now, 'updated_at' => $now],
        ['id' => 2, 'teachers_id' => Str::uuid()->toString(), 'school_id' => 1, 'user_id' => 3, 'department_id' => 1, 'teacher_code' => 'GV002', 'status' => 'ACTIVE', 'created_at' => $now, 'updated_at' => $now],
        ['id' => 3, 'teachers_id' => Str::uuid()->toString(), 'school_id' => 1, 'user_id' => 4, 'department_id' => 1, 'teacher_code' => 'GV003', 'status' => 'ACTIVE', 'created_at' => $now, 'updated_at' => $now],
    ]);

    DB::table('students')->insert([
        ['id' => 1, 'students_id' => $student1Uuid, 'school_id' => 1, 'user_id' => 10, 'department_id' => 1, 'student_code' => 'SV001', 'enrollment_status' => 'ENROLLED', 'created_at' => $now, 'updated_at' => $now],
        ['id' => 2, 'students_id' => $student2Uuid, 'school_id' => 1, 'user_id' => 11, 'department_id' => 1, 'student_code' => 'SV002', 'enrollment_status' => 'ENROLLED', 'created_at' => $now, 'updated_at' => $now],
        ['id' => 3, 'students_id' => $studentUnenrolledUuid, 'school_id' => 1, 'user_id' => 12, 'department_id' => 1, 'student_code' => 'SV003', 'enrollment_status' => 'ENROLLED', 'created_at' => $now, 'updated_at' => $now],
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
    ]);

    DB::table('classes')->insert([
        'id' => 1,
        'classes_id' => $classUuid,
        'school_id' => 1,
        'semester_id' => 1,
        'course_id' => 1,
        'teacher_id' => 1,
        'code' => '14DHTH01_ATT',
        'name' => 'Lớp Điểm Danh QR',
        'max_students' => 60,
        'status' => 'ONGOING',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    DB::table('schedules')->insert([
        'id' => 1,
        'schedules_id' => $scheduleUuid,
        'school_id' => 1,
        'class_id' => 1,
        'room_id' => 1,
        'day_of_week' => 2,
        'start_period' => 1,
        'end_period' => 3,
        'start_time' => '07:00:00',
        'end_time' => '09:30:00',
        'effective_from' => '2026-01-05',
        'effective_to' => '2026-06-30',
        'session_type' => 'THEORY',
        'is_active' => true,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    // Teacher 2 is approved substitute on 2026-01-12
    DB::table('schedule_exceptions')->insert([
        'schedule_exceptions_id' => Str::uuid()->toString(),
        'school_id' => 1,
        'schedule_id' => 1,
        'exception_date' => '2026-01-12',
        'exception_type' => 'TEACHER_CHANGED',
        'substitute_teacher_id' => 2,
        'status' => 'APPROVED',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    // SV1 and SV2 are enrolled; SV3 is NOT enrolled
    DB::table('enrollments')->insert([
        ['enrollments_id' => Str::uuid()->toString(), 'school_id' => 1, 'class_id' => 1, 'student_id' => 1, 'enrolled_at' => $now, 'status' => 'ENROLLED', 'enrollment_type' => 'NORMAL', 'created_at' => $now, 'updated_at' => $now],
        ['enrollments_id' => Str::uuid()->toString(), 'school_id' => 1, 'class_id' => 1, 'student_id' => 2, 'enrolled_at' => $now, 'status' => 'ENROLLED', 'enrollment_type' => 'NORMAL', 'created_at' => $now, 'updated_at' => $now],
    ]);

    return [
        'scheduleUuid' => $scheduleUuid,
        'classUuid' => $classUuid,
        'student1Uuid' => $student1Uuid,
        'student2Uuid' => $student2Uuid,
        'studentUnenrolledUuid' => $studentUnenrolledUuid,
    ];
}

test('AttendanceController depends only on AttendanceQrServiceInterface', function () {
    $reflection = new ReflectionClass(AttendanceController::class);
    $params = $reflection->getConstructor()?->getParameters() ?? [];

    expect($params)->toHaveCount(1);

    $type = $params[0]->getType();
    expect($type)->toBeInstanceOf(ReflectionNamedType::class)
        ->and($type->getName())->toBe(AttendanceQrServiceInterface::class);
});

test('Attendance QR endpoints enforce auth, roles, and lecturer assignment policy', function () {
    setupAttendanceSqliteSchema();
    $ids = seedAttendanceScenario();

    $this->postJson('/api/v1/attendance/schedules/' . $ids['scheduleUuid'] . '/qr-session')->assertStatus(401);
    $this->getJson('/api/v1/attendance/schedules/' . $ids['scheduleUuid'] . '/qr-token')->assertStatus(401);
    $this->postJson('/api/v1/attendance/check-in', [])->assertStatus(401);

    $student = makeAttendanceActor(10, 1, ['STUDENT']);
    $this->actingAs($student, 'api')
        ->postJson('/api/v1/attendance/schedules/' . $ids['scheduleUuid'] . '/qr-session')
        ->assertStatus(403);

    $lecturer = makeAttendanceActor(2, 1, ['LECTURER']);
    $this->actingAs($lecturer, 'api')
        ->postJson('/api/v1/attendance/check-in', [
            'qrToken' => 'abc',
            'deviceFingerprint' => 'device-abc-123',
        ])
        ->assertStatus(403);

    // Unassigned teacher 3 cannot open QR session
    $unassignedLecturer = makeAttendanceActor(4, 1, ['LECTURER']);
    $this->actingAs($unassignedLecturer, 'api')
        ->postJson('/api/v1/attendance/schedules/' . $ids['scheduleUuid'] . '/qr-session', [
            'attendanceDate' => '2026-01-12',
        ])
        ->assertStatus(403);

    // Approved substitute teacher 2 CAN open QR session on 2026-01-12
    $subLecturer = makeAttendanceActor(3, 1, ['LECTURER']);
    $this->actingAs($subLecturer, 'api')
        ->postJson('/api/v1/attendance/schedules/' . $ids['scheduleUuid'] . '/qr-session', [
            'attendanceDate' => '2026-01-12',
        ])
        ->assertStatus(201);
});

test('Rotating QR attendance flow verifies HMAC, Geofence, Idempotency, and Anti-Buddy-Punching device lock', function () {
    setupAttendanceSqliteSchema();
    $ids = seedAttendanceScenario();

    $frozenStart = CarbonImmutable::parse('2026-01-12 07:05:00', 'Asia/Ho_Chi_Minh');
    Carbon::setTestNow($frozenStart);
    CarbonImmutable::setTestNow($frozenStart);

    $lecturer = makeAttendanceActor(2, 1, ['LECTURER']);
    $sv1 = makeAttendanceActor(10, 1, ['STUDENT']);
    $sv2 = makeAttendanceActor(11, 1, ['STUDENT']);
    $sv3Unenrolled = makeAttendanceActor(12, 1, ['STUDENT']);

    // 1. Lecturer opens dynamic QR session with geofencing around HUIT campus (10.8065, 106.6285)
    $openResponse = $this->actingAs($lecturer, 'api')
        ->postJson('/api/v1/attendance/schedules/' . $ids['scheduleUuid'] . '/qr-session', [
            'attendanceDate' => '2026-01-12',
            'lateAfterMinutes' => 15,
            'sessionDurationMinutes' => 120,
            'latitude' => 10.8065,
            'longitude' => 106.6285,
            'maxDistanceMeters' => 100,
        ]);

    $openResponse->assertStatus(201)
        ->assertJsonPath('scheduleId', $ids['scheduleUuid'])
        ->assertJsonPath('classId', $ids['classUuid'])
        ->assertJsonPath('attendanceDate', '2026-01-12')
        ->assertJsonPath('rotationSeconds', 60)
        ->assertJsonPath('enforceGeofence', true)
        ->assertJsonPath('maxDistanceMeters', 100);

    $initialToken = (string) $openResponse->json('qrToken');
    expect($initialToken)->not->toBeEmpty();

    // 2. Tampered QR signature rejected
    $this->actingAs($sv1, 'api')
        ->postJson('/api/v1/attendance/check-in', [
            'qrToken' => $initialToken . 'tampered',
            'deviceFingerprint' => 'iphone-sv1-001',
            'latitude' => 10.8066,
            'longitude' => 106.6286,
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['qrToken']);

    // 3. Unenrolled student rejected with 403
    $this->actingAs($sv3Unenrolled, 'api')
        ->postJson('/api/v1/attendance/check-in', [
            'qrToken' => $initialToken,
            'deviceFingerprint' => 'pixel-sv3-003',
            'latitude' => 10.8066,
            'longitude' => 106.6286,
        ])
        ->assertStatus(403);

    // 4. Student outside 100m geofence (~1.5km away) rejected with 422
    $this->actingAs($sv1, 'api')
        ->postJson('/api/v1/attendance/check-in', [
            'qrToken' => $initialToken,
            'deviceFingerprint' => 'iphone-sv1-001',
            'latitude' => 10.8200,
            'longitude' => 106.6285,
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['latitude']);

    // 5. SV1 inside geofence (< 20m) succeeds with PRESENT + UUIDs
    $checkIn1 = $this->actingAs($sv1, 'api')
        ->postJson('/api/v1/attendance/check-in', [
            'qrToken' => $initialToken,
            'deviceFingerprint' => 'iphone-sv1-001',
            'latitude' => 10.8066,
            'longitude' => 106.6286,
        ]);

    $checkIn1->assertOk()
        ->assertJsonPath('scheduleId', $ids['scheduleUuid'])
        ->assertJsonPath('studentId', $ids['student1Uuid'])
        ->assertJsonPath('status', 'PRESENT')
        ->assertJsonPath('alreadyCheckedIn', false);

    expect(Str::isUuid($checkIn1->json('attendanceRecordId')))->toBeTrue()
        ->and($checkIn1->json('distanceMeters'))->toBeLessThan(30)
        ->and(AttendanceRecord::query()->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'ATTENDANCE_CHECKED_IN')->count())->toBe(1);

    // 6. SV1 re-scans on the SAME device -> Idempotent (alreadyCheckedIn = true, still 1 DB row)
    $checkInRepeat = $this->actingAs($sv1, 'api')
        ->postJson('/api/v1/attendance/check-in', [
            'qrToken' => $initialToken,
            'deviceFingerprint' => 'iphone-sv1-001',
            'latitude' => 10.8066,
            'longitude' => 106.6286,
        ]);

    $checkInRepeat->assertOk()
        ->assertJsonPath('attendanceRecordId', $checkIn1->json('attendanceRecordId'))
        ->assertJsonPath('status', 'PRESENT')
        ->assertJsonPath('alreadyCheckedIn', true);

    expect(AttendanceRecord::query()->count())->toBe(1);

    // 7. Buddy-punching test: SV2 tries using SV1's phone ('iphone-sv1-001') -> blocked with 403!
    $this->actingAs($sv2, 'api')
        ->postJson('/api/v1/attendance/check-in', [
            'qrToken' => $initialToken,
            'deviceFingerprint' => 'iphone-sv1-001',
            'latitude' => 10.8066,
            'longitude' => 106.6286,
        ])
        ->assertStatus(403);

    // 8. Time-travel +125s: initial QR screenshot expired (beyond T and T-1 60s slots) -> rejected with 422!
    $afterExpired = $frozenStart->addSeconds(125);
    Carbon::setTestNow($afterExpired);
    CarbonImmutable::setTestNow($afterExpired);

    $this->actingAs($sv2, 'api')
        ->postJson('/api/v1/attendance/check-in', [
            'qrToken' => $initialToken,
            'deviceFingerprint' => 'android-sv2-002',
            'latitude' => 10.8066,
            'longitude' => 106.6286,
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['qrToken']);

    // 9. Lecturer polls fresh token after 20 minutes (> lateAfterMinutes = 15) -> SV2 scans with own phone -> LATE
    $after20Min = $frozenStart->addMinutes(20);
    Carbon::setTestNow($after20Min);
    CarbonImmutable::setTestNow($after20Min);

    $polled = $this->actingAs($lecturer, 'api')
        ->getJson('/api/v1/attendance/schedules/' . $ids['scheduleUuid'] . '/qr-token?date=2026-01-12')
        ->assertOk();

    $freshToken = (string) $polled->json('qrToken');
    expect($freshToken)->not->toBe($initialToken);

    $sv2CheckIn = $this->actingAs($sv2, 'api')
        ->postJson('/api/v1/attendance/check-in', [
            'qrToken' => $freshToken,
            'deviceFingerprint' => 'android-sv2-002',
            'latitude' => 10.8066,
            'longitude' => 106.6286,
        ]);

    $sv2CheckIn->assertOk()
        ->assertJsonPath('studentId', $ids['student2Uuid'])
        ->assertJsonPath('status', 'LATE')
        ->assertJsonPath('alreadyCheckedIn', false);

    expect(AttendanceRecord::query()->count())->toBe(2);
});
