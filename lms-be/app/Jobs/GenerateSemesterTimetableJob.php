<?php

namespace App\Jobs;

use App\Models\Course;
use App\Models\Room;
use App\Models\Teacher;
use App\Models\TimetableDraftItem;
use App\Models\TimetableJob;
use App\Services\Database\PostgresContextService;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Snapshot courses/rooms/teachers into draft rows and dispatch CP-SAT solve request to Modal.com.
 */
final class GenerateSemesterTimetableJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public int $timeout = 60;

    public function __construct(
        public readonly int $jobId,
        public readonly int $schoolId,
        public readonly string $version = 'v1',
    ) {
        $this->onQueue('default');
    }

    public function handle(): void
    {
        $usePostgresRls = config('database.default') === 'pgsql';
        if ($usePostgresRls) {
            PostgresContextService::setContext($this->schoolId, null, 'SYSTEM_WORKER');
        }

        $job = null;

        try {
            $job = TimetableJob::query()
                ->where('school_id', $this->schoolId)
                ->where('id', $this->jobId)
                ->first();

            if ($job === null || $job->status !== 'QUEUED') {
                return;
            }

            $job->update([
                'status' => 'PROCESSING',
                'started_at' => now(),
            ]);

            $input = $job->input_payload;
            $effectiveFrom = Carbon::parse((string) $input['effectiveFrom']);

            /** @var array<int, array<string, mixed>> $requestedItems */
            $requestedItems = $input['items'] ?? [];
            $courses = $this->loadCoursesMap($requestedItems);

            $activeTeachers = Teacher::query()
                ->where('school_id', $this->schoolId)
                ->where('status', 'ACTIVE')
                ->get(['id', 'department_id']);

            $allTeacherIds = $activeTeachers->pluck('id')->map(fn ($id): int => (int) $id)->values()->all();
            $teachersByDept = $activeTeachers->groupBy('department_id');

            $classesPayload = [];
            $courseSequence = [];

            foreach ($requestedItems as $item) {
                $courseKey = (string) ($item['courseId'] ?? '');
                $course = $courses[$courseKey] ?? null;
                if ($course === null) {
                    continue;
                }

                $periodsPerSession = max(1, (int) ($item['periodsPerSession'] ?? 3));
                $weeks = max(1, (int) ceil(max(1, (int) $course->total_periods) / $periodsPerSession));
                $effectiveTo = $effectiveFrom->copy()->addDays($weeks * 7 - 1)->toDateString();
                $roomType = $course->practice_periods > $course->theory_periods ? 'LAB' : 'LECTURE';

                $deptTeachers = $course->department_id !== null
                    ? $teachersByDept->get($course->department_id, collect())
                    : collect();

                $eligibleTeacherIds = $deptTeachers->isNotEmpty()
                    ? $deptTeachers->pluck('id')->map(fn ($id): int => (int) $id)->values()->all()
                    : $allTeacherIds;

                $classCount = (int) $item['classCount'];
                $maxStudents = (int) $item['maxStudents'];
                $startSeq = $courseSequence[$course->id] ?? 1;

                for ($offset = 0; $offset < $classCount; $offset++) {
                    $seq = $startSeq + $offset;
                    $code = sprintf('%s-%d-%02d', $course->code, $job->semester_id, $seq);

                    $draft = TimetableDraftItem::query()->create([
                        'job_id' => $this->jobId,
                        'school_id' => $this->schoolId,
                        'course_id' => $course->id,
                        'class_code' => $code,
                        'class_name' => "{$course->name} - Nhóm {$seq}",
                        'max_students' => $maxStudents,
                        'session_type' => $roomType === 'LAB' ? 'PRACTICE' : 'THEORY',
                        'effective_from' => $effectiveFrom->toDateString(),
                        'effective_to' => $effectiveTo,
                        'status' => 'PENDING',
                    ]);

                    $classesPayload[] = [
                        'id' => $draft->id,
                        'student_count' => $maxStudents,
                        'required_room_type' => $roomType,
                        'eligible_teacher_ids' => $eligibleTeacherIds,
                    ];
                }

                $courseSequence[$course->id] = $startSeq + $classCount;
            }

            $roomsPayload = Room::query()
                ->where('school_id', $this->schoolId)
                ->where('is_active', true)
                ->get(['id', 'capacity', 'room_type'])
                ->map(fn (Room $room): array => [
                    'id' => $room->id,
                    'capacity' => $room->capacity,
                    'room_type' => $room->room_type,
                ])
                ->all();

            $teachersPayload = $activeTeachers
                ->map(fn (Teacher $teacher): array => [
                    'id' => $teacher->id,
                    'max_classes' => 5,
                ])
                ->all();

            $slotsPayload = $this->buildStandardSlots();
            $timeLimit = max(5, min(150, (int) ($input['timeLimitSeconds'] ?? 45)));
            $solverUrl = rtrim((string) config('services.solver.url'), '/').'/solve';

            Http::withHeaders([
                'X-API-Key' => (string) config('services.solver.api_key'),
            ])
                ->acceptJson()
                ->timeout((int) config('services.solver.timeout', 15))
                ->post($solverUrl, [
                    'job_id' => (string) $this->jobId,
                    'semester_id' => $job->semester_id,
                    'callback_url' => route('version.internal.timetables.callback', [
                        'version' => $this->version,
                        'jobId' => $this->jobId,
                    ]),
                    'time_limit_seconds' => $timeLimit,
                    'classes' => $classesPayload,
                    'rooms' => $roomsPayload,
                    'teachers' => $teachersPayload,
                    'slots' => $slotsPayload,
                ])
                ->throw();
        } catch (Throwable $e) {
            TimetableJob::query()
                ->where('school_id', $this->schoolId)
                ->where('id', $this->jobId)
                ->update([
                    'status' => 'FAILED',
                    'error_message' => Str::limit($e->getMessage(), 2000),
                    'finished_at' => now(),
                ]);

            if ($job !== null && $job->created_by !== null) {
                SendNotificationJob::dispatch(
                    schoolId: $this->schoolId,
                    recipientUserIds: [(int) $job->created_by],
                    title: 'Xếp lịch tự động thất bại',
                    message: 'Tiến trình xếp lịch đầu học kỳ gặp sự cố khi kết nối bộ giải. Vui lòng thử lại.',
                    type: 'SCHEDULE_CHANGE',
                    referenceType: 'TIMETABLE_JOB',
                    referenceId: $this->jobId,
                );
            }

            throw $e;
        } finally {
            if ($usePostgresRls) {
                PostgresContextService::clearContext();
            }
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $requestedItems
     * @return array<string, Course>
     */
    private function loadCoursesMap(array $requestedItems): array
    {
        $rawIds = array_values(array_unique(array_map(
            fn (array $item): string => (string) ($item['courseId'] ?? ''),
            $requestedItems
        )));

        $numericIds = array_map('intval', array_filter($rawIds, fn (string $v): bool => ctype_digit($v)));
        $uuids = array_values(array_filter($rawIds, fn (string $v): bool => Str::isUuid($v)));

        $courses = Course::query()
            ->where('school_id', $this->schoolId)
            ->where(function ($query) use ($numericIds, $uuids): void {
                if ($numericIds !== []) {
                    $query->orWhereIn('id', $numericIds);
                }
                if ($uuids !== []) {
                    $query->orWhereIn('courses_id', $uuids);
                }
            })
            ->get();

        $map = [];
        foreach ($courses as $course) {
            $map[(string) $course->id] = $course;
            $map[$course->courses_id] = $course;
        }

        return $map;
    }

    /**
     * @return array<int, array{day_of_week: int, start_period: int, end_period: int, penalty: int}>
     */
    private function buildStandardSlots(): array
    {
        $periodBlocks = [
            [1, 3, 0],
            [4, 6, 20],
            [7, 9, 0],
            [10, 12, 20],
        ];

        $slots = [];
        for ($day = 2; $day <= 7; $day++) {
            $dayPenalty = $day === 7 ? 60 : 0;
            foreach ($periodBlocks as [$start, $end, $blockPenalty]) {
                $slots[] = [
                    'day_of_week' => $day,
                    'start_period' => $start,
                    'end_period' => $end,
                    'penalty' => $blockPenalty + $dayPenalty,
                ];
            }
        }

        return $slots;
    }
}
