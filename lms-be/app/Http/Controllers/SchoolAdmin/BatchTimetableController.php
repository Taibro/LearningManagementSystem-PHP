<?php

namespace App\Http\Controllers\SchoolAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Timetable\BatchGenerateTimetableRequest;
use App\Http\Requests\Timetable\UpdateTimetableDraftItemRequest;
use App\Jobs\GenerateSemesterTimetableJob;
use App\Models\Course;
use App\Models\Room;
use App\Models\Semester;
use App\Models\Teacher;
use App\Models\TimetableDraftItem;
use App\Models\TimetableJob;
use App\Models\User;
use App\Services\Timetable\BatchTimetablePublishService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use OpenApi\Attributes as OA;

#[OA\Tag(name: 'Batch Timetable', description: 'API endpoints for batch timetable generation, drafts, and publishing')]
final class BatchTimetableController extends Controller
{
    #[OA\Post(path: self::API_PREFIX . '/school-admin/semesters/{semesterId}/timetable/batch-generate', operationId: 'generateBatchTimetable', tags: ['Batch Timetable'], summary: 'Trigger batch timetable generation for a semester', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')), new OA\Parameter(name: 'semesterId', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 202, description: 'Batch timetable job queued')])]
    public function generate(BatchGenerateTimetableRequest $request, string $version, string $semesterId): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $schoolId = (int) ($user->getAttribute('jwt_school_id') ?? $user->school_id);

        $semester = $this->resolveSemester($semesterId, $schoolId);
        $validated = $request->validated();

        $this->assertCoursesExistInSchool($validated['items'], $schoolId);

        $lock = Cache::lock("batch_sched:{$schoolId}:{$semester->id}", 120);
        if (! $lock->get()) {
            return response()->json([
                'message' => 'Học kỳ này đang có một tiến trình xếp lịch đang chạy.',
            ], 409);
        }

        try {
            $hasActiveJob = TimetableJob::query()
                ->where('school_id', $schoolId)
                ->where('semester_id', $semester->id)
                ->whereIn('status', ['QUEUED', 'PROCESSING'])
                ->exists();

            if ($hasActiveJob) {
                return response()->json([
                    'message' => 'Đã tồn tại Job đang chờ xử lý.',
                ], 409);
            }

            $job = TimetableJob::query()->create([
                'timetable_jobs_id' => (string) Str::uuid(),
                'school_id' => $schoolId,
                'semester_id' => $semester->id,
                'status' => 'QUEUED',
                'input_payload' => $validated,
                'created_by' => $user->id,
            ]);

            GenerateSemesterTimetableJob::dispatch($job->id, $schoolId, $version)->afterCommit();

            return response()->json([
                'jobId' => $job->id,
                'jobUuid' => $job->timetable_jobs_id,
                'status' => 'QUEUED',
            ], 202);
        } finally {
            $lock->release();
        }
    }

    #[OA\Get(path: self::API_PREFIX . '/school-admin/timetable-jobs/{jobId}', operationId: 'getBatchTimetableJob', tags: ['Batch Timetable'], summary: 'Get batch timetable job status', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')), new OA\Parameter(name: 'jobId', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Job status retrieved')])]
    public function show(Request $request, string $version, string $jobId): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $schoolId = (int) ($user->getAttribute('jwt_school_id') ?? $user->school_id);

        $job = $this->resolveJob($jobId, $schoolId);

        return response()->json([
            'jobId' => $job->id,
            'jobUuid' => $job->timetable_jobs_id,
            'semesterId' => $job->semester_id,
            'status' => $job->status,
            'stats' => $job->stats,
            'errorMessage' => $job->error_message,
            'startedAt' => $job->started_at?->toIso8601String(),
            'finishedAt' => $job->finished_at?->toIso8601String(),
            'publishedAt' => $job->published_at?->toIso8601String(),
        ]);
    }

    #[OA\Get(path: self::API_PREFIX . '/school-admin/timetable-jobs/{jobId}/drafts', operationId: 'listBatchTimetableDrafts', tags: ['Batch Timetable'], summary: 'List draft items for a batch timetable job', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')), new OA\Parameter(name: 'jobId', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Draft items retrieved')])]
    public function drafts(Request $request, string $version, string $jobId): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $schoolId = (int) ($user->getAttribute('jwt_school_id') ?? $user->school_id);

        $job = $this->resolveJob($jobId, $schoolId);

        $query = TimetableDraftItem::query()
            ->where('job_id', $job->id)
            ->where('school_id', $schoolId)
            ->orderByRaw("CASE WHEN status = 'UNSCHEDULED' THEN 0 ELSE 1 END")
            ->orderBy('id');

        if ($request->filled('status')) {
            $query->where('status', strtoupper((string) $request->query('status')));
        }

        return response()->json([
            'jobId' => $job->id,
            'jobUuid' => $job->timetable_jobs_id,
            'items' => $query->get(),
        ]);
    }

    #[OA\Put(path: self::API_PREFIX . '/school-admin/timetable-jobs/{jobId}/drafts/{itemId}', operationId: 'updateBatchTimetableDraftItem', tags: ['Batch Timetable'], summary: 'Update a draft item in a batch timetable job', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')), new OA\Parameter(name: 'jobId', in: 'path', required: true, schema: new OA\Schema(type: 'string')), new OA\Parameter(name: 'itemId', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Draft item updated')])]
    public function updateDraftItem(
        UpdateTimetableDraftItemRequest $request,
        string $version,
        string $jobId,
        int $itemId
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();
        $schoolId = (int) ($user->getAttribute('jwt_school_id') ?? $user->school_id);

        $job = $this->resolveJob($jobId, $schoolId);
        abort_if($job->status !== 'COMPLETED', 409, 'Chỉ có thể chỉnh sửa bản nháp khi tiến trình ở trạng thái COMPLETED.');

        $draft = TimetableDraftItem::query()
            ->where('job_id', $job->id)
            ->where('school_id', $schoolId)
            ->where('id', $itemId)
            ->first();

        abort_if($draft === null, 404, 'Không tìm thấy lớp nháp trong tiến trình này.');

        $data = $request->validated();
        $teacher = $this->resolveTeacher((string) $data['teacherId'], $schoolId);
        $room = $this->resolveRoom((string) $data['roomId'], $schoolId);

        $conflict = TimetableDraftItem::query()
            ->where('job_id', $job->id)
            ->where('school_id', $schoolId)
            ->where('id', '!=', $draft->id)
            ->where('status', 'ASSIGNED')
            ->where('day_of_week', (int) $data['dayOfWeek'])
            ->where('start_period', '<=', (int) $data['endPeriod'])
            ->where('end_period', '>=', (int) $data['startPeriod'])
            ->where(function ($query) use ($room, $teacher): void {
                $query->where('room_id', $room->id)
                    ->orWhere('teacher_id', $teacher->id);
            })
            ->exists();

        if ($conflict) {
            return response()->json([
                'message' => 'Phòng học hoặc Giảng viên bị trùng lịch trong bản nháp.',
            ], 422);
        }

        $draft->update([
            'teacher_id' => $teacher->id,
            'room_id' => $room->id,
            'day_of_week' => (int) $data['dayOfWeek'],
            'start_period' => (int) $data['startPeriod'],
            'end_period' => (int) $data['endPeriod'],
            'status' => 'ASSIGNED',
            'conflict_reason' => null,
        ]);

        return response()->json([
            'message' => 'Cập nhật lớp nháp thành công.',
            'item' => $draft->fresh(),
        ]);
    }

    #[OA\Post(path: self::API_PREFIX . '/school-admin/timetable-jobs/{jobId}/publish', operationId: 'publishBatchTimetableJob', tags: ['Batch Timetable'], summary: 'Publish a batch timetable job', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')), new OA\Parameter(name: 'jobId', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Timetable published')])]
    public function publish(
        Request $request,
        string $version,
        string $jobId,
        BatchTimetablePublishService $publishService
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();
        $schoolId = (int) ($user->getAttribute('jwt_school_id') ?? $user->school_id);

        $job = $this->resolveJob($jobId, $schoolId);
        $result = $publishService->publish($job->id, $schoolId, $user->id);

        return response()->json($result, 200);
    }

    #[OA\Delete(path: self::API_PREFIX . '/school-admin/timetable-jobs/{jobId}', operationId: 'discardBatchTimetableJob', tags: ['Batch Timetable'], summary: 'Discard a batch timetable job', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')), new OA\Parameter(name: 'jobId', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Job discarded')])]
    public function discard(Request $request, string $version, string $jobId): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $schoolId = (int) ($user->getAttribute('jwt_school_id') ?? $user->school_id);

        $job = $this->resolveJob($jobId, $schoolId);

        $updated = TimetableJob::query()
            ->where('id', $job->id)
            ->where('school_id', $schoolId)
            ->whereIn('status', ['COMPLETED', 'FAILED'])
            ->update(['status' => 'DISCARDED']);

        abort_if($updated === 0, 409, 'Không thể hủy tiến trình ở trạng thái hiện tại.');

        return response()->json([
            'message' => 'Đã hủy bản nháp thành công.',
            'jobId' => $job->id,
            'status' => 'DISCARDED',
        ]);
    }

    private function resolveSemester(string $semesterParam, int $schoolId): Semester
    {
        $query = Semester::query()->where('school_id', $schoolId);
        if (ctype_digit($semesterParam)) {
            $query->where('id', (int) $semesterParam);
        } elseif (Str::isUuid($semesterParam)) {
            $query->where('semesters_id', $semesterParam);
        } else {
            abort(404, 'Không tìm thấy học kỳ.');
        }

        $semester = $query->first();
        abort_if($semester === null, 404, 'Không tìm thấy học kỳ.');

        return $semester;
    }

    private function resolveJob(string $jobParam, int $schoolId): TimetableJob
    {
        $query = TimetableJob::query()->where('school_id', $schoolId);
        if (ctype_digit($jobParam)) {
            $query->where('id', (int) $jobParam);
        } elseif (Str::isUuid($jobParam)) {
            $query->where('timetable_jobs_id', $jobParam);
        } else {
            abort(404, 'Không tìm thấy tiến trình xếp lịch.');
        }

        $job = $query->first();
        abort_if($job === null, 404, 'Không tìm thấy tiến trình xếp lịch.');

        return $job;
    }

    private function resolveTeacher(string $teacherParam, int $schoolId): Teacher
    {
        $query = Teacher::query()->where('school_id', $schoolId)->where('status', 'ACTIVE');
        if (ctype_digit($teacherParam)) {
            $query->where('id', (int) $teacherParam);
        } elseif (Str::isUuid($teacherParam)) {
            $query->where('teachers_id', $teacherParam);
        } else {
            abort(422, 'Giảng viên không hợp lệ.');
        }

        $teacher = $query->first();
        abort_if($teacher === null, 422, 'Không tìm thấy giảng viên hợp lệ trong trường.');

        return $teacher;
    }

    private function resolveRoom(string $roomParam, int $schoolId): Room
    {
        $query = Room::query()->where('school_id', $schoolId)->where('is_active', true);
        if (ctype_digit($roomParam)) {
            $query->where('id', (int) $roomParam);
        } elseif (Str::isUuid($roomParam)) {
            $query->where('rooms_id', $roomParam);
        } else {
            abort(422, 'Phòng học không hợp lệ.');
        }

        $room = $query->first();
        abort_if($room === null, 422, 'Không tìm thấy phòng học hợp lệ trong trường.');

        return $room;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function assertCoursesExistInSchool(array $items, int $schoolId): void
    {
        $rawIds = array_values(array_unique(array_map(
            fn (array $item): string => (string) ($item['courseId'] ?? ''),
            $items
        )));

        $numericIds = array_map('intval', array_filter($rawIds, fn (string $v): bool => ctype_digit($v)));
        $uuids = array_values(array_filter($rawIds, fn (string $v): bool => Str::isUuid($v)));

        abort_if(count($numericIds) + count($uuids) === 0, 422, 'Danh sách môn học không hợp lệ.');

        $foundCourses = Course::query()
            ->where('school_id', $schoolId)
            ->where(function ($query) use ($numericIds, $uuids): void {
                if ($numericIds !== []) {
                    $query->orWhereIn('id', $numericIds);
                }
                if ($uuids !== []) {
                    $query->orWhereIn('courses_id', $uuids);
                }
            })
            ->get(['id', 'courses_id']);

        $validKeys = [];
        foreach ($foundCourses as $course) {
            $validKeys[(string) $course->id] = true;
            $validKeys[$course->courses_id] = true;
        }

        foreach ($rawIds as $rawId) {
            abort_if(! isset($validKeys[$rawId]), 422, "Môn học {$rawId} không tồn tại trong trường hiện tại.");
        }
    }
}
