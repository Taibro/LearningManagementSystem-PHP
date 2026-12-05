<?php

namespace App\Http\Controllers\SchoolAdmin;

use App\Http\Controllers\Controller;
use App\Jobs\SendNotificationJob;
use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Room;
use App\Models\SchoolBranch;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use OpenApi\Attributes as OA;

#[OA\Tag(name: 'School Admin', description: 'API endpoints for school administration (departments, branches, rooms, academic years, semesters, courses, users, notifications)')]
final class SchoolAdminPortalController extends Controller
{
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
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'credits' => ['sometimes', 'required', 'integer', 'min:1', 'max:20'],
            'isActive' => ['sometimes', 'boolean'],
        ]);

        $course->update([
            'name' => $data['name'] ?? $course->name,
            'credits' => isset($data['credits']) ? (int) $data['credits'] : $course->credits,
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

    // ---- Users, Students, Teachers, Enrollments, Broadcast Notifications ----
    #[OA\Get(path: self::API_PREFIX . '/users', operationId: 'listUsers', tags: ['School Admin'], summary: 'List school users', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 200, description: 'Users retrieved')])]
    public function users(Request $request): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);

        return response()->json([
            'items' => User::query()
                ->where('school_id', $schoolId)
                ->orderByDesc('id')
                ->get(['id', 'users_id', 'email', 'full_name', 'phone', 'is_active']),
        ]);
    }

    #[OA\Patch(path: self::API_PREFIX . '/users/{id}/status', operationId: 'updateUserStatus', tags: ['School Admin'], summary: 'Activate or deactivate a user', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')), new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'User status updated')])]
    public function updateUserStatus(Request $request, string $version, string $id): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);
        $target = $this->findScoped(User::class, 'users_id', $id, $schoolId, 'người dùng');

        $data = $request->validate(['isActive' => ['required', 'boolean']]);
        $target->update(['is_active' => (bool) $data['isActive']]);

        return response()->json([
            'id' => $target->users_id,
            'isActive' => $target->is_active,
        ]);
    }

    #[OA\Get(path: self::API_PREFIX . '/students', operationId: 'listStudents', tags: ['School Admin'], summary: 'List students', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 200, description: 'Students retrieved')])]
    public function students(Request $request): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);

        return response()->json([
            'items' => Student::query()
                ->with('user:id,users_id,email,full_name,phone')
                ->where('school_id', $schoolId)
                ->orderBy('student_code')
                ->get(),
        ]);
    }

    #[OA\Get(path: self::API_PREFIX . '/school-admin/teachers', operationId: 'listAdminTeachers', tags: ['School Admin'], summary: 'List teachers', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 200, description: 'Teachers retrieved')])]
    public function teachers(Request $request): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);

        return response()->json([
            'items' => Teacher::query()
                ->with('user:id,users_id,email,full_name,phone')
                ->where('school_id', $schoolId)
                ->orderBy('teacher_code')
                ->get(),
        ]);
    }

    #[OA\Get(path: self::API_PREFIX . '/enrollments', operationId: 'listEnrollments', tags: ['School Admin'], summary: 'List enrollments', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 200, description: 'Enrollments retrieved')])]
    public function enrollments(Request $request): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);

        return response()->json([
            'items' => Enrollment::query()
                ->with(['student.user:id,full_name', 'class:id,classes_id,code,name'])
                ->where('school_id', $schoolId)
                ->orderByDesc('id')
                ->limit(200)
                ->get(),
        ]);
    }

    #[OA\Post(path: self::API_PREFIX . '/school-admin/notifications/broadcast', operationId: 'broadcastSchoolNotification', tags: ['School Admin'], summary: 'Broadcast notification to school users', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 202, description: 'Broadcast queued')])]
    public function broadcastNotification(Request $request): JsonResponse
    {
        $schoolId = $this->resolveSchoolId($request);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $recipientUserIds = User::query()
            ->where('school_id', $schoolId)
            ->where('is_active', true)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        if ($recipientUserIds !== []) {
            SendNotificationJob::dispatch(
                schoolId: $schoolId,
                recipientUserIds: $recipientUserIds,
                title: (string) $data['title'],
                message: (string) $data['message'],
                type: 'GENERAL',
                referenceType: 'SCHOOL_ANNOUNCEMENT',
                sendPush: true,
                broadcastToSchoolChannel: true,
            );
        }

        return response()->json([
            'recipientCount' => count($recipientUserIds),
        ], 202);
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
