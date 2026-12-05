<?php

use App\Jobs\GenerateSemesterTimetableJob;
use App\Jobs\SendNotificationJob;
use App\Models\CourseClass;
use App\Models\TimetableDraftItem;
use App\Models\TimetableJob;
use App\Models\User;
use App\Services\Academic\Cache\ArrayClassSlotStore;
use App\Services\Contracts\ClassSlotStoreInterface;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

function setupBatchSchedulingSqliteSchema(): array
{
    Config::set('database.default', 'sqlite');
    Config::set('database.connections.sqlite.database', ':memory:');
    DB::purge('sqlite');

    Config::set('cache.default', 'array');
    Config::set('services.solver.url', 'https://solver.example.test');
    Config::set('services.solver.api_key', 'test-solver-api-key');
    Config::set('services.solver.webhook_secret', 'test-webhook-secret');

    app()->singleton(ClassSlotStoreInterface::class, ArrayClassSlotStore::class);

    $schema = Schema::connection('sqlite');

    $schema->create('schools', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('school_id')->unique();
        $table->string('code')->unique();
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

    $schema->create('semesters', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('semesters_id')->unique();
        $table->integer('school_id');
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

    $schema->create('courses', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('courses_id')->unique();
        $table->integer('school_id');
        $table->integer('department_id')->nullable();
        $table->string('code');
        $table->string('name');
        $table->integer('credits')->default(3);
        $table->integer('total_periods')->default(45);
        $table->integer('theory_periods')->default(30);
        $table->integer('practice_periods')->default(15);
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    $schema->create('rooms', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('rooms_id')->unique();
        $table->integer('school_id');
        $table->string('code');
        $table->string('name');
        $table->integer('capacity');
        $table->string('room_type');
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

    $schema->create('classes', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('classes_id')->unique();
        $table->integer('school_id');
        $table->integer('semester_id');
        $table->integer('course_id');
        $table->integer('teacher_id');
        $table->string('code');
        $table->string('name');
        $table->integer('max_students');
        $table->string('status')->default('UPCOMING');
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
        $table->string('note')->nullable();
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
        $table->integer('created_by')->nullable();
        $table->integer('updated_by')->nullable();
        $table->timestamps();
    });

    $schema->create('timetable_jobs', function (Blueprint $table): void {
        $table->bigIncrements('id');
        $table->string('timetable_jobs_id')->unique();
        $table->integer('school_id');
        $table->integer('semester_id');
        $table->string('status', 20)->default('QUEUED');
        $table->text('input_payload');
        $table->text('stats')->nullable();
        $table->text('error_message')->nullable();
        $table->integer('created_by')->nullable();
        $table->integer('published_by')->nullable();
        $table->timestamp('started_at')->nullable();
        $table->timestamp('finished_at')->nullable();
        $table->timestamp('published_at')->nullable();
        $table->timestamps();
    });

    $schema->create('timetable_draft_items', function (Blueprint $table): void {
        $table->bigIncrements('id');
        $table->integer('job_id');
        $table->integer('school_id');
        $table->integer('course_id');
        $table->string('class_code', 50);
        $table->string('class_name', 255);
        $table->integer('max_students');
        $table->integer('teacher_id')->nullable();
        $table->integer('room_id')->nullable();
        $table->integer('day_of_week')->nullable();
        $table->integer('start_period')->nullable();
        $table->integer('end_period')->nullable();
        $table->string('session_type', 20)->default('THEORY');
        $table->date('effective_from');
        $table->date('effective_to');
        $table->string('status', 20)->default('PENDING');
        $table->text('conflict_reason')->nullable();
        $table->timestamps();
    });

    $semesterUuid = (string) Str::uuid();
    $courseUuid = (string) Str::uuid();
    $room1Uuid = (string) Str::uuid();
    $room2Uuid = (string) Str::uuid();
    $teacher1Uuid = (string) Str::uuid();
    $teacher2Uuid = (string) Str::uuid();

    DB::table('schools')->insert([
        ['id' => 1, 'school_id' => (string) Str::uuid(), 'code' => 'HUIT', 'name' => 'HUIT'],
        ['id' => 2, 'school_id' => (string) Str::uuid(), 'code' => 'OTHER', 'name' => 'Other'],
    ]);

    DB::table('departments')->insert([
        ['id' => 1, 'departments_id' => (string) Str::uuid(), 'school_id' => 1, 'code' => 'CNTT', 'name' => 'CNTT'],
    ]);

    DB::table('semesters')->insert([
        ['id' => 7, 'semesters_id' => $semesterUuid, 'school_id' => 1, 'code' => 'HK3', 'name' => 'HK3', 'start_date' => '2026-09-01', 'end_date' => '2026-12-31'],
    ]);

    DB::table('users')->insert([
        ['id' => 1, 'users_id' => (string) Str::uuid(), 'school_id' => 1, 'email' => 'admin@huit.edu.vn', 'full_name' => 'School Admin'],
        ['id' => 2, 'users_id' => (string) Str::uuid(), 'school_id' => 1, 'email' => 'gv1@huit.edu.vn', 'full_name' => 'Lecturer 1'],
        ['id' => 3, 'users_id' => (string) Str::uuid(), 'school_id' => 1, 'email' => 'gv2@huit.edu.vn', 'full_name' => 'Lecturer 2'],
        ['id' => 99, 'users_id' => (string) Str::uuid(), 'school_id' => 2, 'email' => 'admin2@other.edu.vn', 'full_name' => 'Other Admin'],
    ]);

    DB::table('courses')->insert([
        ['id' => 10, 'courses_id' => $courseUuid, 'school_id' => 1, 'department_id' => 1, 'code' => 'INT101', 'name' => 'Lap trinh Web', 'total_periods' => 45, 'theory_periods' => 30, 'practice_periods' => 15],
    ]);

    DB::table('rooms')->insert([
        ['id' => 100, 'rooms_id' => $room1Uuid, 'school_id' => 1, 'code' => 'A101', 'name' => 'Phong A101', 'capacity' => 60, 'room_type' => 'LECTURE'],
        ['id' => 101, 'rooms_id' => $room2Uuid, 'school_id' => 1, 'code' => 'A102', 'name' => 'Phong A102', 'capacity' => 60, 'room_type' => 'LECTURE'],
    ]);

    DB::table('teachers')->insert([
        ['id' => 50, 'teachers_id' => $teacher1Uuid, 'school_id' => 1, 'user_id' => 2, 'department_id' => 1, 'teacher_code' => 'GV01', 'status' => 'ACTIVE'],
        ['id' => 51, 'teachers_id' => $teacher2Uuid, 'school_id' => 1, 'user_id' => 3, 'department_id' => 1, 'teacher_code' => 'GV02', 'status' => 'ACTIVE'],
    ]);

    return compact('semesterUuid', 'courseUuid', 'room1Uuid', 'room2Uuid', 'teacher1Uuid', 'teacher2Uuid');
}

function makeBatchAdmin(int $id = 1, int $schoolId = 1): User
{
    $user = new User;
    $user->id = $id;
    $user->school_id = $schoolId;
    $user->is_active = true;
    $user->setAttribute('jwt_role', 'SCHOOL_ADMIN');
    $user->setAttribute('jwt_roles', ['SCHOOL_ADMIN']);
    $user->setAttribute('jwt_school_id', $schoolId);

    return $user;
}

test('batch-generate dispatches GenerateSemesterTimetableJob and rejects duplicate active job with 409', function (): void {
    $ids = setupBatchSchedulingSqliteSchema();
    Bus::fake([GenerateSemesterTimetableJob::class]);

    $admin = makeBatchAdmin(1, 1);

    $res = $this->actingAs($admin, 'api')
        ->postJson("/api/v1/school-admin/semesters/{$ids['semesterUuid']}/batch-generate", [
            'effectiveFrom' => '2026-09-07',
            'timeLimitSeconds' => 30,
            'items' => [
                [
                    'courseId' => $ids['courseUuid'],
                    'classCount' => 2,
                    'maxStudents' => 45,
                    'periodsPerSession' => 3,
                ],
            ],
        ])
        ->assertStatus(202)
        ->assertJsonPath('status', 'QUEUED');

    Bus::assertDispatched(
        GenerateSemesterTimetableJob::class,
        fn (GenerateSemesterTimetableJob $job): bool => $job->jobId === (int) $res->json('jobId') && $job->schoolId === 1
    );

    // Second concurrent/duplicate request while QUEUED returns 409
    $this->actingAs($admin, 'api')
        ->postJson("/api/v1/school-admin/semesters/{$ids['semesterUuid']}/batch-generate", [
            'effectiveFrom' => '2026-09-07',
            'items' => [
                [
                    'courseId' => $ids['courseUuid'],
                    'classCount' => 1,
                    'maxStudents' => 40,
                ],
            ],
        ])
        ->assertStatus(409);
});

test('GenerateSemesterTimetableJob creates PENDING drafts and posts valid Modal solver payload', function (): void {
    $ids = setupBatchSchedulingSqliteSchema();

    $job = TimetableJob::query()->create([
        'school_id' => 1,
        'semester_id' => 7,
        'status' => 'QUEUED',
        'input_payload' => [
            'effectiveFrom' => '2026-09-07',
            'timeLimitSeconds' => 30,
            'items' => [
                [
                    'courseId' => $ids['courseUuid'],
                    'classCount' => 2,
                    'maxStudents' => 45,
                    'periodsPerSession' => 3,
                ],
            ],
        ],
        'created_by' => 1,
    ]);

    Http::fake([
        'https://solver.example.test/solve' => Http::response(['accepted' => true], 202),
    ]);

    (new GenerateSemesterTimetableJob($job->id, 1))->handle();

    expect($job->fresh()->status)->toBe('PROCESSING')
        ->and(TimetableDraftItem::query()->where('job_id', $job->id)->count())->toBe(2);

    Http::assertSent(function ($request) {
        $data = $request->data();

        return $request->hasHeader('X-API-Key', 'test-solver-api-key')
            && count($data['classes']) === 2
            && $data['classes'][0]['student_count'] === 45
            && $data['classes'][0]['required_room_type'] === 'LECTURE'
            && count($data['slots']) === 24;
    });
});

test('internal callback enforces HMAC signature, updates drafts/job, notifies admin, and publish atomically commits', function (): void {
    setupBatchSchedulingSqliteSchema();
    Bus::fake([SendNotificationJob::class]);

    $job = TimetableJob::query()->create([
        'school_id' => 1,
        'semester_id' => 7,
        'status' => 'PROCESSING',
        'input_payload' => ['effectiveFrom' => '2026-09-07', 'items' => []],
        'created_by' => 1,
    ]);

    $draft1 = TimetableDraftItem::query()->create([
        'job_id' => $job->id,
        'school_id' => 1,
        'course_id' => 10,
        'class_code' => 'INT101-7-01',
        'class_name' => 'Lap trinh Web - Nhom 1',
        'max_students' => 45,
        'session_type' => 'THEORY',
        'effective_from' => '2026-09-07',
        'effective_to' => '2026-12-20',
        'status' => 'PENDING',
    ]);

    $draft2 = TimetableDraftItem::query()->create([
        'job_id' => $job->id,
        'school_id' => 1,
        'course_id' => 10,
        'class_code' => 'INT101-7-02',
        'class_name' => 'Lap trinh Web - Nhom 2',
        'max_students' => 45,
        'session_type' => 'THEORY',
        'effective_from' => '2026-09-07',
        'effective_to' => '2026-12-20',
        'status' => 'PENDING',
    ]);

    $callbackPayload = json_encode([
        'job_id' => (string) $job->id,
        'semester_id' => 7,
        'status' => 'OPTIMAL',
        'objective_cost' => 25,
        'wall_time_seconds' => 0.42,
        'assignments' => [
            [
                'class_id' => $draft1->id,
                'room_id' => 100,
                'teacher_id' => 50,
                'day_of_week' => 2,
                'start_period' => 1,
                'end_period' => 3,
            ],
        ],
        'unscheduled_class_ids' => [$draft2->id],
    ], JSON_THROW_ON_ERROR);

    // Invalid signature rejected with 401
    $this->call(
        'POST',
        "/api/v1/internal/timetables/{$job->id}/callback",
        [],
        [],
        [],
        ['HTTP_X_SOLVER_SIGNATURE' => 'sha256=invalid', 'CONTENT_TYPE' => 'application/json'],
        $callbackPayload
    )->assertStatus(401);

    // Valid HMAC signature succeeds
    $sig = 'sha256='.hash_hmac('sha256', $callbackPayload, 'test-webhook-secret');
    $this->call(
        'POST',
        "/api/v1/internal/timetables/{$job->id}/callback",
        [],
        [],
        [],
        ['HTTP_X_SOLVER_SIGNATURE' => $sig, 'CONTENT_TYPE' => 'application/json'],
        $callbackPayload
    )->assertOk();

    expect($job->fresh()->status)->toBe('COMPLETED')
        ->and($draft1->fresh()->status)->toBe('ASSIGNED')
        ->and($draft2->fresh()->status)->toBe('UNSCHEDULED');

    Bus::assertDispatched(
        SendNotificationJob::class,
        fn (SendNotificationJob $n): bool => $n->schoolId === 1 && $n->recipientUserIds === [1]
    );

    $adminSchool1 = makeBatchAdmin(1, 1);
    $adminSchool2 = makeBatchAdmin(99, 2);

    // Cross-tenant admin cannot view job or drafts
    $this->actingAs($adminSchool2, 'api')
        ->getJson("/api/v1/school-admin/timetable-jobs/{$job->id}")
        ->assertStatus(404);

    // 2D conflict check blocks assigning draft2 onto same room/teacher/time as draft1
    $this->actingAs($adminSchool1, 'api')
        ->putJson("/api/v1/school-admin/timetable-jobs/{$job->id}/drafts/{$draft2->id}", [
            'teacherId' => 50,
            'roomId' => 100,
            'dayOfWeek' => 2,
            'startPeriod' => 1,
            'endPeriod' => 3,
        ])
        ->assertStatus(422);

    // Conflict-free manual fix succeeds
    $this->actingAs($adminSchool1, 'api')
        ->putJson("/api/v1/school-admin/timetable-jobs/{$job->id}/drafts/{$draft2->id}", [
            'teacherId' => 51,
            'roomId' => 101,
            'dayOfWeek' => 3,
            'startPeriod' => 1,
            'endPeriod' => 3,
        ])
        ->assertOk();

    // Publish atomically inserts 2 classes, 2 class_teacher, 2 schedules & syncs Redis slots
    $this->actingAs($adminSchool1, 'api')
        ->postJson("/api/v1/school-admin/timetable-jobs/{$job->id}/publish")
        ->assertOk()
        ->assertJsonPath('status', 'PUBLISHED')
        ->assertJsonPath('publishedClasses', 2);

    $publishedClasses = CourseClass::query()->get();
    expect($publishedClasses)->toHaveCount(2)
        ->and(DB::table('class_teacher')->count())->toBe(2)
        ->and(DB::table('schedules')->count())->toBe(2)
        ->and($job->fresh()->status)->toBe('PUBLISHED');

    $slotStore = app(ClassSlotStoreInterface::class);
    expect($slotStore->getAvailableSlots((string) $publishedClasses[0]->classes_id))->toBe(45);

    // Teacher notifications (for GV 50 -> user 2, GV 51 -> user 3) + Admin notification were dispatched
    Bus::assertDispatched(
        SendNotificationJob::class,
        fn (SendNotificationJob $n): bool => $n->recipientUserIds === [2]
    );
    Bus::assertDispatched(
        SendNotificationJob::class,
        fn (SendNotificationJob $n): bool => $n->recipientUserIds === [3]
    );

    // Double publish is rejected with 409
    $this->actingAs($adminSchool1, 'api')
        ->postJson("/api/v1/school-admin/timetable-jobs/{$job->id}/publish")
        ->assertStatus(409);
});

test('stale PROCESSING timetable jobs are recovered to FAILED by scheduler command and admin is notified', function (): void {
    setupBatchSchedulingSqliteSchema();
    Bus::fake([SendNotificationJob::class]);

    $staleJob = TimetableJob::query()->create([
        'school_id' => 1,
        'semester_id' => 7,
        'status' => 'PROCESSING',
        'input_payload' => ['effectiveFrom' => '2026-09-07', 'items' => []],
        'created_by' => 1,
        'started_at' => now()->subMinutes(10),
    ]);

    $this->artisan('lms:recover-stale-timetable-jobs --minutes=5')
        ->assertExitCode(0);

    expect($staleJob->fresh()->status)->toBe('FAILED');
    Bus::assertDispatched(
        SendNotificationJob::class,
        fn (SendNotificationJob $n): bool => $n->schoolId === 1 && $n->recipientUserIds === [1]
    );
});
