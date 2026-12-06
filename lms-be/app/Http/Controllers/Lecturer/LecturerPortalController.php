<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\CourseClass;
use App\Models\Enrollment;
use App\Models\ImageUpload;
use App\Models\Semester;
use App\Models\Teacher;
use App\Models\TeacherDeclaration;
use App\Models\TeacherSalarySheet;
use App\Models\User;
use App\Services\Contracts\FileStorageServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use OpenApi\Attributes as OA;

#[OA\Tag(name: 'Lecturer Portal', description: 'API endpoints for lecturer profile, dashboard, declarations, and salaries')]
final class LecturerPortalController extends Controller
{
    #[OA\Get(path: self::API_PREFIX . '/lecturer/profile', operationId: 'getLecturerProfile', tags: ['Lecturer Portal'], summary: 'Get lecturer profile', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 200, description: 'Profile retrieved')])]
    public function profile(Request $request, FileStorageServiceInterface $fileStorage): JsonResponse
    {
        [$schoolId, $actor, $teacher] = $this->resolveLecturer($request);
        $teacher->loadMissing(['user', 'department']);
        $actor->loadMissing('avatarUpload');

        $avatarUrl = $actor->avatarUpload !== null
            ? $fileStorage->tryGenerateSingleDownloadUrl($actor->avatarUpload)
            : null;

        return response()->json([
            'id' => $teacher->teachers_id,
            'teacherCode' => $teacher->teacher_code,
            'fullName' => $actor->full_name,
            'email' => $actor->email,
            'phone' => $actor->phone,
            'specialization' => $teacher->specialization,
            'qualification' => $teacher->qualification,
            'hireDate' => $teacher->hire_date?->toDateString(),
            'status' => $teacher->status,
            'avatarUrl' => $avatarUrl,
            'department' => $teacher->department !== null ? [
                'id' => $teacher->department->departments_id,
                'code' => $teacher->department->code,
                'name' => $teacher->department->name,
            ] : null,
            'schoolId' => $schoolId,
        ]);
    }

    #[OA\Put(path: self::API_PREFIX . '/lecturer/profile', operationId: 'updateLecturerProfile', tags: ['Lecturer Portal'], summary: 'Update lecturer profile', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 200, description: 'Profile updated')])]
    public function updateProfile(Request $request, FileStorageServiceInterface $fileStorage): JsonResponse
    {
        [$schoolId, $actor, $teacher] = $this->resolveLecturer($request);

        $validated = $request->validate([
            'fullName' => ['sometimes', 'required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'specialization' => ['nullable', 'string', 'max:255'],
            'qualification' => ['nullable', 'string', 'max:255'],
            'avatarUploadId' => ['nullable', 'integer'],
        ]);

        $userUpdates = [];
        if (array_key_exists('fullName', $validated)) {
            $userUpdates['full_name'] = $validated['fullName'];
        }
        if (array_key_exists('phone', $validated)) {
            $userUpdates['phone'] = $validated['phone'];
        }
        if (array_key_exists('avatarUploadId', $validated)) {
            if ($validated['avatarUploadId'] === null) {
                $userUpdates['avatar_upload_id'] = null;
            } else {
                $upload = ImageUpload::query()
                    ->where('school_id', $schoolId)
                    ->where('id', (int) $validated['avatarUploadId'])
                    ->first();
                abort_if($upload === null || (int) $upload->uploaded_by !== (int) $actor->id, 422, 'Ảnh đại diện không hợp lệ.');
                $userUpdates['avatar_upload_id'] = $upload->id;
            }
        }

        if ($userUpdates !== []) {
            $actor->update($userUpdates);
        }

        if (array_key_exists('specialization', $validated) || array_key_exists('qualification', $validated)) {
            $teacher->update([
                'specialization' => array_key_exists('specialization', $validated) ? $validated['specialization'] : $teacher->specialization,
                'qualification' => array_key_exists('qualification', $validated) ? $validated['qualification'] : $teacher->qualification,
                'updated_by' => $actor->id,
            ]);
        }

        $actor->refresh()->load('avatarUpload');
        $avatarUrl = $actor->avatarUpload !== null
            ? $fileStorage->tryGenerateSingleDownloadUrl($actor->avatarUpload)
            : null;

        return response()->json([
            'message' => 'Cập nhật hồ sơ giảng viên thành công.',
            'fullName' => $actor->full_name,
            'phone' => $actor->phone,
            'specialization' => $teacher->specialization,
            'qualification' => $teacher->qualification,
            'avatarUrl' => $avatarUrl,
        ]);
    }

    #[OA\Get(path: self::API_PREFIX . '/lecturer/dashboard/stats', operationId: 'getLecturerDashboardStats', tags: ['Lecturer Portal'], summary: 'Get lecturer dashboard statistics', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 200, description: 'Stats retrieved')])]
    public function dashboardStats(Request $request): JsonResponse
    {
        [$schoolId, , $teacher] = $this->resolveLecturer($request);

        $classes = CourseClass::query()
            ->where('school_id', $schoolId)
            ->where('teacher_id', $teacher->id)
            ->get(['id', 'status']);

        $activeClassIds = $classes->where('status', '!=', 'CANCELLED')->pluck('id')->all();

        $totalStudents = $activeClassIds !== []
            ? Enrollment::query()
                ->where('school_id', $schoolId)
                ->whereIn('class_id', $activeClassIds)
                ->where('status', 'ENROLLED')
                ->count()
            : 0;

        $pendingDeclarations = TeacherDeclaration::query()
            ->where('school_id', $schoolId)
            ->where('teacher_id', $teacher->id)
            ->where('status', 'PENDING')
            ->count();

        return response()->json([
            'totalClasses' => $classes->count(),
            'activeClasses' => count($activeClassIds),
            'totalEnrolledStudents' => $totalStudents,
            'pendingDeclarations' => $pendingDeclarations,
        ]);
    }

    #[OA\Get(path: self::API_PREFIX . '/lecturer/declarations', operationId: 'listLecturerDeclarations', tags: ['Lecturer Portal'], summary: 'List lecturer teaching declarations', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 200, description: 'Declarations retrieved')])]
    public function declarations(Request $request, FileStorageServiceInterface $fileStorage): JsonResponse
    {
        [$schoolId, , $teacher] = $this->resolveLecturer($request);
        $semestersById = Semester::query()->where('school_id', $schoolId)->get()->keyBy('id');

        $items = TeacherDeclaration::query()
            ->with(['evidenceUpload'])
            ->where('school_id', $schoolId)
            ->where('teacher_id', $teacher->id)
            ->orderByDesc('id')
            ->get()
            ->map(fn (TeacherDeclaration $d): array => [
                'id' => $d->teacher_declarations_id,
                'semesterCode' => $semestersById->get($d->semester_id)?->code,
                'declarationType' => $d->declaration_type,
                'title' => $d->title,
                'description' => $d->description,
                'claimedHours' => $d->claimed_hours,
                'approvedHours' => $d->approved_hours,
                'status' => $d->status,
                'evidenceUrl' => $d->evidenceUpload !== null
                    ? $fileStorage->tryGenerateSingleDownloadUrl($d->evidenceUpload)
                    : null,
                'createdAt' => $d->created_at->toIso8601String(),
            ])
            ->all();

        return response()->json(['items' => $items]);
    }

    #[OA\Post(path: self::API_PREFIX . '/lecturer/declarations', operationId: 'createLecturerDeclaration', tags: ['Lecturer Portal'], summary: 'Create a lecturer teaching declaration', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 201, description: 'Declaration created')])]
    public function storeDeclaration(Request $request): JsonResponse
    {
        [$schoolId, $actor, $teacher] = $this->resolveLecturer($request);

        $validated = $request->validate([
            'semesterId' => ['required', 'string'],
            'declarationType' => ['required', 'string', 'max:50'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'claimedHours' => ['required', 'numeric', 'min:0.5', 'max:500'],
            'evidenceUploadId' => ['nullable', 'integer', 'min:1'],
        ]);

        $semParam = (string) $validated['semesterId'];
        $semester = Semester::query()
            ->where('school_id', $schoolId)
            ->where(fn ($q) => ctype_digit($semParam) ? $q->where('id', (int) $semParam) : $q->where('semesters_id', $semParam))
            ->first();

        abort_if($semester === null, 404, 'Không tìm thấy học kỳ.');

        $evidenceId = null;
        if (! empty($validated['evidenceUploadId'])) {
            $upload = ImageUpload::query()
                ->where('school_id', $schoolId)
                ->where('id', (int) $validated['evidenceUploadId'])
                ->where('status', ImageUpload::STATUS_UPLOADED)
                ->first();
            abort_if($upload === null, 422, 'Tệp minh chứng chưa được xác nhận upload lên R2.');
            $evidenceId = $upload->id;
        }

        $decl = TeacherDeclaration::query()->create([
            'teacher_declarations_id' => (string) Str::uuid(),
            'school_id' => $schoolId,
            'teacher_id' => $teacher->id,
            'semester_id' => $semester->id,
            'declaration_type' => strtoupper((string) $validated['declarationType']),
            'title' => (string) $validated['title'],
            'description' => $validated['description'] ?? null,
            'claimed_hours' => (float) $validated['claimedHours'],
            'evidence_upload_id' => $evidenceId,
            'status' => 'PENDING',
        ]);

        return response()->json([
            'id' => $decl->teacher_declarations_id,
            'status' => $decl->status,
            'claimedHours' => $decl->claimed_hours,
        ], 201);
    }

    #[OA\Get(path: self::API_PREFIX . '/lecturer/salaries', operationId: 'listLecturerSalaries', tags: ['Lecturer Portal'], summary: 'List lecturer salary sheets', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 200, description: 'Salaries retrieved')])]
    public function salaries(Request $request): JsonResponse
    {
        [$schoolId, , $teacher] = $this->resolveLecturer($request);
        $semestersById = Semester::query()->where('school_id', $schoolId)->get()->keyBy('id');

        $query = TeacherSalarySheet::query()
            ->where('school_id', $schoolId)
            ->where('teacher_id', $teacher->id)
            ->orderByDesc('year')
            ->orderByDesc('month');

        if ($request->filled('year')) {
            $query->where('year', (int) $request->query('year'));
        }
        if ($request->filled('month')) {
            $query->where('month', (int) $request->query('month'));
        }

        $items = $query->get()->map(fn (TeacherSalarySheet $s): array => [
            'id' => $s->teacher_salary_sheet_id,
            'year' => $s->year,
            'month' => $s->month,
            'semesterCode' => $semestersById->get($s->semester_id)?->code,
            'totalPeriodsTaught' => $s->total_periods_taught,
            'teachingPay' => $s->teaching_pay,
            'researchBonus' => $s->research_bonus,
            'otherAllowance' => $s->other_allowance,
            'deductions' => $s->deductions,
            'totalNetSalary' => $s->total_net_salary,
            'status' => $s->status,
            'paidAt' => $s->paid_at?->toIso8601String(),
        ])->all();

        return response()->json(['items' => $items]);
    }

    /**
     * @return array{0: int, 1: User, 2: Teacher}
     */
    private function resolveLecturer(Request $request): array
    {
        /** @var User $actor */
        $actor = $request->user();
        $schoolId = (int) ($actor->getAttribute('jwt_school_id') ?? $actor->school_id);
        $teacher = Teacher::query()->where('school_id', $schoolId)->where('user_id', $actor->id)->first();
        abort_if($teacher === null, 404, 'Không tìm thấy hồ sơ giảng viên.');

        return [$schoolId, $actor, $teacher];
    }
}
