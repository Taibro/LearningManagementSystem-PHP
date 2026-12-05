<?php

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

function setupAiChatbotSqliteSchema(): void
{
    Config::set('database.default', 'sqlite');
    Config::set('database.connections.sqlite.database', ':memory:');
    DB::purge('sqlite');

    Config::set('services.gemini.api_key', 'test-gemini-key');
    Config::set('services.gemini.model', 'gemini-3.5-flash-lite');
    Config::set('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta');

    $schema = Schema::connection('sqlite');

    $schema->create('schools', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('school_id')->unique();
        $table->string('code')->unique();
        $table->string('name');
        $table->boolean('is_active')->default(true);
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

    $schema->create('students', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('students_id')->unique();
        $table->integer('school_id');
        $table->integer('user_id');
        $table->string('student_code');
        $table->timestamps();
    });

    $schema->create('teachers', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('teachers_id')->unique();
        $table->integer('school_id');
        $table->integer('user_id');
        $table->string('teacher_code')->default('GV001');
        $table->timestamps();
    });

    $schema->create('semesters', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('semesters_id')->unique();
        $table->integer('school_id');
        $table->string('code');
        $table->string('name');
        $table->date('start_date')->nullable();
        $table->date('end_date')->nullable();
        $table->boolean('is_current')->default(true);
        $table->timestamps();
    });

    $schema->create('courses', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('courses_id')->unique();
        $table->integer('school_id');
        $table->string('code');
        $table->string('name');
        $table->integer('credits')->default(3);
        $table->timestamps();
    });

    $schema->create('rooms', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('rooms_id')->unique();
        $table->integer('school_id');
        $table->string('code');
        $table->string('name');
        $table->timestamps();
    });

    $schema->create('classes', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('classes_id')->unique();
        $table->integer('school_id');
        $table->integer('semester_id');
        $table->integer('course_id');
        $table->integer('teacher_id')->nullable();
        $table->string('code');
        $table->string('name');
        $table->integer('max_students')->default(60);
        $table->string('status')->default('OPEN');
        $table->timestamps();
    });

    $schema->create('enrollments', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('enrollments_id')->unique();
        $table->integer('school_id');
        $table->integer('class_id');
        $table->integer('student_id');
        $table->string('status')->default('ENROLLED');
        $table->float('attendance_score')->nullable();
        $table->float('midterm_score')->nullable();
        $table->float('final_score')->nullable();
        $table->float('total_score')->nullable();
        $table->string('grade_letter')->nullable();
        $table->float('grade_point_4')->nullable();
        $table->boolean('is_passed')->nullable();
        $table->timestamps();
    });

    $schema->create('schedules', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('schedules_id')->unique();
        $table->integer('school_id');
        $table->integer('class_id');
        $table->integer('room_id')->nullable();
        $table->integer('day_of_week');
        $table->integer('start_period');
        $table->integer('end_period');
        $table->string('start_time')->nullable();
        $table->string('end_time')->nullable();
        $table->date('effective_from')->nullable();
        $table->date('effective_to')->nullable();
        $table->string('session_type')->default('THEORY');
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    $schema->create('attendance_records', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('attendance_records_id')->unique();
        $table->integer('school_id');
        $table->integer('schedule_id');
        $table->integer('student_id');
        $table->string('status');
        $table->timestamps();
    });

    $schema->create('student_semester_summaries', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('student_semester_summaries_id')->unique();
        $table->integer('school_id');
        $table->integer('student_id');
        $table->integer('semester_id');
        $table->float('gpa_4')->nullable();
        $table->float('gpa_10')->nullable();
        $table->integer('credits_earned')->default(0);
        $table->integer('conduct_score')->nullable();
        $table->string('conduct_rank')->nullable();
        $table->string('academic_rank')->nullable();
        $table->boolean('is_eligible_scholarship')->default(false);
        $table->string('scholarship_type')->nullable();
        $table->timestamps();
    });

    $schema->create('notifications', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('notifications_id')->unique();
        $table->integer('school_id');
        $table->integer('recipient_user_id');
        $table->string('title');
        $table->text('message');
        $table->string('notification_type')->default('SYSTEM');
        $table->boolean('is_read')->default(false);
        $table->timestamp('created_at')->nullable();
    });

    $schema->create('ai_chat_messages', function (Blueprint $table): void {
        $table->bigIncrements('id');
        $table->integer('school_id');
        $table->integer('user_id');
        $table->string('role', 10);
        $table->text('content');
        $table->timestamp('created_at')->nullable();
    });

    $schema->create('departments', function (Blueprint $table): void {
        $table->increments('id');
        $table->integer('school_id');
        $table->string('name');
    });

    $schema->create('school_branches', function (Blueprint $table): void {
        $table->increments('id');
        $table->integer('school_id');
        $table->string('name');
    });

    $schema->create('teacher_declarations', function (Blueprint $table): void {
        $table->increments('id');
        $table->integer('school_id');
        $table->integer('teacher_id');
        $table->string('declaration_type');
        $table->string('title');
        $table->float('claimed_hours')->default(0);
        $table->float('approved_hours')->nullable();
        $table->string('status')->default('PENDING');
        $table->timestamp('created_at')->nullable();
    });

    $schema->create('teacher_salary_sheet', function (Blueprint $table): void {
        $table->increments('id');
        $table->integer('school_id');
        $table->integer('teacher_id');
        $table->integer('month');
        $table->integer('year');
        $table->integer('total_periods_taught')->default(0);
        $table->float('teaching_pay')->default(0);
        $table->float('total_net_salary')->default(0);
        $table->string('status')->default('CONFIRMED');
    });

    $schema->create('teacher_evaluations', function (Blueprint $table): void {
        $table->increments('id');
        $table->integer('school_id');
        $table->integer('class_id');
        $table->integer('student_id');
        $table->float('average_rating');
        $table->text('comments')->nullable();
    });

    $schema->create('timetable_jobs', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('timetable_jobs_id')->unique();
        $table->integer('school_id');
        $table->integer('semester_id');
        $table->string('status');
        $table->text('stats')->nullable();
        $table->text('error_message')->nullable();
        $table->timestamp('created_at')->nullable();
        $table->timestamp('finished_at')->nullable();
        $table->timestamp('published_at')->nullable();
    });
}

function makeAiActor(int $id, int $schoolId, string $role = 'STUDENT', string $name = 'Sinh Vien Test'): User
{
    $user = new User;
    $user->forceFill([
        'id' => $id,
        'users_id' => (string) Str::uuid(),
        'school_id' => $schoolId,
        'email' => "user{$id}@school{$schoolId}.edu.vn",
        'full_name' => $name,
        'is_active' => true,
    ]);
    $user->setAttribute('jwt_role', $role);
    $user->setAttribute('jwt_roles', [$role]);
    $user->setAttribute('jwt_school_id', $schoolId);

    return $user;
}

test('ai chatbot executes strictly scoped function calling tools and returns Vietnamese answer', function (): void {
    setupAiChatbotSqliteSchema();

    DB::table('schools')->insert([
        ['id' => 1, 'school_id' => (string) Str::uuid(), 'code' => 'HUIT', 'name' => 'HUIT'],
        ['id' => 2, 'school_id' => (string) Str::uuid(), 'code' => 'OTHER', 'name' => 'Other School'],
    ]);

    DB::table('users')->insert([
        ['id' => 10, 'users_id' => (string) Str::uuid(), 'school_id' => 1, 'email' => 'sv1@huit.edu.vn', 'full_name' => 'Nguyễn Thành Tài'],
        ['id' => 20, 'users_id' => (string) Str::uuid(), 'school_id' => 1, 'email' => 'gv1@huit.edu.vn', 'full_name' => 'Thầy Giảng Viên'],
        ['id' => 30, 'users_id' => (string) Str::uuid(), 'school_id' => 2, 'email' => 'sv2@other.edu.vn', 'full_name' => 'Sinh Viên Trường Khác'],
    ]);

    DB::table('students')->insert([
        ['id' => 100, 'students_id' => (string) Str::uuid(), 'school_id' => 1, 'user_id' => 10, 'student_code' => '2001220001'],
        ['id' => 200, 'students_id' => (string) Str::uuid(), 'school_id' => 2, 'user_id' => 30, 'student_code' => '9999999999'],
    ]);

    DB::table('teachers')->insert([
        ['id' => 50, 'teachers_id' => (string) Str::uuid(), 'school_id' => 1, 'user_id' => 20],
    ]);

    DB::table('semesters')->insert([
        ['id' => 1, 'semesters_id' => (string) Str::uuid(), 'school_id' => 1, 'code' => 'HK1-2026', 'name' => 'Học kỳ 1 2026-2027'],
    ]);

    DB::table('courses')->insert([
        ['id' => 1, 'courses_id' => (string) Str::uuid(), 'school_id' => 1, 'code' => 'IT101', 'name' => 'Lập trình Web', 'credits' => 3],
        ['id' => 2, 'courses_id' => (string) Str::uuid(), 'school_id' => 2, 'code' => 'SEC999', 'name' => 'Môn Trường Khác', 'credits' => 4],
    ]);

    DB::table('rooms')->insert([
        ['id' => 1, 'rooms_id' => (string) Str::uuid(), 'school_id' => 1, 'code' => 'A204', 'name' => 'Phòng A204'],
    ]);

    DB::table('classes')->insert([
        ['id' => 1, 'classes_id' => (string) Str::uuid(), 'school_id' => 1, 'semester_id' => 1, 'course_id' => 1, 'teacher_id' => 50, 'code' => 'IT101-01', 'name' => 'Lập trình Web - N01', 'status' => 'OPEN'],
        ['id' => 2, 'classes_id' => (string) Str::uuid(), 'school_id' => 2, 'semester_id' => 1, 'course_id' => 2, 'teacher_id' => null, 'code' => 'SEC999-01', 'name' => 'Lớp Trường Khác', 'status' => 'OPEN'],
    ]);

    DB::table('enrollments')->insert([
        ['id' => 1, 'enrollments_id' => (string) Str::uuid(), 'school_id' => 1, 'class_id' => 1, 'student_id' => 100, 'status' => 'ENROLLED', 'total_score' => 8.8, 'grade_letter' => 'A', 'grade_point_4' => 4.0, 'is_passed' => true],
        ['id' => 2, 'enrollments_id' => (string) Str::uuid(), 'school_id' => 2, 'class_id' => 2, 'student_id' => 200, 'status' => 'ENROLLED', 'total_score' => 4.0, 'grade_letter' => 'F', 'grade_point_4' => 0.0, 'is_passed' => false],
    ]);

    DB::table('schedules')->insert([
        ['id' => 1, 'schedules_id' => (string) Str::uuid(), 'school_id' => 1, 'class_id' => 1, 'room_id' => 1, 'day_of_week' => 4, 'start_period' => 1, 'end_period' => 3, 'start_time' => '07:00', 'end_time' => '09:30', 'effective_from' => '2026-09-01', 'effective_to' => '2026-12-31', 'is_active' => true],
        ['id' => 2, 'schedules_id' => (string) Str::uuid(), 'school_id' => 2, 'class_id' => 2, 'room_id' => null, 'day_of_week' => 4, 'start_period' => 4, 'end_period' => 6, 'start_time' => '09:40', 'end_time' => '12:10', 'effective_from' => '2026-09-01', 'effective_to' => '2026-12-31', 'is_active' => true],
    ]);

    DB::table('attendance_records')->insert([
        ['attendance_records_id' => (string) Str::uuid(), 'school_id' => 1, 'schedule_id' => 1, 'student_id' => 100, 'status' => 'PRESENT'],
        ['attendance_records_id' => (string) Str::uuid(), 'school_id' => 1, 'schedule_id' => 1, 'student_id' => 100, 'status' => 'LATE'],
    ]);

    DB::table('student_semester_summaries')->insert([
        ['student_semester_summaries_id' => (string) Str::uuid(), 'school_id' => 1, 'student_id' => 100, 'semester_id' => 1, 'gpa_4' => 3.75, 'gpa_10' => 8.8, 'credits_earned' => 18, 'conduct_score' => 92, 'conduct_rank' => 'Xuất sắc', 'academic_rank' => 'Giỏi'],
    ]);

    DB::table('notifications')->insert([
        ['notifications_id' => (string) Str::uuid(), 'school_id' => 1, 'recipient_user_id' => 10, 'title' => 'Lịch thi cuối kỳ', 'message' => 'Đã công bố lịch thi HK1', 'notification_type' => 'ACADEMIC', 'is_read' => false, 'created_at' => now()],
        ['notifications_id' => (string) Str::uuid(), 'school_id' => 2, 'recipient_user_id' => 30, 'title' => 'Mật khẩu nội bộ trường khác', 'message' => 'Không được lộ', 'notification_type' => 'SYSTEM', 'is_read' => false, 'created_at' => now()],
    ]);

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::sequence()
            ->push([
                'candidates' => [[
                    'content' => [
                        'role' => 'model',
                        'parts' => [
                            ['functionCall' => ['name' => 'get_my_schedule', 'args' => ['day_of_week' => 4]]],
                            ['functionCall' => ['name' => 'get_my_grades', 'args' => []]],
                            ['functionCall' => ['name' => 'get_my_notifications', 'args' => ['limit' => 5]]],
                            ['functionCall' => ['name' => 'get_my_attendance_summary', 'args' => []]],
                        ],
                    ],
                ]],
            ], 200)
            ->push([
                'candidates' => [[
                    'content' => [
                        'role' => 'model',
                        'parts' => [[
                            'text' => 'Thứ 4 bạn học Lập trình Web tại phòng A204 (tiết 1–3), điểm hiện tại là A (8.8).',
                        ]],
                    ],
                ]],
            ], 200),
    ]);

    $student = makeAiActor(10, 1, 'STUDENT', 'Nguyễn Thành Tài');

    $this->actingAs($student, 'api')
        ->postJson('/api/v1/student/ai-chat', [
            'message' => 'Thứ 4 tôi học môn gì, điểm và chuyên cần ra sao?',
        ])
        ->assertOk()
        ->assertJsonPath('reply', 'Thứ 4 bạn học Lập trình Web tại phòng A204 (tiết 1–3), điểm hiện tại là A (8.8).');

    $recorded = Http::recorded();
    expect($recorded)->toHaveCount(2);

    /** @var HttpClientRequest $firstReq */
    $firstReq = $recorded[0][0];
    $firstPayload = $firstReq->data();
    expect($firstReq->header('x-goog-api-key'))->toBe(['test-gemini-key'])
        ->and($firstReq->url())->not->toContain('test-gemini-key')
        ->and((string) ($firstPayload['systemInstruction']['parts'][0]['text'] ?? ''))->toContain('QUY TẮC TỪ CHỐI NGOÀI PHẠM VI')
        ->and($firstPayload['safetySettings'] ?? [])->toHaveCount(4);

    /** @var HttpClientRequest $secondReq */
    $secondReq = $recorded[1][0];
    $payloadJson = json_encode($secondReq->data(), JSON_UNESCAPED_UNICODE);

    expect($payloadJson)->toContain('Lập trình Web')
        ->and($payloadJson)->toContain('A204')
        ->and($payloadJson)->toContain('Lịch thi cuối kỳ')
        ->and($secondReq->body())->not->toContain('"args":[]')
        ->and($secondReq->body())->toContain('"args":{}')
        ->and($payloadJson)->not->toContain('Môn Trường Khác')
        ->and($payloadJson)->not->toContain('Mật khẩu nội bộ trường khác');

    $this->actingAs($student, 'api')
        ->getJson('/api/v1/student/ai-chat/history')
        ->assertOk()
        ->assertJsonCount(2, 'items')
        ->assertJsonPath('items.0.role', 'user')
        ->assertJsonPath('items.1.role', 'model');

    $this->actingAs($student, 'api')
        ->deleteJson('/api/v1/student/ai-chat/history')
        ->assertOk()
        ->assertJsonPath('deletedCount', 2);

    expect(DB::table('ai_chat_messages')->count())->toBe(0);
});

test('ai chatbot enforces authorization, validation, missing api key (503), and upstream rate limits (429)', function (): void {
    setupAiChatbotSqliteSchema();

    $lecturer = makeAiActor(20, 1, 'LECTURER', 'Thầy A');
    $student = makeAiActor(10, 1, 'STUDENT', 'Sinh Viên');

    $this->actingAs($lecturer, 'api')
        ->postJson('/api/v1/student/ai-chat', ['message' => 'Xin chào'])
        ->assertStatus(403);

    $this->actingAs($student, 'api')
        ->postJson('/api/v1/student/ai-chat', ['message' => ''])
        ->assertStatus(422);

    Config::set('services.gemini.api_key', '');
    $this->actingAs($student, 'api')
        ->postJson('/api/v1/student/ai-chat', ['message' => 'Lịch học hôm nay'])
        ->assertStatus(503);

    Config::set('services.gemini.api_key', 'test-gemini-key');
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response(['error' => ['code' => 429]], 429),
    ]);

    $this->actingAs($student, 'api')
        ->postJson('/api/v1/student/ai-chat', ['message' => 'Lịch học hôm nay'])
        ->assertStatus(429);
});

test('lecturer and school admin ai chatbots execute role-scoped tools and enforce isolation and role access', function (): void {
    setupAiChatbotSqliteSchema();

    DB::table('schools')->insert([
        ['id' => 1, 'school_id' => (string) Str::uuid(), 'code' => 'HUIT', 'name' => 'HUIT'],
        ['id' => 2, 'school_id' => (string) Str::uuid(), 'code' => 'OTHER', 'name' => 'Other School'],
    ]);

    DB::table('users')->insert([
        ['id' => 20, 'users_id' => (string) Str::uuid(), 'school_id' => 1, 'email' => 'gv1@huit.edu.vn', 'full_name' => 'Thầy Nguyễn Văn B'],
        ['id' => 30, 'users_id' => (string) Str::uuid(), 'school_id' => 1, 'email' => 'admin1@huit.edu.vn', 'full_name' => 'Quản trị HUIT'],
        ['id' => 40, 'users_id' => (string) Str::uuid(), 'school_id' => 2, 'email' => 'gv2@other.edu.vn', 'full_name' => 'Thầy Trường Khác'],
    ]);

    DB::table('teachers')->insert([
        ['id' => 50, 'teachers_id' => (string) Str::uuid(), 'school_id' => 1, 'user_id' => 20, 'teacher_code' => 'GV050'],
        ['id' => 99, 'teachers_id' => (string) Str::uuid(), 'school_id' => 2, 'user_id' => 40, 'teacher_code' => 'GV099'],
    ]);

    DB::table('students')->insert([
        ['id' => 100, 'students_id' => (string) Str::uuid(), 'school_id' => 1, 'user_id' => 20, 'student_code' => 'SV100'],
    ]);

    DB::table('semesters')->insert([
        ['id' => 1, 'semesters_id' => (string) Str::uuid(), 'school_id' => 1, 'code' => 'HK1-2026', 'name' => 'HK1 2026-2027', 'is_current' => true],
    ]);

    DB::table('courses')->insert([
        ['id' => 1, 'courses_id' => (string) Str::uuid(), 'school_id' => 1, 'code' => 'IT202', 'name' => 'Kiến trúc Phần mềm', 'credits' => 3],
        ['id' => 2, 'courses_id' => (string) Str::uuid(), 'school_id' => 2, 'code' => 'SECRET', 'name' => 'Môn Bí Mật Trường Khác', 'credits' => 3],
    ]);

    DB::table('rooms')->insert([
        ['id' => 1, 'rooms_id' => (string) Str::uuid(), 'school_id' => 1, 'code' => 'B301', 'name' => 'Phòng B301'],
    ]);

    DB::table('classes')->insert([
        ['id' => 1, 'classes_id' => (string) Str::uuid(), 'school_id' => 1, 'semester_id' => 1, 'course_id' => 1, 'teacher_id' => 50, 'code' => 'IT202-01', 'name' => 'KTPM - Nhóm 01', 'max_students' => 50, 'status' => 'OPEN'],
        ['id' => 2, 'classes_id' => (string) Str::uuid(), 'school_id' => 2, 'semester_id' => 1, 'course_id' => 2, 'teacher_id' => 99, 'code' => 'SECRET-01', 'name' => 'Lớp Trường Khác', 'max_students' => 50, 'status' => 'OPEN'],
    ]);

    DB::table('enrollments')->insert([
        ['id' => 1, 'enrollments_id' => (string) Str::uuid(), 'school_id' => 1, 'class_id' => 1, 'student_id' => 100, 'status' => 'ENROLLED'],
    ]);

    DB::table('schedules')->insert([
        ['id' => 1, 'schedules_id' => (string) Str::uuid(), 'school_id' => 1, 'class_id' => 1, 'room_id' => 1, 'day_of_week' => 3, 'start_period' => 7, 'end_period' => 9, 'is_active' => true],
    ]);

    DB::table('teacher_declarations')->insert([
        ['school_id' => 1, 'teacher_id' => 50, 'declaration_type' => 'TEACHING_HOURS', 'title' => 'Giờ dạy thêm KTPM', 'claimed_hours' => 12, 'status' => 'PENDING'],
    ]);

    DB::table('teacher_salary_sheet')->insert([
        ['school_id' => 1, 'teacher_id' => 50, 'month' => 11, 'year' => 2026, 'total_periods_taught' => 45, 'teaching_pay' => 12000000, 'total_net_salary' => 15000000, 'status' => 'PAID'],
    ]);

    DB::table('teacher_evaluations')->insert([
        ['school_id' => 1, 'class_id' => 1, 'student_id' => 100, 'average_rating' => 4.9, 'comments' => 'Giảng rất dễ hiểu'],
    ]);

    DB::table('departments')->insert(['school_id' => 1, 'name' => 'CNTT']);
    DB::table('school_branches')->insert(['school_id' => 1, 'name' => 'Cơ sở chính']);
    DB::table('timetable_jobs')->insert([
        ['timetable_jobs_id' => (string) Str::uuid(), 'school_id' => 1, 'semester_id' => 1, 'status' => 'PUBLISHED'],
    ]);

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::sequence()
            ->push([
                'candidates' => [[
                    'content' => [
                        'role' => 'model',
                        'parts' => [
                            ['functionCall' => ['name' => 'get_teaching_schedule', 'args' => []]],
                            ['functionCall' => ['name' => 'get_my_classes', 'args' => []]],
                            ['functionCall' => ['name' => 'get_my_declarations_and_salary', 'args' => []]],
                            ['functionCall' => ['name' => 'get_my_evaluations', 'args' => []]],
                        ],
                    ],
                ]],
            ], 200)
            ->push([
                'candidates' => [[
                    'content' => [
                        'role' => 'model',
                        'parts' => [['text' => 'Thầy đang dạy lớp KTPM - Nhóm 01 tại phòng B301.']],
                    ],
                ]],
            ], 200)
            ->push([
                'candidates' => [[
                    'content' => [
                        'role' => 'model',
                        'parts' => [
                            ['functionCall' => ['name' => 'get_school_overview', 'args' => []]],
                            ['functionCall' => ['name' => 'get_timetable_jobs_summary', 'args' => []]],
                            ['functionCall' => ['name' => 'get_pending_declarations', 'args' => []]],
                        ],
                    ],
                ]],
            ], 200)
            ->push([
                'candidates' => [[
                    'content' => [
                        'role' => 'model',
                        'parts' => [['text' => 'Trường có 1 giảng viên, 1 lớp mở và 1 khai báo đang chờ duyệt.']],
                    ],
                ]],
            ], 200),
    ]);

    $lecturer = makeAiActor(20, 1, 'LECTURER', 'Thầy Nguyễn Văn B');
    $admin = makeAiActor(30, 1, 'SCHOOL_ADMIN', 'Quản trị HUIT');
    $student = makeAiActor(10, 1, 'STUDENT', 'Sinh Viên');

    // Cross-role enforcement
    $this->actingAs($student, 'api')
        ->postJson('/api/v1/lecturer/ai-chat', ['message' => 'Xem lớp dạy'])
        ->assertStatus(403);
    $this->actingAs($lecturer, 'api')
        ->postJson('/api/v1/school-admin/ai-chat', ['message' => 'Tổng quan trường'])
        ->assertStatus(403);

    // Lecturer AI flow
    $this->actingAs($lecturer, 'api')
        ->postJson('/api/v1/lecturer/ai-chat', ['message' => 'Tuần này tôi dạy lớp nào và lương ra sao?'])
        ->assertOk()
        ->assertJsonPath('reply', 'Thầy đang dạy lớp KTPM - Nhóm 01 tại phòng B301.');

    // School Admin AI flow
    $this->actingAs($admin, 'api')
        ->postJson('/api/v1/school-admin/ai-chat', ['message' => 'Tổng quan trường và các khai báo chờ duyệt?'])
        ->assertOk()
        ->assertJsonPath('reply', 'Trường có 1 giảng viên, 1 lớp mở và 1 khai báo đang chờ duyệt.');

    $recorded = Http::recorded();
    expect($recorded)->toHaveCount(4);

    $lecturerToolPayload = json_encode($recorded[1][0]->data(), JSON_UNESCAPED_UNICODE);
    expect($lecturerToolPayload)->toContain('Kiến trúc Phần mềm')
        ->and($lecturerToolPayload)->toContain('15000000')
        ->and($lecturerToolPayload)->toContain('Giảng rất dễ hiểu')
        ->and($lecturerToolPayload)->not->toContain('Môn Bí Mật Trường Khác');

    $adminToolPayload = json_encode($recorded[3][0]->data(), JSON_UNESCAPED_UNICODE);
    expect($adminToolPayload)->toContain('HK1-2026')
        ->and($adminToolPayload)->toContain('PUBLISHED')
        ->and($adminToolPayload)->toContain('Giờ dạy thêm KTPM')
        ->and($adminToolPayload)->not->toContain('Môn Bí Mật Trường Khác');

    // History & clear for both
    $this->actingAs($lecturer, 'api')
        ->getJson('/api/v1/lecturer/ai-chat/history')
        ->assertOk()
        ->assertJsonCount(2, 'items');

    $this->actingAs($admin, 'api')
        ->deleteJson('/api/v1/school-admin/ai-chat/history')
        ->assertOk()
        ->assertJsonPath('deletedCount', 2);
});
