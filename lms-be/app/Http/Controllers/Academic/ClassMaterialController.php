<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Jobs\SendNotificationJob;
use App\Models\ClassMaterial;
use App\Models\CourseClass;
use App\Models\Enrollment;
use App\Models\ImageUpload;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Contracts\FileStorageServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use OpenApi\Attributes as OA;

#[OA\Tag(name: 'Class Materials', description: 'API endpoints for class learning materials')]
final class ClassMaterialController extends Controller
{
    public function __construct(
        private readonly FileStorageServiceInterface $fileStorage,
    ) {}

    #[OA\Get(path: self::API_PREFIX . '/classes/{classId}/materials', operationId: 'listClassMaterials', tags: ['Class Materials'], summary: 'List materials for a class', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')), new OA\Parameter(name: 'classId', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Class materials retrieved')])]
    public function index(Request $request, string $version, string $classId): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $schoolId = (int) ($actor->getAttribute('jwt_school_id') ?? $actor->school_id);
        $courseClass = $this->resolveClassAndAssertAccess($classId, $schoolId, $actor, writeRequired: false);

        $items = ClassMaterial::query()
            ->with('fileUpload')
            ->where('school_id', $schoolId)
            ->where('class_id', $courseClass->id)
            ->orderByDesc('id')
            ->get()
            ->map(fn (ClassMaterial $m): array => [
                'id' => $m->class_materials_id,
                'numericId' => $m->id,
                'title' => $m->title,
                'description' => $m->description,
                'fileType' => $m->file_type,
                'fileSize' => $m->file_size,
                'fileUploadId' => $m->file_upload_id,
                'downloadUrl' => $m->fileUpload !== null
                    ? $this->fileStorage->tryGenerateSingleDownloadUrl($m->fileUpload)
                    : null,
                'createdAt' => $m->created_at->toIso8601String(),
            ])
            ->all();

        return response()->json(['items' => $items]);
    }

    #[OA\Post(path: self::API_PREFIX . '/classes/{classId}/materials', operationId: 'createClassMaterial', tags: ['Class Materials'], summary: 'Attach a material to a class', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')), new OA\Parameter(name: 'classId', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 201, description: 'Class material created')])]
    public function store(Request $request, string $version, string $classId): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $schoolId = (int) ($actor->getAttribute('jwt_school_id') ?? $actor->school_id);
        $courseClass = $this->resolveClassAndAssertAccess($classId, $schoolId, $actor, writeRequired: true);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'fileUploadId' => ['required', 'integer', 'min:1'],
        ]);

        $upload = ImageUpload::query()
            ->where('school_id', $schoolId)
            ->where('id', (int) $validated['fileUploadId'])
            ->where('status', ImageUpload::STATUS_UPLOADED)
            ->first();

        abort_if($upload === null, 422, 'Tệp học liệu chưa được xác nhận upload lên R2 hoặc không hợp lệ.');

        $material = ClassMaterial::query()->create([
            'class_materials_id' => (string) Str::uuid(),
            'school_id' => $schoolId,
            'class_id' => $courseClass->id,
            'title' => (string) $validated['title'],
            'description' => $validated['description'] ?? null,
            'file_upload_id' => $upload->id,
            'file_type' => $upload->mime_type,
            'file_size' => $upload->file_size,
            'uploaded_by' => $actor->id,
        ]);

        $studentIds = Enrollment::query()
            ->where('school_id', $schoolId)
            ->where('class_id', $courseClass->id)
            ->where('status', 'ENROLLED')
            ->pluck('student_id')
            ->all();

        $userIds = Student::query()
            ->where('school_id', $schoolId)
            ->whereIn('id', $studentIds)
            ->pluck('user_id')
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->values()
            ->all();

        if ($userIds !== []) {
            SendNotificationJob::dispatch(
                schoolId: $schoolId,
                recipientUserIds: $userIds,
                title: "Học liệu mới: {$courseClass->code}",
                message: "Giảng viên vừa đăng tài liệu \"{$material->title}\" cho lớp {$courseClass->code}.",
                type: 'GENERAL',
                referenceType: 'CLASS_MATERIAL',
                referenceId: $material->id,
            );
        }

        return response()->json([
            'id' => $material->class_materials_id,
            'numericId' => $material->id,
            'title' => $material->title,
            'fileUploadId' => $material->file_upload_id,
            'downloadUrl' => $this->fileStorage->tryGenerateSingleDownloadUrl($upload),
        ], 201);
    }

    #[OA\Delete(path: self::API_PREFIX . '/classes/{classId}/materials/{materialId}', operationId: 'deleteClassMaterial', tags: ['Class Materials'], summary: 'Delete a class material', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')), new OA\Parameter(name: 'classId', in: 'path', required: true, schema: new OA\Schema(type: 'string')), new OA\Parameter(name: 'materialId', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Class material deleted')])]
    public function destroy(Request $request, string $version, string $classId, string $materialId): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $schoolId = (int) ($actor->getAttribute('jwt_school_id') ?? $actor->school_id);
        $courseClass = $this->resolveClassAndAssertAccess($classId, $schoolId, $actor, writeRequired: true);

        $material = ClassMaterial::query()
            ->where('school_id', $schoolId)
            ->where('class_id', $courseClass->id)
            ->where(fn ($q) => ctype_digit($materialId) ? $q->where('id', (int) $materialId) : $q->where('class_materials_id', $materialId))
            ->first();

        abort_if($material === null, 404, 'Không tìm thấy học liệu.');
        $material->delete();

        return response()->json(['message' => 'Đã xóa học liệu thành công.']);
    }

    private function resolveClassAndAssertAccess(
        string $classParam,
        int $schoolId,
        User $actor,
        bool $writeRequired,
    ): CourseClass {
        $courseClass = CourseClass::query()
            ->where('school_id', $schoolId)
            ->where(fn ($q) => ctype_digit($classParam) ? $q->where('id', (int) $classParam) : $q->where('classes_id', $classParam))
            ->first();

        abort_if($courseClass === null, 404, 'Không tìm thấy lớp học phần.');

        $role = strtoupper((string) ($actor->getAttribute('jwt_role') ?: 'STUDENT'));
        if ($role === 'SCHOOL_ADMIN' && ! $writeRequired) {
            return $courseClass;
        }

        if ($role === 'LECTURER') {
            $teacherId = Teacher::query()->where('school_id', $schoolId)->where('user_id', $actor->id)->value('id');
            abort_if($teacherId === null || (int) $courseClass->teacher_id !== (int) $teacherId, 403, 'Bạn không giảng dạy lớp học phần này.');

            return $courseClass;
        }

        abort_if($writeRequired, 403, 'Chỉ giảng viên của lớp mới có quyền cập nhật học liệu.');

        $studentId = Student::query()->where('school_id', $schoolId)->where('user_id', $actor->id)->value('id');
        $enrolled = $studentId !== null && Enrollment::query()
            ->where('school_id', $schoolId)
            ->where('class_id', $courseClass->id)
            ->where('student_id', (int) $studentId)
            ->where('status', 'ENROLLED')
            ->exists();

        abort_if(! $enrolled, 403, 'Bạn chưa đăng ký lớp học phần này.');

        return $courseClass;
    }
}
