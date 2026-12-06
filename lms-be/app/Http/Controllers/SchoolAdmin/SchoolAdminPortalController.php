<?php

namespace App\Http\Controllers\SchoolAdmin;

use App\Http\Controllers\Controller;
use App\Jobs\SendNotificationJob;
use App\Models\AcademicYear;
use App\Models\AttendanceRecord;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Notification;
use App\Models\Role;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\School;
use App\Models\SchoolBranch;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentSemesterSummary;
use App\Models\Teacher;
use App\Models\User;
use App\Models\UserRole;
use App\Services\Auth\KeycloakAuthService;
use App\Support\TenantCache;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use OpenApi\Attributes as OA;

#[OA\Tag(name: 'School Admin', description: 'API endpoints for school administration (departments, branches, rooms, academic years, semesters, courses, classes, schedules, users, students, teachers, enrollments, attendance, grades, notifications, settings)')]
final class SchoolAdminPortalController extends Controller
{
    public function __construct(
        private readonly KeycloakAuthService $keycloak,
    ) {}
    #[OA\Get(path: self::API_PREFIX . '/school-admin/dashboard/stats', operationId: 'getSchoolAdminDashboardStats', tags: ['School Admin'], summary: 'Get school admin dashboard statistics', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 200, description: 'Stats retrieved')])]
    public function dashboardStats(Request $request): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);

        return response()->json([
            'totalStudents' => Student::query()->where('school_id', $schoolId)->count(),
            'totalTeachers' => Teacher::query()->where('school_id', $schoolId)->where('status', 'ACTIVE')->count(),
            'totalCourses' => Course::query()->where('school_id', $schoolId)->where('is_active', true)->count(),
            'totalClasses' => CourseClass::query()->where('school_id', $schoolId)->count(),
            'activeEnrollments' => Enrollment::query()->where('school_id', $schoolId)->where('status', 'ENROLLED')->count(),
            'totalRooms' => Room::query()->where('school_id', $schoolId)->where('is_active', true)->count(),
        ]);
    }

    // ---- Departments ----
    #[OA\Get(path: self::API_PREFIX . '/departments', operationId: 'listDepartments', tags: ['School Admin'], summary: 'List departments', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 200, description: 'Departments retrieved')])]
    public function departments(Request $request): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);

        return response()->json([
            'items' => Department::query()->where('school_id', $schoolId)->orderBy('code')->get(),
        ]);
    }

    #[OA\Post(path: self::API_PREFIX . '/departments', operationId: 'createDepartment', tags: ['School Admin'], summary: 'Create department', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 201, description: 'Department created')])]
    public function storeDepartment(Request $request): JsonResponse
    {
        [$schoolId, $actor] = $this->resolveContext($request);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'isActive' => ['sometimes', 'boolean'],
        ]);

        $dept = Department::query()->create([
            'departments_id' => (string) Str::uuid(),
            'school_id' => $schoolId,
            'code' => strtoupper(trim((string) $data['code'])),
            'name' => trim((string) $data['name']),
            'description' => $data['description'] ?? null,
            'is_active' => $data['isActive'] ?? true,
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
        ]);

        return response()->json($dept, 201);
    }

    #[OA\Put(path: self::API_PREFIX . '/departments/{id}', operationId: 'updateDepartment', tags: ['School Admin'], summary: 'Update department', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')), new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Department updated')])]
    public function updateDepartment(Request $request, string $version, string $id): JsonResponse
    {
        [$schoolId, $actor] = $this->resolveContext($request);
        $dept = $this->findScoped(Department::class, 'departments_id', $id, $schoolId, 'khoa/bộ môn');

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'isActive' => ['sometimes', 'boolean'],
        ]);

        $dept->update([
            'name' => $data['name'] ?? $dept->name,
            'description' => array_key_exists('description', $data) ? $data['description'] : $dept->description,
            'is_active' => $data['isActive'] ?? $dept->is_active,
            'updated_by' => $actor->id,
        ]);

        return response()->json($dept->fresh());
    }

    #[OA\Delete(path: self::API_PREFIX . '/departments/{id}', operationId: 'deleteDepartment', tags: ['School Admin'], summary: 'Delete department', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')), new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Department deleted')])]
    public function destroyDepartment(Request $request, string $version, string $id): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);
        $dept = $this->findScoped(Department::class, 'departments_id', $id, $schoolId, 'khoa/bộ môn');
        $dept->delete();

        return response()->json(['message' => 'Đã xóa khoa/bộ môn thành công.']);
    }

    // ---- School Branches ----
    #[OA\Get(path: self::API_PREFIX . '/school-admin/branches', operationId: 'listAdminBranches', tags: ['School Admin'], summary: 'List branches', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 200, description: 'Branches retrieved')])]
    public function branches(Request $request): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);

        return response()->json([
            'items' => SchoolBranch::query()->where('school_id', $schoolId)->orderBy('code')->get(),
        ]);
    }

    #[OA\Post(path: self::API_PREFIX . '/branches', operationId: 'createBranch', tags: ['School Admin'], summary: 'Create branch', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 201, description: 'Branch created')])]
    public function storeBranch(Request $request): JsonResponse
    {
        [$schoolId, $actor] = $this->resolveContext($request);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:30'],
            'isActive' => ['sometimes', 'boolean'],
        ]);

        $branch = SchoolBranch::query()->create([
            'school_branches_id' => (string) Str::uuid(),
            'school_id' => $schoolId,
            'code' => strtoupper(trim((string) $data['code'])),
            'name' => trim((string) $data['name']),
            'address' => $data['address'] ?? null,
            'phone' => $data['phone'] ?? null,
            'is_active' => $data['isActive'] ?? true,
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
        ]);

        return response()->json($branch, 201);
    }

    #[OA\Put(path: self::API_PREFIX . '/branches/{id}', operationId: 'updateBranch', tags: ['School Admin'], summary: 'Update branch', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')), new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Branch updated')])]
    public function updateBranch(Request $request, string $version, string $id): JsonResponse
    {
        [$schoolId, $actor] = $this->resolveContext($request);
        $branch = $this->findScoped(SchoolBranch::class, 'school_branches_id', $id, $schoolId, 'cơ sở');

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:30'],
            'isActive' => ['sometimes', 'boolean'],
        ]);

        $branch->update([
            'name' => $data['name'] ?? $branch->name,
            'address' => array_key_exists('address', $data) ? $data['address'] : $branch->address,
            'phone' => array_key_exists('phone', $data) ? $data['phone'] : $branch->phone,
            'is_active' => $data['isActive'] ?? $branch->is_active,
            'updated_by' => $actor->id,
        ]);

        return response()->json($branch->fresh());
    }

    #[OA\Delete(path: self::API_PREFIX . '/branches/{id}', operationId: 'deleteBranch', tags: ['School Admin'], summary: 'Delete branch', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')), new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Branch deleted')])]
    public function destroyBranch(Request $request, string $version, string $id): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);
        $branch = $this->findScoped(SchoolBranch::class, 'school_branches_id', $id, $schoolId, 'cơ sở');
        $branch->delete();

        return response()->json(['message' => 'Đã xóa cơ sở thành công.']);
    }

    // ---- Rooms ----
    #[OA\Get(path: self::API_PREFIX . '/school-admin/rooms', operationId: 'listAdminRooms', tags: ['School Admin'], summary: 'List rooms', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 200, description: 'Rooms retrieved')])]
    public function rooms(Request $request): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);

        return response()->json([
            'items' => Room::query()->where('school_id', $schoolId)->orderBy('code')->get(),
        ]);
    }

    #[OA\Post(path: self::API_PREFIX . '/rooms', operationId: 'createRoom', tags: ['School Admin'], summary: 'Create room', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 201, description: 'Room created')])]
    public function storeRoom(Request $request): JsonResponse
    {
        [$schoolId, $actor] = $this->resolveContext($request);
        $data = $request->validate([
            'branchId' => ['nullable', 'integer'],
            'code' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'building' => ['nullable', 'string', 'max:100'],
            'floor' => ['nullable', 'integer'],
            'capacity' => ['required', 'integer', 'min:1'],
            'roomType' => ['required', 'string', 'in:LECTURE,LAB,HALL'],
            'isActive' => ['sometimes', 'boolean'],
        ]);

        $room = Room::query()->create([
            'rooms_id' => (string) Str::uuid(),
            'school_id' => $schoolId,
            'branch_id' => $data['branchId'] ?? null,
            'code' => strtoupper(trim((string) $data['code'])),
            'name' => trim((string) $data['name']),
            'building' => $data['building'] ?? null,
            'floor' => $data['floor'] ?? null,
            'capacity' => (int) $data['capacity'],
            'room_type' => strtoupper((string) $data['roomType']),
            'is_active' => $data['isActive'] ?? true,
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
        ]);

        return response()->json($room, 201);
    }

    #[OA\Put(path: self::API_PREFIX . '/rooms/{id}', operationId: 'updateRoom', tags: ['School Admin'], summary: 'Update room', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')), new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Room updated')])]
    public function updateRoom(Request $request, string $version, string $id): JsonResponse
    {
        [$schoolId, $actor] = $this->resolveContext($request);
        $room = $this->findScoped(Room::class, 'rooms_id', $id, $schoolId, 'phòng học');

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'capacity' => ['sometimes', 'required', 'integer', 'min:1'],
            'roomType' => ['sometimes', 'required', 'string', 'in:LECTURE,LAB,HALL'],
            'isActive' => ['sometimes', 'boolean'],
        ]);

        $room->update([
            'name' => $data['name'] ?? $room->name,
            'capacity' => isset($data['capacity']) ? (int) $data['capacity'] : $room->capacity,
            'room_type' => isset($data['roomType']) ? strtoupper((string) $data['roomType']) : $room->room_type,
            'is_active' => $data['isActive'] ?? $room->is_active,
            'updated_by' => $actor->id,
        ]);

        return response()->json($room->fresh());
    }

    #[OA\Delete(path: self::API_PREFIX . '/rooms/{id}', operationId: 'deleteRoom', tags: ['School Admin'], summary: 'Delete room', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')), new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Room deleted')])]
    public function destroyRoom(Request $request, string $version, string $id): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);
        $room = $this->findScoped(Room::class, 'rooms_id', $id, $schoolId, 'phòng học');
        $room->delete();

        return response()->json(['message' => 'Đã xóa phòng học thành công.']);
    }

    // ---- Academic Years ----
    #[OA\Get(path: self::API_PREFIX . '/academic-years', operationId: 'listAcademicYears', tags: ['School Admin'], summary: 'List academic years', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 200, description: 'Academic years retrieved')])]
    public function academicYears(Request $request): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);

        return response()->json([
            'items' => AcademicYear::query()->where('school_id', $schoolId)->orderByDesc('start_date')->get(),
        ]);
    }

    #[OA\Post(path: self::API_PREFIX . '/academic-years', operationId: 'createAcademicYear', tags: ['School Admin'], summary: 'Create academic year', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 201, description: 'Academic year created')])]
    public function storeAcademicYear(Request $request): JsonResponse
    {
        [$schoolId, $actor] = $this->resolveContext($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'startDate' => ['required', 'date'],
            'endDate' => ['required', 'date', 'after:startDate'],
            'isCurrent' => ['sometimes', 'boolean'],
        ]);

        $year = AcademicYear::query()->create([
            'academic_years_id' => (string) Str::uuid(),
            'school_id' => $schoolId,
            'name' => trim((string) $data['name']),
            'start_date' => $data['startDate'],
            'end_date' => $data['endDate'],
            'is_current' => $data['isCurrent'] ?? false,
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
        ]);

        return response()->json($year, 201);
    }

    #[OA\Put(path: self::API_PREFIX . '/academic-years/{id}', operationId: 'updateAcademicYear', tags: ['School Admin'], summary: 'Update academic year', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')), new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Academic year updated')])]
    public function updateAcademicYear(Request $request, string $version, string $id): JsonResponse
    {
        [$schoolId, $actor] = $this->resolveContext($request);
        $year = $this->findScoped(AcademicYear::class, 'academic_years_id', $id, $schoolId, 'năm học');

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'isCurrent' => ['sometimes', 'boolean'],
        ]);

        $year->update([
            'name' => $data['name'] ?? $year->name,
            'is_current' => $data['isCurrent'] ?? $year->is_current,
            'updated_by' => $actor->id,
        ]);

        return response()->json($year->fresh());
    }

    #[OA\Delete(path: self::API_PREFIX . '/academic-years/{id}', operationId: 'deleteAcademicYear', tags: ['School Admin'], summary: 'Delete academic year', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')), new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Academic year deleted')])]
    public function destroyAcademicYear(Request $request, string $version, string $id): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);
        $year = $this->findScoped(AcademicYear::class, 'academic_years_id', $id, $schoolId, 'năm học');
        $year->delete();

        return response()->json(['message' => 'Đã xóa năm học thành công.']);
    }

    // ---- Semesters ----
    #[OA\Get(path: self::API_PREFIX . '/school-admin/semesters', operationId: 'listAdminSemesters', tags: ['School Admin'], summary: 'List semesters', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 200, description: 'Semesters retrieved')])]
    public function semesters(Request $request): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);

        return response()->json([
            'items' => Semester::query()->where('school_id', $schoolId)->orderByDesc('start_date')->get(),
        ]);
    }

    #[OA\Post(path: self::API_PREFIX . '/semesters', operationId: 'createSemester', tags: ['School Admin'], summary: 'Create semester', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 201, description: 'Semester created')])]
    public function storeSemester(Request $request): JsonResponse
    {
        [$schoolId, $actor] = $this->resolveContext($request);
        $data = $request->validate([
            'academicYearId' => ['required', 'integer'],
            'code' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'startDate' => ['required', 'date'],
            'endDate' => ['required', 'date', 'after:startDate'],
            'isCurrent' => ['sometimes', 'boolean'],
        ]);

        $semester = Semester::query()->create([
            'semesters_id' => (string) Str::uuid(),
            'school_id' => $schoolId,
            'academic_year_id' => (int) $data['academicYearId'],
            'code' => strtoupper(trim((string) $data['code'])),
            'name' => trim((string) $data['name']),
            'start_date' => $data['startDate'],
            'end_date' => $data['endDate'],
            'is_current' => $data['isCurrent'] ?? false,
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
        ]);

        return response()->json($semester, 201);
    }

    #[OA\Put(path: self::API_PREFIX . '/semesters/{id}', operationId: 'updateSemester', tags: ['School Admin'], summary: 'Update semester', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')), new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Semester updated')])]
    public function updateSemester(Request $request, string $version, string $id): JsonResponse
    {
        [$schoolId, $actor] = $this->resolveContext($request);
        $semester = $this->findScoped(Semester::class, 'semesters_id', $id, $schoolId, 'học kỳ');

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'isCurrent' => ['sometimes', 'boolean'],
        ]);

        $semester->update([
            'name' => $data['name'] ?? $semester->name,
            'is_current' => $data['isCurrent'] ?? $semester->is_current,
            'updated_by' => $actor->id,
        ]);

        return response()->json($semester->fresh());
    }

    #[OA\Delete(path: self::API_PREFIX . '/semesters/{id}', operationId: 'deleteSemester', tags: ['School Admin'], summary: 'Delete semester', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')), new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Semester deleted')])]
    public function destroySemester(Request $request, string $version, string $id): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);
        $semester = $this->findScoped(Semester::class, 'semesters_id', $id, $schoolId, 'học kỳ');
        $semester->delete();

        return response()->json(['message' => 'Đã xóa học kỳ thành công.']);
    }

    // ---- Courses ----
    #[OA\Get(path: self::API_PREFIX . '/school-admin/courses', operationId: 'listAdminCourses', tags: ['School Admin'], summary: 'List courses', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 200, description: 'Courses retrieved')])]
    public function courses(Request $request): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);

        return response()->json([
            'items' => Course::query()->where('school_id', $schoolId)->orderBy('code')->get(),
        ]);
    }

    #[OA\Post(path: self::API_PREFIX . '/courses', operationId: 'createCourse', tags: ['School Admin'], summary: 'Create course', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 201, description: 'Course created')])]
    public function storeCourse(Request $request): JsonResponse
    {
        [$schoolId, $actor] = $this->resolveContext($request);
        $data = $request->validate([
            'departmentId' => ['nullable', 'integer'],
            'code' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'credits' => ['required', 'integer', 'min:1', 'max:20'],
            'totalPeriods' => ['required', 'integer', 'min:1'],
            'theoryPeriods' => ['required', 'integer', 'min:0'],
            'practicePeriods' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string'],
            'isActive' => ['sometimes', 'boolean'],
        ]);

        $course = Course::query()->create([
            'courses_id' => (string) Str::uuid(),
            'school_id' => $schoolId,
            'department_id' => $data['departmentId'] ?? null,
            'code' => strtoupper(trim((string) $data['code'])),
            'name' => trim((string) $data['name']),
            'credits' => (int) $data['credits'],
            'total_periods' => (int) $data['totalPeriods'],
            'theory_periods' => (int) $data['theoryPeriods'],
            'practice_periods' => (int) $data['practicePeriods'],
            'description' => $data['description'] ?? null,
            'is_active' => $data['isActive'] ?? true,
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
        ]);

        return response()->json($course, 201);
    }

    #[OA\Put(path: self::API_PREFIX . '/courses/{id}', operationId: 'updateCourse', tags: ['School Admin'], summary: 'Update course', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')), new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Course updated')])]
    public function updateCourse(Request $request, string $version, string $id): JsonResponse
    {
        [$schoolId, $actor] = $this->resolveContext($request);
        $course = $this->findScoped(Course::class, 'courses_id', $id, $schoolId, 'môn học');

        $data = $request->validate([
            'departmentId' => ['nullable'],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'credits' => ['sometimes', 'required', 'integer', 'min:1', 'max:20'],
            'totalPeriods' => ['sometimes', 'integer', 'min:1', 'max:300'],
            'theoryPeriods' => ['sometimes', 'integer', 'min:0', 'max:300'],
            'practicePeriods' => ['sometimes', 'integer', 'min:0', 'max:300'],
            'pricePerCredit' => ['sometimes', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
            'isActive' => ['sometimes', 'boolean'],
        ]);

        $departmentId = $course->department_id;
        if (array_key_exists('departmentId', $data)) {
            $departmentId = $data['departmentId']
                ? $this->findScoped(Department::class, 'departments_id', (string) $data['departmentId'], $schoolId, 'khoa/bộ môn')->id
                : null;
        }

        $course->update([
            'department_id' => $departmentId,
            'name' => $data['name'] ?? $course->name,
            'credits' => isset($data['credits']) ? (int) $data['credits'] : $course->credits,
            'total_periods' => isset($data['totalPeriods']) ? (int) $data['totalPeriods'] : $course->total_periods,
            'theory_periods' => isset($data['theoryPeriods']) ? (int) $data['theoryPeriods'] : $course->theory_periods,
            'practice_periods' => isset($data['practicePeriods']) ? (int) $data['practicePeriods'] : $course->practice_periods,
            'price_per_credit' => isset($data['pricePerCredit']) ? (float) $data['pricePerCredit'] : $course->price_per_credit,
            'description' => array_key_exists('description', $data) ? $data['description'] : $course->description,
            'is_active' => $data['isActive'] ?? $course->is_active,
            'updated_by' => $actor->id,
        ]);

        return response()->json($course->fresh());
    }

    #[OA\Delete(path: self::API_PREFIX . '/courses/{id}', operationId: 'deleteCourse', tags: ['School Admin'], summary: 'Delete course', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')), new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Course deleted')])]
    public function destroyCourse(Request $request, string $version, string $id): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);
        $course = $this->findScoped(Course::class, 'courses_id', $id, $schoolId, 'môn học');
        $course->delete();

        return response()->json(['message' => 'Đã xóa môn học thành công.']);
    }

    // ---- Roles & Users ----
    public function roles(): JsonResponse
    {
        return response()->json([
            'items' => Role::query()->orderBy('name')->get(['id', 'role_id', 'name', 'description']),
        ]);
    }

    #[OA\Get(path: self::API_PREFIX . '/users', operationId: 'listUsers', tags: ['School Admin'], summary: 'List school users', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 200, description: 'Users retrieved')])]
    public function users(Request $request): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);

        return response()->json([
            'items' => User::query()
                ->with([
                    'roles:id,name',
                    'student:id,user_id,student_code',
                    'teacher:id,user_id,teacher_code',
                ])
                ->where('school_id', $schoolId)
                ->orderByDesc('id')
                ->get(['id', 'users_id', 'email', 'full_name', 'phone', 'is_active', 'created_at']),
        ]);
    }

    public function storeUser(Request $request): JsonResponse
    {
        [$schoolId, $actor] = $this->resolveContext($request);
        $school = School::query()->findOrFail($schoolId);

        $data = $request->validate([
            'fullName' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:6', 'max:128'],
            'roleName' => ['required', 'string', Rule::in(['SCHOOL_ADMIN', 'LECTURER', 'STUDENT'])],
            'userCode' => ['nullable', 'string', 'max:50'],
            'isActive' => ['sometimes', 'boolean'],
        ]);

        $email = strtolower(trim((string) $data['email']));
        $fullName = trim((string) $data['fullName']);
        $roleName = strtoupper((string) $data['roleName']);
        $userCode = trim((string) ($data['userCode'] ?? '')) ?: strtoupper(Str::before($email, '@'));

        $keycloakId = $this->keycloak->provisionUserInKeycloak(
            $email,
            $email,
            $fullName,
            (string) $data['password'],
            $roleName,
            $school,
            $userCode,
        );

        $user = DB::transaction(function () use ($schoolId, $actor, $data, $email, $fullName, $roleName, $keycloakId): User {
            $newUser = User::query()->create([
                'users_id' => (string) Str::uuid(),
                'school_id' => $schoolId,
                'keycloak_id' => $keycloakId,
                'email' => $email,
                'password_hash' => Hash::make((string) $data['password']),
                'full_name' => $fullName,
                'phone' => $data['phone'] ?? null,
                'is_active' => $data['isActive'] ?? true,
                'is_verified' => true,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $this->assignRoleToUser($newUser, $roleName, $schoolId, $actor->id);

            return $newUser;
        });

        return response()->json(
            $user->load(['roles:id,name', 'student:id,user_id,student_code', 'teacher:id,user_id,teacher_code']),
            201
        );
    }

    public function updateUser(Request $request, string $version, string $id): JsonResponse
    {
        [$schoolId, $actor] = $this->resolveContext($request);
        $target = $this->findScoped(User::class, 'users_id', $id, $schoolId, 'người dùng');

        $data = $request->validate([
            'fullName' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($target->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'isActive' => ['sometimes', 'boolean'],
            'roleName' => ['nullable', 'string', Rule::in(['SCHOOL_ADMIN', 'LECTURER', 'STUDENT'])],
            'password' => ['nullable', 'string', 'min:6', 'max:128'],
        ]);

        $target->update([
            'full_name' => isset($data['fullName']) ? trim((string) $data['fullName']) : $target->full_name,
            'email' => isset($data['email']) ? strtolower(trim((string) $data['email'])) : $target->email,
            'phone' => array_key_exists('phone', $data) ? $data['phone'] : $target->phone,
            'is_active' => array_key_exists('isActive', $data) ? (bool) $data['isActive'] : $target->is_active,
            'updated_by' => $actor->id,
        ]);

        if (! empty($data['roleName'])) {
            $this->syncUserRole($target, strtoupper((string) $data['roleName']), $schoolId, $actor->id);
        }

        if (array_key_exists('isActive', $data)) {
            $this->keycloak->adminSetUserEnabled($target, (bool) $data['isActive']);
        }

        if (! empty($data['password'])) {
            $this->keycloak->adminResetPassword($target, (string) $data['password']);
        }

        TenantCache::bumpUser((int) $target->id);

        return response()->json(
            $target->fresh()->load(['roles:id,name', 'student:id,user_id,student_code', 'teacher:id,user_id,teacher_code'])
        );
    }

    public function resetUserPassword(Request $request, string $version, string $id): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);
        $target = $this->findScoped(User::class, 'users_id', $id, $schoolId, 'người dùng');

        $data = $request->validate([
            'newPassword' => ['nullable', 'string', 'min:6', 'max:128'],
        ]);

        $newPassword = trim((string) ($data['newPassword'] ?? '')) ?: 'Huit@2026';
        $this->keycloak->adminResetPassword($target, $newPassword);

        return response()->json([
            'message' => 'Đã cấp lại mật khẩu thành công.',
            'newPassword' => $newPassword,
        ]);
    }

    public function destroyUser(Request $request, string $version, string $id): JsonResponse
    {
        [$schoolId, $actor] = $this->resolveContext($request);
        $target = $this->findScoped(User::class, 'users_id', $id, $schoolId, 'người dùng');

        abort_if((int) $actor->id === (int) $target->id, 422, 'Không thể tự xóa tài khoản đang đăng nhập.');

        try {
            DB::transaction(function () use ($target, $schoolId): void {
                $student = Student::query()->where('school_id', $schoolId)->where('user_id', $target->id)->first();
                if ($student !== null) {
                    if (Enrollment::query()->where('student_id', $student->id)->exists()) {
                        abort(422, 'Không thể xóa tài khoản sinh viên đã có dữ liệu đăng ký học phần. Hãy khóa tài khoản thay thế.');
                    }
                    StudentSemesterSummary::query()->where('student_id', $student->id)->delete();
                    AttendanceRecord::query()->where('student_id', $student->id)->delete();
                    $student->delete();
                }

                $teacher = Teacher::query()->where('school_id', $schoolId)->where('user_id', $target->id)->first();
                if ($teacher !== null) {
                    if (CourseClass::query()->where('teacher_id', $teacher->id)->exists()) {
                        abort(422, 'Không thể xóa tài khoản giảng viên đang phụ trách lớp học phần. Hãy khóa tài khoản thay thế.');
                    }
                    $teacher->delete();
                }

                Notification::query()->where('recipient_user_id', $target->id)->delete();
                UserRole::query()->where('user_id', $target->id)->delete();
                $target->delete();
            });
        } catch (QueryException) {
            return response()->json([
                'message' => 'Tài khoản đang gắn với dữ liệu học vụ/tin nhắn nên không thể xóa hoàn toàn. Vui lòng dùng nút Khóa tài khoản.',
            ], 422);
        }

        $this->keycloak->adminDeleteKeycloakUser($target);
        TenantCache::bumpUser((int) $target->id);

        return response()->json(['message' => 'Đã xóa tài khoản thành công.']);
    }

    #[OA\Patch(path: self::API_PREFIX . '/users/{id}/status', operationId: 'updateUserStatus', tags: ['School Admin'], summary: 'Activate or deactivate a user', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')), new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'User status updated')])]
    public function updateUserStatus(Request $request, string $version, string $id): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);
        $target = $this->findScoped(User::class, 'users_id', $id, $schoolId, 'người dùng');

        $data = $request->validate(['isActive' => ['required', 'boolean']]);
        $target->update(['is_active' => (bool) $data['isActive']]);
        $this->keycloak->adminSetUserEnabled($target, (bool) $data['isActive']);
        TenantCache::bumpUser((int) $target->id);

        return response()->json([
            'id' => $target->users_id,
            'isActive' => $target->is_active,
        ]);
    }

    // ---- Students ----
    #[OA\Get(path: self::API_PREFIX . '/students', operationId: 'listStudents', tags: ['School Admin'], summary: 'List students', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 200, description: 'Students retrieved')])]
    public function students(Request $request): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);

        return response()->json([
            'items' => Student::query()
                ->with([
                    'user:id,users_id,email,full_name,phone,is_active',
                    'department:id,departments_id,code,name',
                ])
                ->where('school_id', $schoolId)
                ->orderBy('student_code')
                ->get(),
        ]);
    }

    public function studentDetail(Request $request, string $version, string $id): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);
        $student = $this->findScoped(Student::class, 'students_id', $id, $schoolId, 'sinh viên');
        $student->load([
            'user:id,users_id,email,full_name,phone,is_active,created_at',
            'department:id,departments_id,code,name',
        ]);

        $enrollments = Enrollment::query()
            ->with(['class.course', 'class.semester'])
            ->where('school_id', $schoolId)
            ->where('student_id', $student->id)
            ->orderByDesc('id')
            ->get();

        $summaries = StudentSemesterSummary::query()
            ->with('semester:id,semesters_id,code,name')
            ->where('school_id', $schoolId)
            ->where('student_id', $student->id)
            ->orderByDesc('id')
            ->get();

        $attCounts = AttendanceRecord::query()
            ->where('school_id', $schoolId)
            ->where('student_id', $student->id)
            ->selectRaw("
                COUNT(*) FILTER (WHERE status = 'PRESENT') as present,
                COUNT(*) FILTER (WHERE status = 'LATE') as late,
                COUNT(*) FILTER (WHERE status = 'ABSENT') as absent,
                COUNT(*) FILTER (WHERE status = 'EXCUSED') as excused
            ")
            ->first();

        return response()->json([
            'student' => $student,
            'enrollments' => $enrollments,
            'summaries' => $summaries,
            'attendanceSummary' => [
                'present' => (int) ($attCounts->present ?? 0),
                'late' => (int) ($attCounts->late ?? 0),
                'absent' => (int) ($attCounts->absent ?? 0),
                'excused' => (int) ($attCounts->excused ?? 0),
            ],
        ]);
    }

    public function storeStudent(Request $request): JsonResponse
    {
        [$schoolId, $actor] = $this->resolveContext($request);
        $school = School::query()->findOrFail($schoolId);

        $data = $request->validate([
            'studentCode' => ['required', 'string', 'max:50'],
            'fullName' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:30'],
            'departmentId' => ['nullable'],
            'gender' => ['nullable', Rule::in(['MALE', 'FEMALE', 'OTHER'])],
            'dateOfBirth' => ['nullable', 'date'],
            'address' => ['nullable', 'string', 'max:500'],
            'administrativeclass' => ['nullable', 'string', 'max:100'],
            'major' => ['nullable', 'string', 'max:255'],
            'enrollmentStatus' => ['nullable', Rule::in(['ACTIVE', 'SUSPENDED', 'GRADUATED', 'DROPPED'])],
            'password' => ['nullable', 'string', 'min:6', 'max:128'],
        ]);

        $studentCode = strtoupper(trim((string) $data['studentCode']));
        if (Student::query()->where('school_id', $schoolId)->where('student_code', $studentCode)->exists()) {
            return response()->json(['message' => 'Mã sinh viên đã tồn tại trong trường này.'], 422);
        }

        $departmentId = null;
        if (! empty($data['departmentId'])) {
            $departmentId = $this->findScoped(Department::class, 'departments_id', (string) $data['departmentId'], $schoolId, 'khoa/bộ môn')->id;
        }

        $email = strtolower(trim((string) $data['email']));
        $fullName = trim((string) $data['fullName']);
        $password = trim((string) ($data['password'] ?? '')) ?: 'Student@123';

        $keycloakId = $this->keycloak->provisionUserInKeycloak(
            $studentCode,
            $email,
            $fullName,
            $password,
            'STUDENT',
            $school,
            $studentCode,
        );

        $student = DB::transaction(function () use ($schoolId, $actor, $data, $studentCode, $email, $fullName, $password, $keycloakId, $departmentId): Student {
            $user = User::query()->create([
                'users_id' => (string) Str::uuid(),
                'school_id' => $schoolId,
                'keycloak_id' => $keycloakId,
                'email' => $email,
                'password_hash' => Hash::make($password),
                'full_name' => $fullName,
                'phone' => $data['phone'] ?? null,
                'is_active' => true,
                'is_verified' => true,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $this->assignRoleToUser($user, 'STUDENT', $schoolId, $actor->id);

            return Student::query()->create([
                'students_id' => (string) Str::uuid(),
                'school_id' => $schoolId,
                'user_id' => $user->id,
                'department_id' => $departmentId,
                'student_code' => $studentCode,
                'date_of_birth' => $data['dateOfBirth'] ?? null,
                'gender' => $data['gender'] ?? 'MALE',
                'address' => $data['address'] ?? null,
                'administrativeclass' => $data['administrativeclass'] ?? null,
                'major' => $data['major'] ?? null,
                'enrollment_date' => now()->toDateString(),
                'enrollment_status' => $data['enrollmentStatus'] ?? 'ACTIVE',
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);
        });

        return response()->json(
            $student->load(['user:id,users_id,email,full_name,phone,is_active', 'department:id,departments_id,code,name']),
            201
        );
    }

    public function updateStudent(Request $request, string $version, string $id): JsonResponse
    {
        [$schoolId, $actor] = $this->resolveContext($request);
        $student = $this->findScoped(Student::class, 'students_id', $id, $schoolId, 'sinh viên');

        $data = $request->validate([
            'fullName' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($student->user_id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'departmentId' => ['nullable'],
            'gender' => ['nullable', Rule::in(['MALE', 'FEMALE', 'OTHER'])],
            'dateOfBirth' => ['nullable', 'date'],
            'address' => ['nullable', 'string', 'max:500'],
            'administrativeclass' => ['nullable', 'string', 'max:100'],
            'major' => ['nullable', 'string', 'max:255'],
            'enrollmentStatus' => ['nullable', Rule::in(['ACTIVE', 'SUSPENDED', 'GRADUATED', 'DROPPED'])],
        ]);

        $departmentId = $student->department_id;
        if (array_key_exists('departmentId', $data)) {
            $departmentId = $data['departmentId']
                ? $this->findScoped(Department::class, 'departments_id', (string) $data['departmentId'], $schoolId, 'khoa/bộ môn')->id
                : null;
        }

        if ($student->user) {
            $student->user->update([
                'full_name' => isset($data['fullName']) ? trim((string) $data['fullName']) : $student->user->full_name,
                'email' => isset($data['email']) ? strtolower(trim((string) $data['email'])) : $student->user->email,
                'phone' => array_key_exists('phone', $data) ? $data['phone'] : $student->user->phone,
                'updated_by' => $actor->id,
            ]);
        }

        $student->update([
            'department_id' => $departmentId,
            'gender' => $data['gender'] ?? $student->gender,
            'date_of_birth' => array_key_exists('dateOfBirth', $data) ? $data['dateOfBirth'] : $student->date_of_birth,
            'address' => array_key_exists('address', $data) ? $data['address'] : $student->address,
            'administrativeclass' => array_key_exists('administrativeclass', $data) ? $data['administrativeclass'] : $student->administrativeclass,
            'major' => array_key_exists('major', $data) ? $data['major'] : $student->major,
            'enrollment_status' => $data['enrollmentStatus'] ?? $student->enrollment_status,
            'updated_by' => $actor->id,
        ]);

        TenantCache::bumpUser((int) $student->user_id);

        return response()->json(
            $student->fresh()->load(['user:id,users_id,email,full_name,phone,is_active', 'department:id,departments_id,code,name'])
        );
    }

    public function resetStudentPassword(Request $request, string $version, string $id): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);
        $student = $this->findScoped(Student::class, 'students_id', $id, $schoolId, 'sinh viên');
        abort_if($student->user === null, 404, 'Không tìm thấy tài khoản người dùng của sinh viên này.');

        $data = $request->validate([
            'newPassword' => ['nullable', 'string', 'min:6', 'max:128'],
        ]);

        $newPassword = trim((string) ($data['newPassword'] ?? '')) ?: 'Student@123';
        $this->keycloak->adminResetPassword($student->user, $newPassword);

        return response()->json([
            'message' => 'Đã cấp lại mật khẩu sinh viên thành công.',
            'newPassword' => $newPassword,
        ]);
    }

    public function destroyStudent(Request $request, string $version, string $id): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);
        $student = $this->findScoped(Student::class, 'students_id', $id, $schoolId, 'sinh viên');

        if (Enrollment::query()->where('student_id', $student->id)->exists()) {
            return response()->json(['message' => 'Không thể xóa sinh viên đã có dữ liệu đăng ký học phần.'], 422);
        }

        $linkedUser = $student->user;

        DB::transaction(function () use ($student, $linkedUser): void {
            StudentSemesterSummary::query()->where('student_id', $student->id)->delete();
            AttendanceRecord::query()->where('student_id', $student->id)->delete();
            $student->delete();
            if ($linkedUser !== null) {
                Notification::query()->where('recipient_user_id', $linkedUser->id)->delete();
                UserRole::query()->where('user_id', $linkedUser->id)->delete();
                $linkedUser->delete();
            }
        });

        if ($linkedUser !== null) {
            $this->keycloak->adminDeleteKeycloakUser($linkedUser);
            TenantCache::bumpUser((int) $linkedUser->id);
        }

        return response()->json(['message' => 'Đã xóa sinh viên thành công.']);
    }

    // ---- Teachers ----
    #[OA\Get(path: self::API_PREFIX . '/school-admin/teachers', operationId: 'listAdminTeachers', tags: ['School Admin'], summary: 'List teachers', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 200, description: 'Teachers retrieved')])]
    public function teachers(Request $request): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);

        return response()->json([
            'items' => Teacher::query()
                ->with([
                    'user:id,users_id,email,full_name,phone,is_active',
                    'department:id,departments_id,code,name',
                ])
                ->withCount('classes')
                ->where('school_id', $schoolId)
                ->orderBy('teacher_code')
                ->get(),
        ]);
    }

    public function storeTeacher(Request $request): JsonResponse
    {
        [$schoolId, $actor] = $this->resolveContext($request);
        $school = School::query()->findOrFail($schoolId);

        $data = $request->validate([
            'teacherCode' => ['required', 'string', 'max:50'],
            'fullName' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:30'],
            'departmentId' => ['nullable'],
            'specialization' => ['nullable', 'string', 'max:255'],
            'qualification' => ['nullable', 'string', 'max:100'],
            'hireDate' => ['nullable', 'date'],
            'status' => ['nullable', Rule::in(['ACTIVE', 'ON_LEAVE', 'INACTIVE'])],
            'password' => ['nullable', 'string', 'min:6', 'max:128'],
        ]);

        $teacherCode = strtoupper(trim((string) $data['teacherCode']));
        if (Teacher::query()->where('school_id', $schoolId)->where('teacher_code', $teacherCode)->exists()) {
            return response()->json(['message' => 'Mã giảng viên đã tồn tại trong trường này.'], 422);
        }

        $departmentId = null;
        if (! empty($data['departmentId'])) {
            $departmentId = $this->findScoped(Department::class, 'departments_id', (string) $data['departmentId'], $schoolId, 'khoa/bộ môn')->id;
        }

        $email = strtolower(trim((string) $data['email']));
        $fullName = trim((string) $data['fullName']);
        $password = trim((string) ($data['password'] ?? '')) ?: 'Teacher@123';

        $keycloakId = $this->keycloak->provisionUserInKeycloak(
            $teacherCode,
            $email,
            $fullName,
            $password,
            'LECTURER',
            $school,
            $teacherCode,
        );

        $teacher = DB::transaction(function () use ($schoolId, $actor, $data, $teacherCode, $email, $fullName, $password, $keycloakId, $departmentId): Teacher {
            $user = User::query()->create([
                'users_id' => (string) Str::uuid(),
                'school_id' => $schoolId,
                'keycloak_id' => $keycloakId,
                'email' => $email,
                'password_hash' => Hash::make($password),
                'full_name' => $fullName,
                'phone' => $data['phone'] ?? null,
                'is_active' => true,
                'is_verified' => true,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $this->assignRoleToUser($user, 'LECTURER', $schoolId, $actor->id);

            return Teacher::query()->create([
                'teachers_id' => (string) Str::uuid(),
                'school_id' => $schoolId,
                'user_id' => $user->id,
                'department_id' => $departmentId,
                'teacher_code' => $teacherCode,
                'specialization' => $data['specialization'] ?? null,
                'qualification' => $data['qualification'] ?? null,
                'hire_date' => $data['hireDate'] ?? now()->toDateString(),
                'status' => $data['status'] ?? 'ACTIVE',
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);
        });

        return response()->json(
            $teacher->load(['user:id,users_id,email,full_name,phone,is_active', 'department:id,departments_id,code,name'])->loadCount('classes'),
            201
        );
    }

    public function updateTeacher(Request $request, string $version, string $id): JsonResponse
    {
        [$schoolId, $actor] = $this->resolveContext($request);
        $teacher = $this->findScoped(Teacher::class, 'teachers_id', $id, $schoolId, 'giảng viên');

        $data = $request->validate([
            'fullName' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($teacher->user_id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'departmentId' => ['nullable'],
            'specialization' => ['nullable', 'string', 'max:255'],
            'qualification' => ['nullable', 'string', 'max:100'],
            'hireDate' => ['nullable', 'date'],
            'status' => ['nullable', Rule::in(['ACTIVE', 'ON_LEAVE', 'INACTIVE'])],
        ]);

        $departmentId = $teacher->department_id;
        if (array_key_exists('departmentId', $data)) {
            $departmentId = $data['departmentId']
                ? $this->findScoped(Department::class, 'departments_id', (string) $data['departmentId'], $schoolId, 'khoa/bộ môn')->id
                : null;
        }

        if ($teacher->user) {
            $teacher->user->update([
                'full_name' => isset($data['fullName']) ? trim((string) $data['fullName']) : $teacher->user->full_name,
                'email' => isset($data['email']) ? strtolower(trim((string) $data['email'])) : $teacher->user->email,
                'phone' => array_key_exists('phone', $data) ? $data['phone'] : $teacher->user->phone,
                'updated_by' => $actor->id,
            ]);
        }

        $teacher->update([
            'department_id' => $departmentId,
            'specialization' => array_key_exists('specialization', $data) ? $data['specialization'] : $teacher->specialization,
            'qualification' => array_key_exists('qualification', $data) ? $data['qualification'] : $teacher->qualification,
            'hire_date' => array_key_exists('hireDate', $data) ? $data['hireDate'] : $teacher->hire_date,
            'status' => $data['status'] ?? $teacher->status,
            'updated_by' => $actor->id,
        ]);

        TenantCache::bumpUser((int) $teacher->user_id);

        return response()->json(
            $teacher->fresh()->load(['user:id,users_id,email,full_name,phone,is_active', 'department:id,departments_id,code,name'])->loadCount('classes')
        );
    }

    public function destroyTeacher(Request $request, string $version, string $id): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);
        $teacher = $this->findScoped(Teacher::class, 'teachers_id', $id, $schoolId, 'giảng viên');

        if (CourseClass::query()->where('teacher_id', $teacher->id)->exists()) {
            return response()->json(['message' => 'Không thể xóa giảng viên đang phụ trách lớp học phần.'], 422);
        }

        $linkedUser = $teacher->user;

        DB::transaction(function () use ($teacher, $linkedUser): void {
            $teacher->delete();
            if ($linkedUser !== null) {
                Notification::query()->where('recipient_user_id', $linkedUser->id)->delete();
                UserRole::query()->where('user_id', $linkedUser->id)->delete();
                $linkedUser->delete();
            }
        });

        if ($linkedUser !== null) {
            $this->keycloak->adminDeleteKeycloakUser($linkedUser);
            TenantCache::bumpUser((int) $linkedUser->id);
        }

        return response()->json(['message' => 'Đã xóa giảng viên thành công.']);
    }

    // ---- Classes Update & Delete ----
    public function updateClass(Request $request, string $version, string $id): JsonResponse
    {
        [$schoolId, $actor] = $this->resolveContext($request);
        $courseClass = $this->findScoped(CourseClass::class, 'classes_id', $id, $schoolId, 'lớp học phần');

        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'teacherId' => ['nullable'],
            'maxStudents' => ['sometimes', 'integer', 'min:1', 'max:500'],
            'status' => ['sometimes', Rule::in(['UPCOMING', 'OPEN', 'ONGOING', 'COMPLETED', 'CANCELLED'])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $teacherId = $courseClass->teacher_id;
        if (! empty($data['teacherId'])) {
            $teacherId = $this->findScoped(Teacher::class, 'teachers_id', (string) $data['teacherId'], $schoolId, 'giảng viên')->id;
        }

        $courseClass->update([
            'name' => array_key_exists('name', $data) ? $data['name'] : $courseClass->name,
            'teacher_id' => $teacherId,
            'max_students' => isset($data['maxStudents']) ? (int) $data['maxStudents'] : $courseClass->max_students,
            'status' => $data['status'] ?? $courseClass->status,
            'notes' => array_key_exists('notes', $data) ? $data['notes'] : $courseClass->notes,
            'updated_by' => $actor->id,
        ]);

        return response()->json($courseClass->fresh()->load(['course', 'teacher.user', 'semester']));
    }

    public function destroyClass(Request $request, string $version, string $id): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);
        $courseClass = $this->findScoped(CourseClass::class, 'classes_id', $id, $schoolId, 'lớp học phần');

        if (Enrollment::query()->where('class_id', $courseClass->id)->where('status', 'ENROLLED')->exists()) {
            return response()->json(['message' => 'Lớp học phần đang có sinh viên theo học. Vui lòng dùng chức năng Hủy lớp hoặc xóa ghi danh trước.'], 422);
        }

        DB::transaction(function () use ($courseClass): void {
            Schedule::query()->where('class_id', $courseClass->id)->delete();
            Enrollment::query()->where('class_id', $courseClass->id)->delete();
            $courseClass->delete();
        });

        return response()->json(['message' => 'Đã xóa lớp học phần thành công.']);
    }

    // ---- Schedules CRUD ----
    public function schedules(Request $request): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);
        $query = Schedule::query()
            ->with(['class.course', 'class.teacher.user', 'room'])
            ->where('school_id', $schoolId);

        if ($request->filled('classId')) {
            $cls = $this->findScoped(CourseClass::class, 'classes_id', (string) $request->input('classId'), $schoolId, 'lớp học phần');
            $query->where('class_id', $cls->id);
        }

        if ($request->filled('roomId')) {
            $rm = $this->findScoped(Room::class, 'rooms_id', (string) $request->input('roomId'), $schoolId, 'phòng học');
            $query->where('room_id', $rm->id);
        }

        if ($request->filled('semesterId')) {
            $sem = $this->findScoped(Semester::class, 'semesters_id', (string) $request->input('semesterId'), $schoolId, 'học kỳ');
            $query->whereHas('class', fn ($q) => $q->where('semester_id', $sem->id));
        }

        return response()->json([
            'items' => $query->orderBy('day_of_week')->orderBy('start_period')->get(),
        ]);
    }

    public function storeSchedule(Request $request): JsonResponse
    {
        [$schoolId, $actor] = $this->resolveContext($request);
        $data = $this->validateSchedulePayload($request);

        $cls = $this->findScoped(CourseClass::class, 'classes_id', (string) $data['classId'], $schoolId, 'lớp học phần');
        $room = $this->findScoped(Room::class, 'rooms_id', (string) $data['roomId'], $schoolId, 'phòng học');

        if ($conflict = $this->detectScheduleConflict($schoolId, $cls, $room->id, $data)) {
            return response()->json(['message' => $conflict], 422);
        }

        $schedule = Schedule::query()->create([
            'schedules_id' => (string) Str::uuid(),
            'school_id' => $schoolId,
            'class_id' => $cls->id,
            'room_id' => $room->id,
            'day_of_week' => (int) $data['dayOfWeek'],
            'start_period' => (int) $data['startPeriod'],
            'end_period' => (int) $data['endPeriod'],
            'start_time' => $data['startTime'],
            'end_time' => $data['endTime'],
            'effective_from' => $data['effectiveFrom'],
            'effective_to' => $data['effectiveTo'],
            'session_type' => $data['sessionType'] ?? 'THEORY',
            'notes' => $data['notes'] ?? null,
            'is_active' => $data['isActive'] ?? true,
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
        ]);

        return response()->json($schedule->load(['class.course', 'class.teacher.user', 'room']), 201);
    }

    public function updateSchedule(Request $request, string $version, string $id): JsonResponse
    {
        [$schoolId, $actor] = $this->resolveContext($request);
        $schedule = $this->findScoped(Schedule::class, 'schedules_id', $id, $schoolId, 'lịch học');
        $data = $this->validateSchedulePayload($request);

        $cls = $this->findScoped(CourseClass::class, 'classes_id', (string) $data['classId'], $schoolId, 'lớp học phần');
        $room = $this->findScoped(Room::class, 'rooms_id', (string) $data['roomId'], $schoolId, 'phòng học');

        if ($conflict = $this->detectScheduleConflict($schoolId, $cls, $room->id, $data, $schedule->id)) {
            return response()->json(['message' => $conflict], 422);
        }

        $schedule->update([
            'class_id' => $cls->id,
            'room_id' => $room->id,
            'day_of_week' => (int) $data['dayOfWeek'],
            'start_period' => (int) $data['startPeriod'],
            'end_period' => (int) $data['endPeriod'],
            'start_time' => $data['startTime'],
            'end_time' => $data['endTime'],
            'effective_from' => $data['effectiveFrom'],
            'effective_to' => $data['effectiveTo'],
            'session_type' => $data['sessionType'] ?? $schedule->session_type,
            'notes' => array_key_exists('notes', $data) ? $data['notes'] : $schedule->notes,
            'is_active' => $data['isActive'] ?? $schedule->is_active,
            'updated_by' => $actor->id,
        ]);

        return response()->json($schedule->fresh()->load(['class.course', 'class.teacher.user', 'room']));
    }

    public function destroySchedule(Request $request, string $version, string $id): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);
        $schedule = $this->findScoped(Schedule::class, 'schedules_id', $id, $schoolId, 'lịch học');
        $schedule->delete();

        return response()->json(['message' => 'Đã xóa buổi học thành công.']);
    }

    // ---- Enrollments CRUD ----
    #[OA\Get(path: self::API_PREFIX . '/enrollments', operationId: 'listEnrollments', tags: ['School Admin'], summary: 'List enrollments', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 200, description: 'Enrollments retrieved')])]
    public function enrollments(Request $request): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);

        return response()->json([
            'items' => Enrollment::query()
                ->with(['student.user:id,full_name', 'class:id,classes_id,code,name,course_id,semester_id', 'class.course:id,code,name,credits', 'class.semester:id,semesters_id,code,name'])
                ->where('school_id', $schoolId)
                ->orderByDesc('id')
                ->limit(500)
                ->get(),
        ]);
    }

    public function storeEnrollment(Request $request): JsonResponse
    {
        [$schoolId, $actor] = $this->resolveContext($request);
        $data = $request->validate([
            'classId' => ['required'],
            'studentId' => ['required'],
            'enrollmentType' => ['nullable', Rule::in(['NORMAL', 'RETAKE', 'IMPROVE'])],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $cls = $this->findScoped(CourseClass::class, 'classes_id', (string) $data['classId'], $schoolId, 'lớp học phần');
        $student = $this->findScoped(Student::class, 'students_id', (string) $data['studentId'], $schoolId, 'sinh viên');

        $exists = Enrollment::query()
            ->where('school_id', $schoolId)
            ->where('class_id', $cls->id)
            ->where('student_id', $student->id)
            ->where('status', '!=', 'DROPPED')
            ->exists();

        if ($exists) {
            return response()->json(['message' => 'Sinh viên đã ghi danh vào lớp học phần này rồi.'], 422);
        }

        $enrolledCount = Enrollment::query()
            ->where('school_id', $schoolId)
            ->where('class_id', $cls->id)
            ->where('status', 'ENROLLED')
            ->count();

        if ($cls->max_students > 0 && $enrolledCount >= $cls->max_students) {
            return response()->json(['message' => 'Lớp học phần đã đạt sĩ số tối đa.'], 422);
        }

        $enrollment = Enrollment::query()->create([
            'enrollments_id' => (string) Str::uuid(),
            'school_id' => $schoolId,
            'class_id' => $cls->id,
            'student_id' => $student->id,
            'enrolled_at' => now(),
            'status' => 'ENROLLED',
            'enrollment_type' => $data['enrollmentType'] ?? 'NORMAL',
            'notes' => $data['notes'] ?? null,
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
        ]);

        return response()->json($enrollment->load(['student.user:id,full_name', 'class.course', 'class.semester']), 201);
    }

    public function updateEnrollment(Request $request, string $version, string $id): JsonResponse
    {
        [$schoolId, $actor] = $this->resolveContext($request);
        $enrollment = $this->findScoped(Enrollment::class, 'enrollments_id', $id, $schoolId, 'đăng ký học phần');

        $data = $request->validate([
            'status' => ['sometimes', Rule::in(['ENROLLED', 'COMPLETED', 'DROPPED'])],
            'attendanceScore' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'regularScore1' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'midtermScore' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'finalScore' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $att = array_key_exists('attendanceScore', $data) ? $data['attendanceScore'] : $enrollment->attendance_score;
        $reg1 = array_key_exists('regularScore1', $data) ? $data['regularScore1'] : $enrollment->regular_score1;
        $mid = array_key_exists('midtermScore', $data) ? $data['midtermScore'] : $enrollment->midterm_score;
        $fin = array_key_exists('finalScore', $data) ? $data['finalScore'] : $enrollment->final_score;

        $total = $enrollment->total_score;
        $letter = $enrollment->grade_letter;
        $gpa4 = $enrollment->grade_point_4;
        $passed = $enrollment->is_passed;

        if ($fin !== null) {
            $total = round(
                0.1 * (float) ($att ?? 0)
                + 0.2 * (float) ($reg1 ?? 0)
                + 0.2 * (float) ($mid ?? 0)
                + 0.5 * (float) $fin,
                2
            );
            [$letter, $gpa4, $passed] = $this->computeGradeScale($total);
        }

        $enrollment->update([
            'status' => $data['status'] ?? $enrollment->status,
            'attendance_score' => $att,
            'regular_score1' => $reg1,
            'midterm_score' => $mid,
            'final_score' => $fin,
            'total_score' => $total,
            'grade_letter' => $letter,
            'grade_point_4' => $gpa4,
            'is_passed' => $passed,
            'notes' => array_key_exists('notes', $data) ? $data['notes'] : $enrollment->notes,
            'updated_by' => $actor->id,
        ]);

        return response()->json($enrollment->fresh()->load(['student.user:id,full_name', 'class.course', 'class.semester']));
    }

    public function destroyEnrollment(Request $request, string $version, string $id): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);
        $enrollment = $this->findScoped(Enrollment::class, 'enrollments_id', $id, $schoolId, 'đăng ký học phần');
        $enrollment->delete();

        return response()->json(['message' => 'Đã hủy bản ghi đăng ký học phần thành công.']);
    }

    // ---- Attendance CRUD (Admin) ----
    public function storeAttendance(Request $request): JsonResponse
    {
        [$schoolId, $actor] = $this->resolveContext($request);
        $data = $request->validate([
            'scheduleId' => ['required'],
            'studentId' => ['required'],
            'attendanceDate' => ['required', 'date'],
            'status' => ['required', Rule::in(['PRESENT', 'LATE', 'ABSENT', 'EXCUSED'])],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $schedule = $this->findScoped(Schedule::class, 'schedules_id', (string) $data['scheduleId'], $schoolId, 'buổi học');
        $student = $this->findScoped(Student::class, 'students_id', (string) $data['studentId'], $schoolId, 'sinh viên');
        $dateOnly = substr((string) $data['attendanceDate'], 0, 10);

        $existing = AttendanceRecord::query()
            ->where('school_id', $schoolId)
            ->where('schedule_id', $schedule->id)
            ->where('student_id', $student->id)
            ->whereDate('attendance_date', $dateOnly)
            ->first();

        if ($existing !== null) {
            $existing->update([
                'status' => $data['status'],
                'note' => $data['note'] ?? null,
                'recorded_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);
            return response()->json($existing->fresh()->load(['student.user', 'schedule.class']));
        }

        $record = AttendanceRecord::query()->create([
            'attendance_records_id' => (string) Str::uuid(),
            'school_id' => $schoolId,
            'schedule_id' => $schedule->id,
            'student_id' => $student->id,
            'attendance_date' => $dateOnly,
            'status' => $data['status'],
            'note' => $data['note'] ?? null,
            'recorded_by' => $actor->id,
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
        ]);

        return response()->json($record->load(['student.user', 'schedule.class']), 201);
    }

    public function updateAttendance(Request $request, string $version, string $id): JsonResponse
    {
        [$schoolId, $actor] = $this->resolveContext($request);
        $record = $this->findScoped(AttendanceRecord::class, 'attendance_records_id', $id, $schoolId, 'bản ghi điểm danh');

        $data = $request->validate([
            'status' => ['required', Rule::in(['PRESENT', 'LATE', 'ABSENT', 'EXCUSED'])],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $record->update([
            'status' => $data['status'],
            'note' => array_key_exists('note', $data) ? $data['note'] : $record->note,
            'recorded_by' => $actor->id,
            'updated_by' => $actor->id,
        ]);

        return response()->json($record->fresh());
    }

    public function destroyAttendance(Request $request, string $version, string $id): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);
        $record = $this->findScoped(AttendanceRecord::class, 'attendance_records_id', $id, $schoolId, 'bản ghi điểm danh');
        $record->delete();

        return response()->json(['message' => 'Đã xóa bản ghi điểm danh thành công.']);
    }

    // ---- Grades / GPA & Scholarships Summary (Admin) ----
    public function gradeSummaries(Request $request): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);
        $query = StudentSemesterSummary::query()
            ->with(['student.user:id,full_name,email', 'semester:id,semesters_id,code,name'])
            ->where('school_id', $schoolId);

        if ($request->filled('semesterId')) {
            $sem = $this->findScoped(Semester::class, 'semesters_id', (string) $request->input('semesterId'), $schoolId, 'học kỳ');
            $query->where('semester_id', $sem->id);
        }

        return response()->json([
            'items' => $query->orderByDesc('gpa_4')->orderBy('id')->get(),
        ]);
    }

    public function recalculateGrades(Request $request): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);
        $data = $request->validate([
            'semesterId' => ['required'],
        ]);

        $sem = $this->findScoped(Semester::class, 'semesters_id', (string) $data['semesterId'], $schoolId, 'học kỳ');

        $enrollments = Enrollment::query()
            ->with(['class.course'])
            ->where('school_id', $schoolId)
            ->where('status', '!=', 'DROPPED')
            ->whereNotNull('total_score')
            ->whereHas('class', fn ($q) => $q->where('semester_id', $sem->id))
            ->get()
            ->groupBy('student_id');

        $updated = 0;

        DB::transaction(function () use ($enrollments, $schoolId, $sem, &$updated): void {
            foreach ($enrollments as $studentId => $rows) {
                $totalCredits = 0;
                $earnedCredits = 0;
                $weighted10 = 0.0;
                $weighted4 = 0.0;

                foreach ($rows as $enr) {
                    $credits = (int) ($enr->class?->course?->credits ?? 0);
                    if ($credits <= 0) {
                        continue;
                    }
                    $totalCredits += $credits;
                    $weighted10 += ((float) $enr->total_score) * $credits;
                    $weighted4 += ((float) ($enr->grade_point_4 ?? 0)) * $credits;
                    if ($enr->is_passed) {
                        $earnedCredits += $credits;
                    }
                }

                if ($totalCredits === 0) {
                    continue;
                }

                $gpa10 = round($weighted10 / $totalCredits, 2);
                $gpa4 = round($weighted4 / $totalCredits, 2);

                $academicRank = match (true) {
                    $gpa4 >= 3.6 => 'Xuất sắc',
                    $gpa4 >= 3.2 => 'Giỏi',
                    $gpa4 >= 2.5 => 'Khá',
                    $gpa4 >= 2.0 => 'Trung bình',
                    default => 'Yếu',
                };

                $summary = StudentSemesterSummary::query()->firstOrNew([
                    'school_id' => $schoolId,
                    'student_id' => (int) $studentId,
                    'semester_id' => $sem->id,
                ]);

                if (! $summary->exists) {
                    $summary->student_semester_summaries_id = (string) Str::uuid();
                    $summary->conduct_score = 80;
                    $summary->conduct_rank = 'Tốt';
                }

                $conduct = (int) ($summary->conduct_score ?? 80);
                $eligible = $gpa4 >= 3.2 && $conduct >= 80;

                $summary->gpa_10 = $gpa10;
                $summary->gpa_4 = $gpa4;
                $summary->credits_earned = $earnedCredits;
                $summary->academic_rank = $academicRank;
                $summary->is_eligible_scholarship = $eligible;
                if ($eligible && empty($summary->scholarship_type)) {
                    $summary->scholarship_type = $gpa4 >= 3.6 ? 'TOAN_PHAN' : 'KHUYEN_KHICH';
                    $summary->scholarship_amount = $gpa4 >= 3.6 ? 5000000 : 2500000;
                }
                $summary->save();
                $updated++;
            }
        });

        return response()->json([
            'message' => "Đã tính lại kết quả & xét học bổng cho {$updated} sinh viên.",
            'updatedCount' => $updated,
        ]);
    }

    public function updateGradeSummary(Request $request, string $version, string $id): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);
        $summary = $this->findScoped(StudentSemesterSummary::class, 'student_semester_summaries_id', $id, $schoolId, 'bảng tổng kết học kỳ');

        $data = $request->validate([
            'conductScore' => ['nullable', 'integer', 'min:0', 'max:100'],
            'conductRank' => ['nullable', 'string', 'max:50'],
            'isEligibleScholarship' => ['sometimes', 'boolean'],
            'scholarshipType' => ['nullable', 'string', 'max:50'],
            'scholarshipAmount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $conductScore = array_key_exists('conductScore', $data) ? $data['conductScore'] : $summary->conduct_score;
        $conductRank = $data['conductRank'] ?? $summary->conduct_rank;
        if (array_key_exists('conductScore', $data) && ! array_key_exists('conductRank', $data) && $conductScore !== null) {
            $conductRank = match (true) {
                $conductScore >= 90 => 'Xuất sắc',
                $conductScore >= 80 => 'Tốt',
                $conductScore >= 65 => 'Khá',
                $conductScore >= 50 => 'Trung bình',
                default => 'Yếu',
            };
        }

        $summary->update([
            'conduct_score' => $conductScore,
            'conduct_rank' => $conductRank,
            'is_eligible_scholarship' => $data['isEligibleScholarship'] ?? $summary->is_eligible_scholarship,
            'scholarship_type' => array_key_exists('scholarshipType', $data) ? $data['scholarshipType'] : $summary->scholarship_type,
            'scholarship_amount' => array_key_exists('scholarshipAmount', $data) ? (float) $data['scholarshipAmount'] : $summary->scholarship_amount,
        ]);

        return response()->json($summary->fresh()->load(['student.user:id,full_name,email', 'semester:id,semesters_id,code,name']));
    }

    // ---- Notifications CRUD ----
    public function adminNotifications(Request $request): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);

        return response()->json([
            'items' => Notification::query()
                ->with('user:id,full_name,email')
                ->where('school_id', $schoolId)
                ->orderByDesc('id')
                ->limit(200)
                ->get(),
        ]);
    }

    public function destroyNotification(Request $request, string $version, string $id): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);
        $notification = $this->findScoped(Notification::class, 'notifications_id', $id, $schoolId, 'thông báo');
        $notification->delete();

        return response()->json(['message' => 'Đã xóa thông báo thành công.']);
    }

    #[OA\Post(path: self::API_PREFIX . '/school-admin/notifications/broadcast', operationId: 'broadcastSchoolNotification', tags: ['School Admin'], summary: 'Broadcast notification to school users', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 202, description: 'Broadcast queued')])]
    public function broadcastNotification(Request $request): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:2000'],
            'targetType' => ['nullable', Rule::in(['ALL', 'ALL_STUDENTS', 'ALL_LECTURERS', 'CLASS'])],
            'classId' => ['nullable'],
            'notificationType' => ['nullable', Rule::in(['GENERAL', 'SCHEDULE_CHANGE', 'GRADE', 'REMINDER'])],
        ]);

        $targetType = $data['targetType'] ?? 'ALL';
        $notifType = $data['notificationType'] ?? 'GENERAL';

        $recipientQuery = User::query()
            ->where('school_id', $schoolId)
            ->where('is_active', true);

        if ($targetType === 'ALL_STUDENTS') {
            $recipientQuery->whereIn('id', Student::query()->where('school_id', $schoolId)->pluck('user_id'));
        } elseif ($targetType === 'ALL_LECTURERS') {
            $recipientQuery->whereIn('id', Teacher::query()->where('school_id', $schoolId)->pluck('user_id'));
        } elseif ($targetType === 'CLASS' && ! empty($data['classId'])) {
            $cls = $this->findScoped(CourseClass::class, 'classes_id', (string) $data['classId'], $schoolId, 'lớp học phần');
            $studentUserIds = Enrollment::query()
                ->where('school_id', $schoolId)
                ->where('class_id', $cls->id)
                ->where('status', 'ENROLLED')
                ->join('students', 'enrollments.student_id', '=', 'students.id')
                ->pluck('students.user_id');
            $recipientQuery->whereIn('id', $studentUserIds);
        }

        $recipientUserIds = $recipientQuery
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        if ($recipientUserIds !== []) {
            SendNotificationJob::dispatch(
                schoolId: $schoolId,
                recipientUserIds: $recipientUserIds,
                title: (string) $data['title'],
                message: (string) $data['message'],
                type: $notifType,
                referenceType: 'SCHOOL_ANNOUNCEMENT',
                sendPush: true,
                broadcastToSchoolChannel: $targetType === 'ALL',
            );
        }

        return response()->json([
            'recipientCount' => count($recipientUserIds),
        ], 202);
    }

    // ---- School Settings ----
    public function schoolSettings(Request $request): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);
        $school = School::query()->findOrFail($schoolId);

        return response()->json([
            'id' => $school->school_id,
            'code' => $school->code,
            'name' => $school->name,
            'domain' => $school->domain,
            'address' => $school->address,
            'phone' => $school->phone,
            'email' => $school->email,
            'isActive' => $school->is_active,
        ]);
    }

    public function updateSchoolSettings(Request $request): JsonResponse
    {
        [$schoolId, $actor] = $this->resolveContext($request);
        $school = School::query()->findOrFail($schoolId);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'domain' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
        ]);

        $school->update([
            'name' => trim((string) $data['name']),
            'domain' => array_key_exists('domain', $data) ? $data['domain'] : $school->domain,
            'address' => array_key_exists('address', $data) ? $data['address'] : $school->address,
            'phone' => array_key_exists('phone', $data) ? $data['phone'] : $school->phone,
            'email' => array_key_exists('email', $data) ? $data['email'] : $school->email,
            'updated_by' => $actor->id,
        ]);

        Cache::forget('active_schools_v1');
        Cache::forget('http_pub:schools_active_v1');

        return $this->schoolSettings($request);
    }

    // ---- Internal Helpers ----
    private function assignRoleToUser(User $user, string $roleName, int $schoolId, int $actorId): void
    {
        $role = Role::query()->where('name', $roleName)->first();
        if ($role === null) {
            return;
        }

        UserRole::query()->create([
            'user_roles_id' => (string) Str::uuid(),
            'school_id' => $schoolId,
            'user_id' => $user->id,
            'role_id' => $role->id,
            'granted_by' => $actorId,
            'granted_at' => now(),
            'is_active' => true,
            'created_by' => $actorId,
            'updated_by' => $actorId,
        ]);
    }

    private function syncUserRole(User $user, string $roleName, int $schoolId, int $actorId): void
    {
        $role = Role::query()->where('name', $roleName)->first();
        if ($role === null) {
            return;
        }

        UserRole::query()->where('user_id', $user->id)->delete();
        $this->assignRoleToUser($user, $roleName, $schoolId, $actorId);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateSchedulePayload(Request $request): array
    {
        return $request->validate([
            'classId' => ['required'],
            'roomId' => ['required'],
            'dayOfWeek' => ['required', 'integer', 'min:2', 'max:8'],
            'startPeriod' => ['required', 'integer', 'min:1', 'max:15'],
            'endPeriod' => ['required', 'integer', 'min:1', 'max:15', 'gte:startPeriod'],
            'startTime' => ['required', 'string', 'max:10'],
            'endTime' => ['required', 'string', 'max:10'],
            'effectiveFrom' => ['required', 'date'],
            'effectiveTo' => ['required', 'date', 'gte:effectiveFrom'],
            'sessionType' => ['nullable', Rule::in(['THEORY', 'PRACTICE', 'EXAM', 'OTHER'])],
            'notes' => ['nullable', 'string', 'max:500'],
            'isActive' => ['sometimes', 'boolean'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function detectScheduleConflict(int $schoolId, CourseClass $cls, int $roomId, array $data, ?int $excludeScheduleId = null): ?string
    {
        $dow = (int) $data['dayOfWeek'];
        $sp = (int) $data['startPeriod'];
        $ep = (int) $data['endPeriod'];
        $effFrom = substr((string) $data['effectiveFrom'], 0, 10);
        $effTo = substr((string) $data['effectiveTo'], 0, 10);

        $baseQuery = Schedule::query()
            ->with(['class', 'room'])
            ->where('school_id', $schoolId)
            ->where('is_active', true)
            ->where('day_of_week', $dow)
            ->where('start_period', '<=', $ep)
            ->where('end_period', '>=', $sp)
            ->whereDate('effective_from', '<=', $effTo)
            ->whereDate('effective_to', '>=', $effFrom);

        if ($excludeScheduleId !== null) {
            $baseQuery->where('id', '!=', $excludeScheduleId);
        }

        $roomConflict = (clone $baseQuery)->where('room_id', $roomId)->first();
        if ($roomConflict !== null) {
            return "Trùng phòng {$roomConflict->room?->code} với lớp {$roomConflict->class?->code} (Tiết {$roomConflict->start_period}-{$roomConflict->end_period}).";
        }

        if ($cls->teacher_id) {
            $teacherConflict = (clone $baseQuery)
                ->whereHas('class', fn ($q) => $q->where('teacher_id', $cls->teacher_id))
                ->first();
            if ($teacherConflict !== null) {
                return "Giảng viên đang có lịch trùng ở lớp {$teacherConflict->class?->code} (Tiết {$teacherConflict->start_period}-{$teacherConflict->end_period}).";
            }
        }

        return null;
    }

    /**
     * @return array{0: string, 1: float, 2: bool}
     */
    private function computeGradeScale(float $total): array
    {
        return match (true) {
            $total >= 8.5 => ['A', 4.0, true],
            $total >= 8.0 => ['B+', 3.5, true],
            $total >= 7.0 => ['B', 3.0, true],
            $total >= 6.5 => ['C+', 2.5, true],
            $total >= 5.5 => ['C', 2.0, true],
            $total >= 5.0 => ['D+', 1.5, true],
            $total >= 4.0 => ['D', 1.0, true],
            default => ['F', 0.0, false],
        };
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  class-string<TModel>  $modelClass
     * @return TModel
     */
    private function findScoped(string $modelClass, string $uuidCol, string $param, int $schoolId, string $label)
    {
        $query = $modelClass::query()->where('school_id', $schoolId);
        if (ctype_digit($param)) {
            $query->where('id', (int) $param);
        } elseif (Str::isUuid($param)) {
            $query->where($uuidCol, $param);
        } else {
            abort(404, "Không tìm thấy {$label}.");
        }

        $record = $query->first();
        abort_if($record === null, 404, "Không tìm thấy {$label}.");

        return $record;
    }

    private function resolveSchoolId(Request $request): int
    {
        /** @var User $actor */
        $actor = $request->user();

        return (int) ($actor->getAttribute('jwt_school_id') ?? $actor->school_id);
    }

    /**
     * @return array{0: int, 1: User}
     */
    private function resolveContext(Request $request): array
    {
        /** @var User $actor */
        $actor = $request->user();

        return [(int) ($actor->getAttribute('jwt_school_id') ?? $actor->school_id), $actor];
    }
}
