<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Jobs\SendNotificationJob;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\Enrollment;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\SchoolBranch;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Chat\ClassChatSyncService;
use App\Services\Contracts\ClassSlotStoreInterface;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use OpenApi\Attributes as OA;

#[OA\Tag(name: 'Academic Catalog', description: 'API endpoints for semesters, courses, branches, rooms, teachers, classes, and schedule progress')]
final class AcademicCatalogController extends Controller
{
    #[OA\Get(path: self::API_PREFIX . '/semesters', operationId: 'listSemesters', tags: ['Academic Catalog'], summary: 'List semesters', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 200, description: 'Semesters retrieved')])]
    public function semesters(Request $request): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);

        $items = Semester::query()
            ->where('school_id', $schoolId)
            ->orderByDesc('start_date')
            ->get()
            ->map(fn (Semester $s): array => [
                'id' => $s->semesters_id,
                'numericId' => $s->id,
                'code' => $s->code,
                'name' => $s->name,
                'startDate' => $s->start_date->toDateString(),
                'endDate' => $s->end_date->toDateString(),
                'isCurrent' => (bool) $s->is_current,
                'academicYearId' => $s->academic_year_id,
            ])
            ->all();

        return response()->json(['items' => $items]);
    }

    #[OA\Get(path: self::API_PREFIX . '/courses', operationId: 'listCourses', tags: ['Academic Catalog'], summary: 'List courses', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 200, description: 'Courses retrieved')])]
    public function courses(Request $request): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);
        $query = Course::query()
            ->where('school_id', $schoolId)
            ->where('is_active', true)
            ->orderBy('code');

        if ($request->filled('departmentId')) {
            $deptParam = (string) $request->query('departmentId');
            $deptId = DB::table('departments')
                ->where('school_id', $schoolId)
                ->where(fn ($q) => ctype_digit($deptParam) ? $q->where('id', (int) $deptParam) : $q->where('departments_id', $deptParam))
                ->value('id');
            if ($deptId !== null) {
                $query->where('department_id', (int) $deptId);
            }
        }

        if ($request->filled('search')) {
            $term = '%'.trim((string) $request->query('search')).'%';
            $query->where(function ($q) use ($term): void {
                $q->where('code', 'like', $term)->orWhere('name', 'like', $term);
            });
        }

        $items = $query->get()->map(fn (Course $c): array => [
            'id' => $c->courses_id,
            'numericId' => $c->id,
            'code' => $c->code,
            'name' => $c->name,
            'credits' => $c->credits,
            'totalPeriods' => $c->total_periods,
            'theoryPeriods' => $c->theory_periods,
            'practicePeriods' => $c->practice_periods,
            'departmentId' => $c->department_id,
        ])->all();

        return response()->json(['items' => $items]);
    }

    #[OA\Get(path: self::API_PREFIX . '/branches', operationId: 'listBranches', tags: ['Academic Catalog'], summary: 'List branches', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 200, description: 'Branches retrieved')])]
    public function branches(Request $request): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);

        $items = SchoolBranch::query()
            ->where('school_id', $schoolId)
            ->where('is_active', true)
            ->orderBy('code')
            ->get()
            ->map(fn (SchoolBranch $b): array => [
                'id' => $b->school_branches_id,
                'numericId' => $b->id,
                'code' => $b->code,
                'name' => $b->name,
                'address' => $b->address,
                'phone' => $b->phone,
            ])
            ->all();

        return response()->json(['items' => $items]);
    }

    #[OA\Get(path: self::API_PREFIX . '/rooms', operationId: 'listRooms', tags: ['Academic Catalog'], summary: 'List rooms', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 200, description: 'Rooms retrieved')])]
    public function rooms(Request $request): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);
        $query = Room::query()
            ->with('school_branch')
            ->where('school_id', $schoolId)
            ->where('is_active', true)
            ->orderBy('code');

        if ($request->filled('branchId')) {
            $branchParam = (string) $request->query('branchId');
            $branchId = SchoolBranch::query()
                ->where('school_id', $schoolId)
                ->where(fn ($q) => ctype_digit($branchParam) ? $q->where('id', (int) $branchParam) : $q->where('school_branches_id', $branchParam))
                ->value('id');
            if ($branchId !== null) {
                $query->where('branch_id', (int) $branchId);
            }
        }

        if ($request->filled('roomType')) {
            $query->where('room_type', strtoupper((string) $request->query('roomType')));
        }

        if ($request->filled('minCapacity')) {
            $query->where('capacity', '>=', max(1, (int) $request->query('minCapacity')));
        }

        $items = $query->get()->map(fn (Room $r): array => [
            'id' => $r->rooms_id,
            'numericId' => $r->id,
            'code' => $r->code,
            'name' => $r->name,
            'building' => $r->building,
            'floor' => $r->floor,
            'capacity' => $r->capacity,
            'roomType' => $r->room_type,
            'branch' => $r->school_branch !== null ? [
                'id' => $r->school_branch->school_branches_id,
                'code' => $r->school_branch->code,
                'name' => $r->school_branch->name,
            ] : null,
        ])->all();

        return response()->json(['items' => $items]);
    }

    #[OA\Get(path: self::API_PREFIX . '/teachers', operationId: 'listTeachers', tags: ['Academic Catalog'], summary: 'List teachers', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 200, description: 'Teachers retrieved')])]
    public function teachers(Request $request): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);
        $query = Teacher::query()
            ->with('user')
            ->where('school_id', $schoolId)
            ->orderBy('teacher_code');

        if ($request->filled('status')) {
            $query->where('status', strtoupper((string) $request->query('status')));
        }

        if ($request->filled('departmentId')) {
            $deptParam = (string) $request->query('departmentId');
            $deptId = DB::table('departments')
                ->where('school_id', $schoolId)
                ->where(fn ($q) => ctype_digit($deptParam) ? $q->where('id', (int) $deptParam) : $q->where('departments_id', $deptParam))
                ->value('id');
            if ($deptId !== null) {
                $query->where('department_id', (int) $deptId);
            }
        }

        $items = $query->get()->map(fn (Teacher $t): array => [
            'id' => $t->teachers_id,
            'numericId' => $t->id,
            'teacherCode' => $t->teacher_code,
            'fullName' => $t->user?->full_name,
            'email' => $t->user?->email,
            'departmentId' => $t->department_id,
            'specialization' => $t->specialization,
            'qualification' => $t->qualification,
            'status' => $t->status,
        ])->all();

        return response()->json(['items' => $items]);
    }

    #[OA\Get(
        path: self::API_PREFIX . '/classes',
        operationId: 'listClasses',
        tags: ['Academic Catalog'],
        summary: 'List classes (automatically scoped to assigned classes for LECTURER)',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')),
            new OA\Parameter(name: 'semesterId', in: 'query', required: false, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'status', in: 'query', required: false, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'mine', in: 'query', required: false, schema: new OA\Schema(type: 'boolean')),
            new OA\Parameter(name: 'teacherId', in: 'query', required: false, schema: new OA\Schema(type: 'string')),
        ],
        responses: [new OA\Response(response: 200, description: 'Classes retrieved')]
    )]
    public function classes(Request $request): JsonResponse
    {
        /** @var User|null $actor */
        $actor = $request->user();
        $schoolId = $this->resolveSchoolId($request);

        $rawRoles = $actor !== null
            ? (array) ($actor->getAttribute('jwt_roles') ?? [$actor->getAttribute('jwt_role')])
            : [];
        $roles = array_map(static fn (mixed $r): string => strtoupper(trim((string) $r)), $rawRoles);
        $isAdmin = in_array('SCHOOL_ADMIN', $roles, true) || in_array('SAAS_ADMIN', $roles, true);
        $isLecturerOnly = in_array('LECTURER', $roles, true) && ! $isAdmin;
        $onlyMine = $isLecturerOnly || filter_var($request->query('mine', false), FILTER_VALIDATE_BOOLEAN);

        $query = CourseClass::query()
            ->with(['course', 'semester', 'teacher.user', 'schedules.room'])
            ->withCount(['enrollments as enrolled_count' => fn ($q) => $q->where('status', 'ENROLLED')])
            ->where('school_id', $schoolId)
            ->orderByDesc('id');

        if ($onlyMine && $actor !== null) {
            $myTeacherId = Teacher::query()
                ->where('school_id', $schoolId)
                ->where('user_id', $actor->id)
                ->value('id');

            if ($myTeacherId === null) {
                return response()->json(['items' => []]);
            }

            $myTeacherIdInt = (int) $myTeacherId;
            $query->where(static function ($q) use ($myTeacherIdInt): void {
                $q->where('teacher_id', $myTeacherIdInt)
                    ->orWhereHas('teachers', static function ($coTeacherQuery) use ($myTeacherIdInt): void {
                        $coTeacherQuery->where('teachers.id', $myTeacherIdInt);
                    });
            });
        } elseif ($request->filled('teacherId')) {
            $teacherParam = (string) $request->query('teacherId');
            $teacherId = Teacher::query()
                ->where('school_id', $schoolId)
                ->where(fn ($q) => ctype_digit($teacherParam) ? $q->where('id', (int) $teacherParam) : $q->where('teachers_id', $teacherParam))
                ->value('id');

            if ($teacherId === null) {
                return response()->json(['items' => []]);
            }

            $teacherIdInt = (int) $teacherId;
            $query->where(static function ($q) use ($teacherIdInt): void {
                $q->where('teacher_id', $teacherIdInt)
                    ->orWhereHas('teachers', static function ($coTeacherQuery) use ($teacherIdInt): void {
                        $coTeacherQuery->where('teachers.id', $teacherIdInt);
                    });
            });
        }

        if ($request->filled('semesterId')) {
            $semParam = (string) $request->query('semesterId');
            $semId = Semester::query()
                ->where('school_id', $schoolId)
                ->where(fn ($q) => ctype_digit($semParam) ? $q->where('id', (int) $semParam) : $q->where('semesters_id', $semParam))
                ->value('id');
            if ($semId !== null) {
                $query->where('semester_id', (int) $semId);
            }
        }

        if ($request->filled('status')) {
            $query->where('status', strtoupper((string) $request->query('status')));
        }

        $items = $query->get()->map(fn (CourseClass $c): array => [
            'id' => $c->classes_id,
            'numericId' => $c->id,
            'code' => $c->code,
            'name' => $c->name,
            'status' => $c->status,
            'maxStudents' => $c->max_students,
            'enrolledCount' => (int) ($c->getAttribute('enrolled_count') ?? 0),
            'course' => [
                'id' => $c->course->courses_id,
                'code' => $c->course->code,
                'name' => $c->course->name,
                'credits' => $c->course->credits,
            ],
            'semester' => [
                'id' => $c->semester->semesters_id,
                'code' => $c->semester->code,
                'name' => $c->semester->name,
            ],
            'teacher' => [
                'id' => $c->teacher->teachers_id,
                'teacherCode' => $c->teacher->teacher_code,
                'fullName' => $c->teacher->user?->full_name,
            ],
            'schedules' => $c->schedules->map(fn (Schedule $s): array => [
                'id' => $s->schedules_id,
                'dayOfWeek' => $s->day_of_week,
                'startPeriod' => $s->start_period,
                'endPeriod' => $s->end_period,
                'roomCode' => $s->room->code,
                'sessionType' => $s->session_type,
            ])->all(),
        ])->all();

        return response()->json(['items' => $items]);
    }

    #[OA\Post(path: self::API_PREFIX . '/classes/{classId}/cancel', operationId: 'cancelClass', tags: ['Classes'], summary: 'Cancel an academic class', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')), new OA\Parameter(name: 'classId', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Class cancelled')])]
    public function cancelClass(
        Request $request,
        string $version,
        string $classId,
        ClassSlotStoreInterface $slotStore,
    ): JsonResponse {
        /** @var User $actor */
        $actor = $request->user();
        $schoolId = $this->resolveSchoolId($request);

        $courseClass = CourseClass::query()
            ->with('teacher')
            ->where('school_id', $schoolId)
            ->where(fn ($q) => ctype_digit($classId) ? $q->where('id', (int) $classId) : $q->where('classes_id', $classId))
            ->first();

        abort_if($courseClass === null, 404, 'Không tìm thấy lớp học phần.');
        abort_if($courseClass->status === 'CANCELLED', 409, 'Lớp học phần này đã bị hủy trước đó.');

        $droppedStudentUserIds = [];

        DB::transaction(function () use ($courseClass, $schoolId, $actor, &$droppedStudentUserIds): void {
            $courseClass->update([
                'status' => 'CANCELLED',
                'updated_by' => $actor->id,
            ]);

            Schedule::query()
                ->where('school_id', $schoolId)
                ->where('class_id', $courseClass->id)
                ->update(['is_active' => false, 'updated_by' => $actor->id]);

            $enrolled = Enrollment::query()
                ->with('student')
                ->where('school_id', $schoolId)
                ->where('class_id', $courseClass->id)
                ->where('status', 'ENROLLED')
                ->get();

            foreach ($enrolled as $enrollment) {
                if ($enrollment->student->user_id > 0) {
                    $droppedStudentUserIds[] = (int) $enrollment->student->user_id;
                }
            }

            if ($enrolled->isNotEmpty()) {
                Enrollment::query()
                    ->where('school_id', $schoolId)
                    ->where('class_id', $courseClass->id)
                    ->where('status', 'ENROLLED')
                    ->update(['status' => 'DROPPED', 'updated_by' => $actor->id]);
            }
        });

        $slotStore->initializeClass((string) $courseClass->classes_id, 0, []);

        $chatSync = app(ClassChatSyncService::class);
        foreach ($droppedStudentUserIds as $uid) {
            $chatSync->removeStudentFromClassGroup($schoolId, $courseClass->id, $uid);
        }

        $notifyUserIds = array_values(array_unique(array_filter(array_merge(
            $droppedStudentUserIds,
            [(int) $courseClass->teacher->user_id],
        ))));

        if ($notifyUserIds !== []) {
            SendNotificationJob::dispatch(
                schoolId: $schoolId,
                recipientUserIds: $notifyUserIds,
                title: "Hủy lớp học phần {$courseClass->code}",
                message: "Lớp học phần {$courseClass->code} ({$courseClass->name}) đã bị hủy do không đủ sĩ số hoặc thay đổi kế hoạch đào tạo.",
                type: 'ENROLLMENT',
                referenceType: 'CLASS',
                referenceId: $courseClass->id,
            );
        }

        return response()->json([
            'id' => $courseClass->classes_id,
            'status' => 'CANCELLED',
            'droppedStudents' => count($droppedStudentUserIds),
        ]);
    }

    #[OA\Get(path: self::API_PREFIX . '/course-registrations/enrolled', operationId: 'listEnrolledCourseRegistrations', tags: ['Course Registrations'], summary: 'List enrolled course registrations for student', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 200, description: 'Enrolled classes retrieved')])]
    public function enrolledRegistrations(Request $request): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $schoolId = $this->resolveSchoolId($request);
        $student = Student::query()->where('school_id', $schoolId)->where('user_id', $actor->id)->first();
        abort_if($student === null, 404, 'Không tìm thấy hồ sơ sinh viên.');

        $query = Enrollment::query()
            ->with(['class.course', 'class.semester', 'class.teacher.user', 'class.schedules.room'])
            ->where('school_id', $schoolId)
            ->where('student_id', $student->id)
            ->where('status', 'ENROLLED')
            ->orderByDesc('enrolled_at');

        if ($request->filled('semesterId')) {
            $semParam = (string) $request->query('semesterId');
            $semId = Semester::query()
                ->where('school_id', $schoolId)
                ->where(fn ($q) => ctype_digit($semParam) ? $q->where('id', (int) $semParam) : $q->where('semesters_id', $semParam))
                ->value('id');
            if ($semId !== null) {
                $query->whereHas('class', fn ($q) => $q->where('semester_id', (int) $semId));
            }
        }

        $items = $query->get()->map(function (Enrollment $e): array {
            $cls = $e->class;

            return [
                'enrollmentId' => $e->enrollments_id,
                'enrollmentType' => $e->enrollment_type,
                'enrolledAt' => $e->enrolled_at->toIso8601String(),
                'classId' => $cls->classes_id,
                'classCode' => $cls->code,
                'className' => $cls->name,
                'course' => [
                    'id' => $cls->course->courses_id,
                    'code' => $cls->course->code,
                    'name' => $cls->course->name,
                    'credits' => $cls->course->credits,
                ],
                'teacherName' => $cls->teacher->user?->full_name,
                'schedules' => $cls->schedules->map(fn (Schedule $s): array => [
                    'id' => $s->schedules_id,
                    'dayOfWeek' => $s->day_of_week,
                    'startPeriod' => $s->start_period,
                    'endPeriod' => $s->end_period,
                    'roomCode' => $s->room->code,
                ])->all(),
            ];
        })->all();

        return response()->json(['items' => $items]);
    }

    #[OA\Get(path: self::API_PREFIX . '/schedules/progress', operationId: 'getScheduleProgress', tags: ['Schedules'], summary: 'Get schedule progress', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 200, description: 'Schedule progress retrieved')])]
    public function scheduleProgress(Request $request): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $schoolId = $this->resolveSchoolId($request);
        $role = strtoupper((string) ($actor->getAttribute('jwt_role') ?: 'STUDENT'));

        $semId = null;
        if ($request->filled('semesterId')) {
            $semParam = (string) $request->query('semesterId');
            $semId = Semester::query()
                ->where('school_id', $schoolId)
                ->where(fn ($q) => ctype_digit($semParam) ? $q->where('id', (int) $semParam) : $q->where('semesters_id', $semParam))
                ->value('id');
        }

        $classIds = [];
        if ($role === 'LECTURER') {
            $teacherId = Teacher::query()->where('school_id', $schoolId)->where('user_id', $actor->id)->value('id');
            if ($teacherId !== null) {
                $classIds = CourseClass::query()
                    ->where('school_id', $schoolId)
                    ->where('teacher_id', (int) $teacherId)
                    ->when($semId !== null, fn ($q) => $q->where('semester_id', (int) $semId))
                    ->pluck('id')
                    ->all();
            }
        } else {
            $studentId = Student::query()->where('school_id', $schoolId)->where('user_id', $actor->id)->value('id');
            if ($studentId !== null) {
                $classIds = Enrollment::query()
                    ->where('school_id', $schoolId)
                    ->where('student_id', (int) $studentId)
                    ->where('status', 'ENROLLED')
                    ->when($semId !== null, fn ($q) => $q->whereHas('class', fn ($cq) => $cq->where('semester_id', (int) $semId)))
                    ->pluck('class_id')
                    ->all();
            }
        }

        if ($classIds === []) {
            return response()->json(['items' => []]);
        }

        $items = Schedule::query()
            ->with(['class.course', 'class.teacher.user', 'room'])
            ->where('school_id', $schoolId)
            ->whereIn('class_id', $classIds)
            ->where('is_active', true)
            ->orderBy('effective_from')
            ->orderBy('day_of_week')
            ->orderBy('start_period')
            ->get()
            ->map(fn (Schedule $s): array => [
                'scheduleId' => $s->schedules_id,
                'classId' => $s->class->classes_id,
                'classCode' => $s->class->code,
                'className' => $s->class->name,
                'courseName' => $s->class->course->name,
                'teacherName' => $s->class->teacher->user?->full_name,
                'roomCode' => $s->room->code,
                'dayOfWeek' => $s->day_of_week,
                'startPeriod' => $s->start_period,
                'endPeriod' => $s->end_period,
                'startTime' => $s->start_time,
                'endTime' => $s->end_time,
                'effectiveFrom' => $s->effective_from->toDateString(),
                'effectiveTo' => $s->effective_to->toDateString(),
                'sessionType' => $s->session_type,
            ])
            ->all();

        return response()->json(['items' => $items]);
    }

    #[OA\Get(path: self::API_PREFIX . '/schedules/next-class', operationId: 'getNextClass', tags: ['Schedules'], summary: 'Get next upcoming class session', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 200, description: 'Next class retrieved')])]
    public function nextClass(Request $request): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $schoolId = $this->resolveSchoolId($request);
        $studentId = Student::query()->where('school_id', $schoolId)->where('user_id', $actor->id)->value('id');
        if ($studentId === null) {
            return response()->json(['nextClass' => null]);
        }

        $classIds = Enrollment::query()
            ->where('school_id', $schoolId)
            ->where('student_id', (int) $studentId)
            ->where('status', 'ENROLLED')
            ->pluck('class_id')
            ->all();

        if ($classIds === []) {
            return response()->json(['nextClass' => null]);
        }

        $schedules = Schedule::query()
            ->with(['class.course', 'class.teacher.user', 'room'])
            ->where('school_id', $schoolId)
            ->whereIn('class_id', $classIds)
            ->where('is_active', true)
            ->get();

        $now = Carbon::now();
        $best = null;
        $bestStart = null;

        for ($offset = 0; $offset <= 7; $offset++) {
            $candidateDate = $now->copy()->startOfDay()->addDays($offset);
            $dayOfWeek = $candidateDate->dayOfWeekIso === 7 ? 8 : ($candidateDate->dayOfWeekIso + 1);

            foreach ($schedules as $s) {
                if ($s->day_of_week !== $dayOfWeek) {
                    continue;
                }
                if ($candidateDate->lt($s->effective_from->copy()->startOfDay()) || $candidateDate->gt($s->effective_to->copy()->endOfDay())) {
                    continue;
                }

                $endDateTime = Carbon::parse($candidateDate->toDateString().' '.$s->end_time);
                if ($endDateTime->lte($now)) {
                    continue;
                }

                $startDateTime = Carbon::parse($candidateDate->toDateString().' '.$s->start_time);
                if ($bestStart === null || $startDateTime->lt($bestStart)) {
                    $bestStart = $startDateTime;
                    $best = [
                        'scheduleId' => $s->schedules_id,
                        'date' => $candidateDate->toDateString(),
                        'dayOfWeek' => $s->day_of_week,
                        'startPeriod' => $s->start_period,
                        'endPeriod' => $s->end_period,
                        'startTime' => $s->start_time,
                        'endTime' => $s->end_time,
                        'classCode' => $s->class->code,
                        'className' => $s->class->name,
                        'courseName' => $s->class->course->name,
                        'roomCode' => $s->room->code,
                        'teacherName' => $s->class->teacher->user?->full_name,
                    ];
                }
            }

            if ($best !== null) {
                break;
            }
        }

        return response()->json(['nextClass' => $best]);
    }

    private function resolveSchoolId(Request $request): int
    {
        /** @var User $user */
        $user = $request->user();

        return (int) ($user->getAttribute('jwt_school_id') ?? $user->school_id);
    }
}
