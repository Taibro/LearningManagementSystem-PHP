<?php

use App\Jobs\SendNotificationJob;
use App\Models\CourseClass;
use App\Models\Enrollment;
use App\Models\ImageUpload;
use App\Models\User;
use App\Services\Academic\Cache\ArrayClassSlotStore;
use App\Services\Contracts\ClassSlotStoreInterface;
use App\Services\Contracts\FileStorageServiceInterface;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

function setupCompleteFlowSqliteSchema(): array
{
    Config::set('database.default', 'sqlite');
    Config::set('database.connections.sqlite.database', ':memory:');
    DB::purge('sqlite');

    Config::set('cache.default', 'array');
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
        $table->string('description')->nullable();
        $table->boolean('is_active')->default(true);
        $table->integer('created_by')->nullable();
        $table->integer('updated_by')->nullable();
        $table->timestamps();
    });

    $schema->create('school_branches', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('school_branches_id')->unique();
        $table->integer('school_id');
        $table->string('code');
        $table->string('name');
        $table->string('address')->nullable();
        $table->string('phone')->nullable();
        $table->boolean('is_active')->default(true);
        $table->integer('created_by')->nullable();
        $table->integer('updated_by')->nullable();
        $table->timestamps();
    });

    $schema->create('academic_years', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('academic_years_id')->unique();
        $table->integer('school_id');
        $table->string('name');
        $table->date('start_date');
        $table->date('end_date');
        $table->boolean('is_current')->default(false);
        $table->integer('created_by')->nullable();
        $table->integer('updated_by')->nullable();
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
        $table->integer('created_by')->nullable();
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
        $table->integer('credits')->default(3);
        $table->integer('total_periods')->default(45);
        $table->integer('theory_periods')->default(30);
        $table->integer('practice_periods')->default(15);
        $table->string('description')->nullable();
        $table->boolean('is_active')->default(true);
        $table->integer('created_by')->nullable();
        $table->integer('updated_by')->nullable();
        $table->timestamps();
    });

    $schema->create('rooms', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('rooms_id')->unique();
        $table->integer('school_id');
        $table->integer('branch_id')->nullable();
        $table->string('code');
        $table->string('name');
        $table->string('building')->nullable();
        $table->integer('floor')->nullable();
        $table->integer('capacity');
        $table->string('room_type');
        $table->boolean('is_active')->default(true);
        $table->integer('created_by')->nullable();
        $table->integer('updated_by')->nullable();
        $table->timestamps();
    });

    $schema->create('users', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('users_id')->unique();
        $table->integer('school_id');
        $table->string('keycloak_id')->nullable();
        $table->string('email');
        $table->string('full_name');
        $table->string('phone')->nullable();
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
        $table->integer('updated_by')->nullable();
        $table->timestamps();
    });

    $schema->create('students', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('students_id')->unique();
        $table->integer('school_id');
        $table->integer('user_id');
        $table->integer('department_id')->nullable();
        $table->string('student_code');
        $table->string('enrollment_status')->default('ENROLLED');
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
        $table->integer('max_students')->default(40);
        $table->string('status')->default('UPCOMING');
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
        $table->integer('updated_by')->nullable();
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
        $table->float('attendance_score')->nullable();
        $table->float('regular_score1')->nullable();
        $table->float('regular_score2')->nullable();
        $table->float('regular_score3')->nullable();
        $table->float('midterm_score')->nullable();
        $table->float('final_score')->nullable();
        $table->float('total_score')->nullable();
        $table->string('grade_letter')->nullable();
        $table->float('grade_point_4')->nullable();
        $table->boolean('is_passed')->nullable();
        $table->integer('updated_by')->nullable();
        $table->timestamps();
    });

    $schema->create('attendance_records', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('attendance_records_id')->unique();
        $table->integer('school_id');
        $table->integer('schedule_id');
        $table->integer('student_id');
        $table->date('attendance_date');
        $table->string('status');
        $table->string('note')->nullable();
        $table->integer('recorded_by')->nullable();
        $table->integer('created_by')->nullable();
        $table->integer('updated_by')->nullable();
        $table->timestamps();
    });

    $schema->create('student_semester_summaries', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('student_semester_summaries_id')->unique();
        $table->integer('school_id');
        $table->integer('student_id');
        $table->integer('semester_id');
        $table->float('gpa_10')->nullable();
        $table->float('gpa_4')->nullable();
        $table->integer('credits_earned')->default(0);
        $table->integer('conduct_score')->nullable();
        $table->string('conduct_rank')->nullable();
        $table->string('academic_rank')->nullable();
        $table->boolean('is_eligible_scholarship')->default(false);
        $table->string('scholarship_type')->nullable();
        $table->float('scholarship_amount')->default(0);
        $table->timestamps();
    });

    $schema->create('curriculum_courses', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('curriculum_courses_id')->unique();
        $table->integer('school_id');
        $table->integer('department_id')->nullable();
        $table->string('major')->nullable();
        $table->integer('semester_number');
        $table->integer('course_id');
        $table->boolean('is_mandatory')->default(true);
        $table->integer('elective_group')->default(0);
        $table->timestamps();
    });

    $schema->create('image_uploads', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('image_uploads_id')->unique();
        $table->integer('school_id');
        $table->integer('uploaded_by')->nullable();
        $table->string('disk')->default('r2');
        $table->string('bucket')->default('lms-bucket');
        $table->string('object_key')->unique();
        $table->string('original_name');
        $table->string('mime_type');
        $table->integer('file_size');
        $table->string('category')->default('CLASS_MATERIAL');
        $table->string('visibility')->default('PRIVATE');
        $table->string('status')->default('UPLOADED');
        $table->timestamps();
    });

    $schema->create('class_materials', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('class_materials_id')->unique();
        $table->integer('school_id');
        $table->integer('class_id');
        $table->string('title');
        $table->string('description')->nullable();
        $table->integer('file_upload_id')->nullable();
        $table->string('file_type')->nullable();
        $table->integer('file_size')->nullable();
        $table->integer('uploaded_by');
        $table->timestamps();
    });

    $schema->create('teacher_evaluations', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('teacher_evaluations_id')->unique();
        $table->integer('school_id');
        $table->integer('class_id');
        $table->integer('student_id');
        $table->integer('criteria_1');
        $table->integer('criteria_2');
        $table->integer('criteria_3');
        $table->integer('criteria_4');
        $table->integer('criteria_5');
        $table->float('average_rating');
        $table->text('comments')->nullable();
        $table->timestamp('created_at')->nullable();
    });

    $schema->create('teacher_declarations', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('teacher_declarations_id')->unique();
        $table->integer('school_id');
        $table->integer('teacher_id');
        $table->integer('semester_id');
        $table->string('declaration_type');
        $table->string('title');
        $table->string('description')->nullable();
        $table->float('claimed_hours');
        $table->float('approved_hours')->nullable();
        $table->integer('evidence_upload_id')->nullable();
        $table->string('status')->default('PENDING');
        $table->timestamps();
    });

    $schema->create('teacher_salary_sheet', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('teacher_salary_sheet_id')->unique();
        $table->integer('school_id');
        $table->integer('teacher_id');
        $table->integer('semester_id');
        $table->integer('month');
        $table->integer('year');
        $table->integer('total_periods_taught')->default(0);
        $table->float('teaching_pay')->default(0);
        $table->float('research_bonus')->default(0);
        $table->float('other_allowance')->default(0);
        $table->float('deductions')->default(0);
        $table->float('total_net_salary')->default(0);
        $table->string('status')->default('PAID');
        $table->timestamp('paid_at')->nullable();
        $table->timestamps();
    });

    $semesterUuid = (string) Str::uuid();
    $courseUuid = (string) Str::uuid();
    $branchUuid = (string) Str::uuid();
    $roomUuid = (string) Str::uuid();
    $teacherUuid = (string) Str::uuid();
    $classUuid = (string) Str::uuid();
    $fullClassUuid = (string) Str::uuid();
    $scheduleUuid = (string) Str::uuid();

    DB::table('schools')->insert(['id' => 1, 'school_id' => (string) Str::uuid(), 'code' => 'HUIT', 'name' => 'HUIT']);
    DB::table('departments')->insert(['id' => 1, 'departments_id' => (string) Str::uuid(), 'school_id' => 1, 'code' => 'CNTT', 'name' => 'CNTT']);
    DB::table('school_branches')->insert(['id' => 1, 'school_branches_id' => $branchUuid, 'school_id' => 1, 'code' => 'CS1', 'name' => 'Co so 1']);
    DB::table('academic_years')->insert(['id' => 1, 'academic_years_id' => (string) Str::uuid(), 'school_id' => 1, 'name' => '2026-2027', 'start_date' => '2026-09-01', 'end_date' => '2027-06-30', 'is_current' => true]);
    DB::table('semesters')->insert(['id' => 1, 'semesters_id' => $semesterUuid, 'school_id' => 1, 'academic_year_id' => 1, 'code' => 'HK1_2627', 'name' => 'Hoc ky 1', 'start_date' => '2026-09-01', 'end_date' => '2026-12-31', 'is_current' => true]);
    DB::table('courses')->insert(['id' => 1, 'courses_id' => $courseUuid, 'school_id' => 1, 'department_id' => 1, 'code' => 'INT101', 'name' => 'Lap trinh Web', 'credits' => 3]);
    DB::table('rooms')->insert(['id' => 1, 'rooms_id' => $roomUuid, 'school_id' => 1, 'branch_id' => 1, 'code' => 'A101', 'name' => 'Phong A101', 'capacity' => 50, 'room_type' => 'LECTURE']);
    DB::table('curriculum_courses')->insert(['id' => 1, 'curriculum_courses_id' => (string) Str::uuid(), 'school_id' => 1, 'department_id' => 1, 'semester_number' => 1, 'course_id' => 1, 'is_mandatory' => true, 'elective_group' => 0]);

    DB::table('users')->insert([
        ['id' => 1, 'users_id' => (string) Str::uuid(), 'school_id' => 1, 'keycloak_id' => 'kc-admin-1', 'email' => 'admin@huit.edu.vn', 'full_name' => 'Admin HUIT'],
        ['id' => 2, 'users_id' => (string) Str::uuid(), 'school_id' => 1, 'keycloak_id' => 'kc-gv-1', 'email' => 'gv@huit.edu.vn', 'full_name' => 'Giang Vien 1'],
        ['id' => 10, 'users_id' => (string) Str::uuid(), 'school_id' => 1, 'keycloak_id' => 'kc-sv-1', 'email' => 'sv1@huit.edu.vn', 'full_name' => 'Sinh Vien 1'],
        ['id' => 11, 'users_id' => (string) Str::uuid(), 'school_id' => 1, 'keycloak_id' => 'kc-sv-2', 'email' => 'sv2@huit.edu.vn', 'full_name' => 'Sinh Vien 2'],
    ]);

    DB::table('teachers')->insert(['id' => 5, 'teachers_id' => $teacherUuid, 'school_id' => 1, 'user_id' => 2, 'department_id' => 1, 'teacher_code' => 'GV01', 'status' => 'ACTIVE']);
    DB::table('students')->insert([
        ['id' => 20, 'students_id' => (string) Str::uuid(), 'school_id' => 1, 'user_id' => 10, 'department_id' => 1, 'student_code' => 'SV001', 'enrollment_status' => 'ENROLLED'],
        ['id' => 21, 'students_id' => (string) Str::uuid(), 'school_id' => 1, 'user_id' => 11, 'department_id' => 1, 'student_code' => 'SV002', 'enrollment_status' => 'ENROLLED'],
    ]);

    DB::table('classes')->insert([
        ['id' => 30, 'classes_id' => $classUuid, 'school_id' => 1, 'semester_id' => 1, 'course_id' => 1, 'teacher_id' => 5, 'code' => 'INT101_N01', 'name' => 'Web N01', 'max_students' => 40, 'status' => 'UPCOMING'],
        ['id' => 31, 'classes_id' => $fullClassUuid, 'school_id' => 1, 'semester_id' => 1, 'course_id' => 1, 'teacher_id' => 5, 'code' => 'INT101_FULL', 'name' => 'Web Full', 'max_students' => 1, 'status' => 'UPCOMING'],
    ]);

    DB::table('schedules')->insert([
        'id' => 40,
        'schedules_id' => $scheduleUuid,
        'school_id' => 1,
        'class_id' => 30,
        'room_id' => 1,
        'day_of_week' => 2,
        'start_period' => 1,
        'end_period' => 3,
        'start_time' => '07:00:00',
        'end_time' => '09:30:00',
        'effective_from' => '2026-09-01',
        'effective_to' => '2026-12-31',
        'session_type' => 'THEORY',
        'is_active' => true,
    ]);

    DB::table('enrollments')->insert([
        ['id' => 60, 'enrollments_id' => (string) Str::uuid(), 'school_id' => 1, 'class_id' => 30, 'student_id' => 20, 'enrolled_at' => now(), 'status' => 'ENROLLED', 'enrollment_type' => 'NORMAL'],
        ['id' => 61, 'enrollments_id' => (string) Str::uuid(), 'school_id' => 1, 'class_id' => 31, 'student_id' => 21, 'enrolled_at' => now(), 'status' => 'ENROLLED', 'enrollment_type' => 'NORMAL'],
    ]);

    DB::table('student_semester_summaries')->insert([
        'id' => 1,
        'student_semester_summaries_id' => (string) Str::uuid(),
        'school_id' => 1,
        'student_id' => 20,
        'semester_id' => 1,
        'gpa_10' => 8.6,
        'gpa_4' => 3.7,
        'credits_earned' => 18,
        'conduct_score' => 92,
        'conduct_rank' => 'XUAT_SAC',
        'academic_rank' => 'GIOI',
        'is_eligible_scholarship' => true,
        'scholarship_type' => 'KHUYEN_KHICH',
        'scholarship_amount' => 4500000,
    ]);

    DB::table('teacher_salary_sheet')->insert([
        'id' => 1,
        'teacher_salary_sheet_id' => (string) Str::uuid(),
        'school_id' => 1,
        'teacher_id' => 5,
        'semester_id' => 1,
        'month' => 11,
        'year' => 2026,
        'total_periods_taught' => 60,
        'teaching_pay' => 12000000,
        'total_net_salary' => 12000000,
        'status' => 'PAID',
    ]);

    return compact('semesterUuid', 'courseUuid', 'branchUuid', 'roomUuid', 'teacherUuid', 'classUuid', 'fullClassUuid', 'scheduleUuid');
}

function makeFlowActor(int $id, int $schoolId, string $role): User
{
    $u = new User;
    $u->id = $id;
    $u->school_id = $schoolId;
    $u->email = match ($role) {
        'SCHOOL_ADMIN' => 'admin@huit.edu.vn',
        'LECTURER' => 'gv@huit.edu.vn',
        default => 'sv1@huit.edu.vn',
    };
    $u->keycloak_id = match ($role) {
        'SCHOOL_ADMIN' => 'kc-admin-1',
        'LECTURER' => 'kc-gv-1',
        default => 'kc-sv-1',
    };
    $u->full_name = $role;
    $u->is_active = true;
    $u->setAttribute('jwt_role', $role);
    $u->setAttribute('jwt_roles', [$role]);
    $u->setAttribute('jwt_school_id', $schoolId);

    return $u;
}

test('catalog endpoints, waitlist, attendance bulk/summary, and daily attendance finalizer work end-to-end', function (): void {
    $ids = setupCompleteFlowSqliteSchema();
    Bus::fake([SendNotificationJob::class]);

    $admin = makeFlowActor(1, 1, 'SCHOOL_ADMIN');
    $lecturer = makeFlowActor(2, 1, 'LECTURER');
    $student1 = makeFlowActor(10, 1, 'STUDENT');

    $this->actingAs($admin, 'api')->getJson('/api/v1/semesters')->assertOk()->assertJsonCount(1, 'items');
    $this->actingAs($admin, 'api')->getJson('/api/v1/courses')->assertOk()->assertJsonCount(1, 'items');
    $this->actingAs($admin, 'api')->getJson('/api/v1/branches')->assertOk()->assertJsonCount(1, 'items');
    $this->actingAs($admin, 'api')->getJson('/api/v1/rooms')->assertOk()->assertJsonCount(1, 'items');
    $this->actingAs($admin, 'api')->getJson('/api/v1/teachers')->assertOk()->assertJsonCount(1, 'items');
    $this->actingAs($admin, 'api')->getJson('/api/v1/classes')->assertOk()->assertJsonCount(2, 'items');

    $this->actingAs($student1, 'api')->getJson('/api/v1/course-registrations/enrolled')->assertOk()->assertJsonCount(1, 'items');
    $this->actingAs($student1, 'api')->getJson('/api/v1/schedules/progress')->assertOk()->assertJsonCount(1, 'items');

    Carbon::setTestNow('2026-09-07 06:30:00');
    $this->actingAs($student1, 'api')
        ->getJson('/api/v1/schedules/next-class')
        ->assertOk()
        ->assertJsonPath('nextClass.classCode', 'INT101_N01');
    Carbon::setTestNow();

    // Waitlist on full class 31 (student 1 joins & leaves)
    $this->actingAs($student1, 'api')
        ->postJson('/api/v1/course-registrations/waitlist', ['classId' => $ids['fullClassUuid']])
        ->assertStatus(201)
        ->assertJsonPath('position', 1);

    $this->actingAs($student1, 'api')
        ->deleteJson("/api/v1/course-registrations/waitlist/{$ids['fullClassUuid']}")
        ->assertOk()
        ->assertJsonPath('removed', true);

    // Lecturer bulk attendance & summary
    $this->actingAs($lecturer, 'api')
        ->getJson("/api/v1/attendance/schedules/{$ids['scheduleUuid']}/records?date=2026-09-07")
        ->assertOk()
        ->assertJsonPath('items.0.status', 'UNRECORDED');

    $this->actingAs($lecturer, 'api')
        ->putJson("/api/v1/attendance/schedules/{$ids['scheduleUuid']}/records/bulk", [
            'attendanceDate' => '2026-09-07',
            'records' => [
                ['studentId' => 20, 'status' => 'PRESENT', 'note' => 'Camera loi'],
            ],
        ])
        ->assertOk()
        ->assertJsonPath('updatedCount', 1);

    $this->actingAs($student1, 'api')
        ->getJson('/api/v1/attendance/summary')
        ->assertOk()
        ->assertJsonPath('items.0.present', 1);

    // Finalize daily attendance for a Monday with missing record marks ABSENT and triggers >20% ban warning
    $this->artisan('lms:finalize-daily-attendance --date=2026-09-14')->assertExitCode(0);
    expect(DB::table('attendance_records')->whereDate('attendance_date', '2026-09-14')->value('status'))->toBe('ABSENT');
    Bus::assertDispatched(SendNotificationJob::class);

    // Admin cancels class 30 -> marks DROPPED & CANCELLED + notifies
    $this->actingAs($admin, 'api')
        ->postJson("/api/v1/classes/{$ids['classUuid']}/cancel")
        ->assertOk()
        ->assertJsonPath('status', 'CANCELLED')
        ->assertJsonPath('droppedStudents', 1);

    expect(CourseClass::query()->find(30)?->status)->toBe('CANCELLED')
        ->and(Enrollment::query()->find(60)?->status)->toBe('DROPPED');
});

test('student academic portal, class grades/lock, R2 class materials, evaluations, change-password, lecturer & admin portals work cleanly', function (): void {
    $ids = setupCompleteFlowSqliteSchema();
    Bus::fake([SendNotificationJob::class]);

    $mockStorage = Mockery::mock(FileStorageServiceInterface::class);
    $mockStorage->shouldReceive('tryGenerateSingleDownloadUrl')->andReturn('https://r2.example.test/file');
    app()->instance(FileStorageServiceInterface::class, $mockStorage);

    $admin = makeFlowActor(1, 1, 'SCHOOL_ADMIN');
    $lecturer = makeFlowActor(2, 1, 'LECTURER');
    $student1 = makeFlowActor(10, 1, 'STUDENT');

    // Student academic endpoints
    $this->actingAs($student1, 'api')->getJson('/api/v1/student/overview')->assertOk()->assertJsonPath('gpa4', 3.7);
    $this->actingAs($student1, 'api')->getJson('/api/v1/academic/grades')->assertOk()->assertJsonCount(1, 'items');
    $this->actingAs($student1, 'api')->getJson('/api/v1/academic/conduct')->assertOk()->assertJsonPath('items.0.conductScore', 92);
    $this->actingAs($student1, 'api')->getJson('/api/v1/academic/scholarships')->assertOk()->assertJsonPath('items.0.scholarshipAmount', 4500000);
    $this->actingAs($student1, 'api')->getJson('/api/v1/academic/achievements')->assertOk()->assertJsonCount(1, 'items');
    $this->actingAs($student1, 'api')->getJson('/api/v1/academic/curriculum')->assertOk()->assertJsonPath('items.0.completionStatus', 'IN_PROGRESS');

    // Class Materials R2
    $upload = ImageUpload::query()->create([
        'image_uploads_id' => (string) Str::uuid(),
        'school_id' => 1,
        'uploaded_by' => 2,
        'object_key' => 'schools/1/materials/slide1.pdf',
        'original_name' => 'slide1.pdf',
        'mime_type' => 'application/pdf',
        'file_size' => 50000,
        'status' => ImageUpload::STATUS_UPLOADED,
    ]);

    $matRes = $this->actingAs($lecturer, 'api')
        ->postJson("/api/v1/classes/{$ids['classUuid']}/materials", [
            'title' => 'Slide Chuong 1',
            'fileUploadId' => $upload->id,
        ])
        ->assertStatus(201)
        ->assertJsonPath('downloadUrl', 'https://r2.example.test/file');

    $this->actingAs($student1, 'api')
        ->getJson("/api/v1/classes/{$ids['classUuid']}/materials")
        ->assertOk()
        ->assertJsonCount(1, 'items');

    $this->actingAs($lecturer, 'api')
        ->deleteJson("/api/v1/classes/{$ids['classUuid']}/materials/{$matRes->json('id')}")
        ->assertOk();

    // Evaluations
    $this->actingAs($student1, 'api')
        ->getJson('/api/v1/evaluations')
        ->assertOk()
        ->assertJsonPath('items.0.hasEvaluated', false);

    $this->actingAs($student1, 'api')
        ->postJson('/api/v1/evaluations', [
            'classId' => $ids['classUuid'],
            'criteria1' => 5,
            'criteria2' => 5,
            'criteria3' => 4,
            'criteria4' => 5,
            'criteria5' => 5,
            'comments' => 'Day rat hay',
        ])
        ->assertStatus(201)
        ->assertJsonPath('averageRating', 4.8);

    $this->actingAs($lecturer, 'api')
        ->getJson('/api/v1/lecturer/evaluations/dashboard')
        ->assertOk()
        ->assertJsonPath('totalResponses', 1);

    // Lecturer Grades + Lock
    $this->actingAs($lecturer, 'api')
        ->putJson("/api/v1/classes/{$ids['classUuid']}/grades", [
            'grades' => [
                ['studentId' => 20, 'attendanceScore' => 10, 'regularScore1' => 9, 'midtermScore' => 8.5, 'finalScore' => 9],
            ],
        ])
        ->assertOk()
        ->assertJsonPath('updatedCount', 1);

    expect(Enrollment::query()->find(60)?->grade_letter)->toBe('A');

    $this->actingAs($lecturer, 'api')
        ->postJson("/api/v1/classes/{$ids['classUuid']}/grades/lock")
        ->assertOk()
        ->assertJsonPath('status', 'COMPLETED');

    // Lecturer portal
    $this->actingAs($lecturer, 'api')->getJson('/api/v1/lecturer/profile')->assertOk()->assertJsonPath('teacherCode', 'GV01');
    $this->actingAs($lecturer, 'api')->getJson('/api/v1/lecturer/dashboard/stats')->assertOk()->assertJsonPath('totalClasses', 2);
    $this->actingAs($lecturer, 'api')
        ->postJson('/api/v1/lecturer/declarations', [
            'semesterId' => $ids['semesterUuid'],
            'declarationType' => 'RESEARCH',
            'title' => 'Bai bao khoa hoc',
            'claimedHours' => 30,
        ])
        ->assertStatus(201);
    $this->actingAs($lecturer, 'api')->getJson('/api/v1/lecturer/declarations')->assertOk()->assertJsonCount(1, 'items');
    $this->actingAs($lecturer, 'api')->getJson('/api/v1/lecturer/salaries?year=2026&month=11')->assertOk()->assertJsonCount(1, 'items');

    // Auth change-password with Http::fake for Keycloak
    Config::set('keycloak.base_url', 'https://auth.example.test');
    Config::set('keycloak.realm', 'lms');
    Config::set('keycloak.admin_password', 'secret-admin');
    Http::fake([
        'https://auth.example.test/realms/lms/protocol/openid-connect/token' => Http::response(['access_token' => 'user-tok'], 200),
        'https://auth.example.test/realms/master/protocol/openid-connect/token' => Http::response(['access_token' => 'admin-tok'], 200),
        'https://auth.example.test/admin/realms/lms/users/kc-sv-1/reset-password' => Http::response([], 204),
    ]);

    $this->actingAs($student1, 'api')
        ->postJson('/api/v1/auth/change-password', [
            'currentPassword' => 'OldPass@123',
            'newPassword' => 'NewPass@123',
            'newPassword_confirmation' => 'NewPass@123',
        ])
        ->assertOk();

    // School Admin Portal Stats + CRUD + Broadcast Notification
    $this->actingAs($admin, 'api')->getJson('/api/v1/school-admin/dashboard/stats')->assertOk()->assertJsonPath('totalStudents', 2);
    $deptRes = $this->actingAs($admin, 'api')
        ->postJson('/api/v1/school-admin/departments', ['code' => 'ATTT', 'name' => 'An toan thong tin'])
        ->assertStatus(201);
    $this->actingAs($admin, 'api')
        ->putJson("/api/v1/school-admin/departments/{$deptRes->json('departments_id')}", ['name' => 'ATTT New'])
        ->assertOk();
    $this->actingAs($admin, 'api')
        ->postJson('/api/v1/school-admin/notifications/broadcast', ['title' => 'Thong bao', 'message' => 'Toan truong'])
        ->assertStatus(202);
});
