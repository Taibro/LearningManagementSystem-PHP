<?php

namespace App\Services\Timetable;

use App\Jobs\SendNotificationJob;
use App\Models\Teacher;
use App\Models\TimetableDraftItem;
use App\Models\TimetableJob;
use App\Services\Chat\ClassChatSyncService;
use App\Services\Contracts\ClassSlotStoreInterface;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Atomically promotes a COMPLETED timetable batch draft into classes, teacher assignments,
 * active schedules, Redis slot counters, and real-time notifications.
 */
final class BatchTimetablePublishService
{
    public function __construct(
        private readonly ClassSlotStoreInterface $slotStore,
    ) {}

    /**
     * @return array{jobId: int, jobUuid: string, status: string, publishedClasses: int}
     */
    public function publish(int $jobId, int $schoolId, int $adminUserId): array
    {
        $createdClassSlots = [];
        $teacherClassCounts = [];
        $jobUuid = '';

        DB::transaction(function () use ($jobId, $schoolId, $adminUserId, &$createdClassSlots, &$teacherClassCounts, &$jobUuid): void {
            $job = TimetableJob::query()
                ->where('id', $jobId)
                ->where('school_id', $schoolId)
                ->lockForUpdate()
                ->first();

            abort_if($job === null, 404, 'Không tìm thấy tiến trình xếp lịch.');
            abort_if($job->status !== 'COMPLETED', 409, 'Chỉ có thể Publish bản nháp ở trạng thái COMPLETED.');

            $jobUuid = $job->timetable_jobs_id;

            $drafts = TimetableDraftItem::query()
                ->where('job_id', $job->id)
                ->where('school_id', $schoolId)
                ->where('status', 'ASSIGNED')
                ->get();

            abort_if($drafts->isEmpty(), 422, 'Không có lớp hợp lệ nào để Publish.');

            $now = Carbon::now();

            foreach ($drafts as $item) {
                abort_if(
                    $item->teacher_id === null
                    || $item->room_id === null
                    || $item->day_of_week === null
                    || $item->start_period === null
                    || $item->end_period === null,
                    422,
                    "Lớp {$item->class_code} chưa được gán đủ giảng viên, phòng hoặc ca học."
                );

                $classUuid = (string) Str::uuid();
                $classId = DB::table('classes')->insertGetId([
                    'classes_id' => $classUuid,
                    'school_id' => $item->school_id,
                    'semester_id' => $job->semester_id,
                    'course_id' => $item->course_id,
                    'teacher_id' => $item->teacher_id,
                    'code' => $item->class_code,
                    'name' => $item->class_name,
                    'max_students' => $item->max_students,
                    'status' => 'UPCOMING',
                    'created_by' => $adminUserId,
                    'updated_by' => $adminUserId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                DB::table('class_teacher')->insert([
                    'class_teacher_id' => (string) Str::uuid(),
                    'school_id' => $item->school_id,
                    'class_id' => $classId,
                    'teacher_id' => $item->teacher_id,
                    'role' => 'MAIN',
                    'assigned_periods' => ($item->end_period - $item->start_period + 1) * 15,
                    'note' => 'Phân công tự động (Batch OR-Tools CP-SAT)',
                    'created_by' => $adminUserId,
                    'updated_by' => $adminUserId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                DB::table('schedules')->insert([
                    'schedules_id' => (string) Str::uuid(),
                    'school_id' => $item->school_id,
                    'class_id' => $classId,
                    'room_id' => $item->room_id,
                    'day_of_week' => $item->day_of_week,
                    'start_period' => $item->start_period,
                    'end_period' => $item->end_period,
                    'start_time' => $this->periodToStartTime((int) $item->start_period),
                    'end_time' => $this->periodToEndTime((int) $item->end_period),
                    'effective_from' => $item->effective_from->toDateString(),
                    'effective_to' => $item->effective_to->toDateString(),
                    'session_type' => $item->session_type,
                    'is_active' => true,
                    'created_by' => $adminUserId,
                    'updated_by' => $adminUserId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $createdClassSlots[] = [
                    'classId' => $classId,
                    'className' => $item->class_name,
                    'teacherId' => (int) $item->teacher_id,
                    'classUuid' => $classUuid,
                    'maxStudents' => (int) $item->max_students,
                ];

                $tid = (int) $item->teacher_id;
                $teacherClassCounts[$tid] = ($teacherClassCounts[$tid] ?? 0) + 1;
            }

            $job->update([
                'status' => 'PUBLISHED',
                'published_by' => $adminUserId,
                'published_at' => $now,
            ]);
        });

        $teacherUserIdsByTeacherId = $teacherClassCounts !== []
            ? Teacher::query()
                ->where('school_id', $schoolId)
                ->whereIn('id', array_keys($teacherClassCounts))
                ->pluck('user_id', 'id')
                ->map(fn ($uid): int => (int) $uid)
                ->all()
            : [];

        $chatSync = app(ClassChatSyncService::class);
        foreach ($createdClassSlots as $slotEntry) {
            $this->slotStore->initializeClass(
                classUuid: $slotEntry['classUuid'],
                availableSlots: $slotEntry['maxStudents'],
                enrolledStudentUuids: [],
            );

            $chatSync->ensureClassGroupConversation(
                schoolId: $schoolId,
                classId: $slotEntry['classId'],
                className: $slotEntry['className'],
                teacherUserId: $teacherUserIdsByTeacherId[$slotEntry['teacherId']] ?? null,
            );
        }

        $this->notifyPublishedParticipants($schoolId, $jobId, $adminUserId, count($createdClassSlots), $teacherClassCounts);

        return [
            'jobId' => $jobId,
            'jobUuid' => $jobUuid,
            'status' => 'PUBLISHED',
            'publishedClasses' => count($createdClassSlots),
        ];
    }

    /**
     * @param  array<int, int>  $teacherClassCounts
     */
    private function notifyPublishedParticipants(
        int $schoolId,
        int $jobId,
        int $adminUserId,
        int $publishedCount,
        array $teacherClassCounts,
    ): void {
        if ($teacherClassCounts !== []) {
            $teachers = Teacher::query()
                ->where('school_id', $schoolId)
                ->whereIn('id', array_keys($teacherClassCounts))
                ->get(['id', 'user_id']);

            foreach ($teachers as $teacher) {
                if ((int) $teacher->user_id <= 0) {
                    continue;
                }
                $assignedClasses = $teacherClassCounts[(int) $teacher->id] ?? 0;
                SendNotificationJob::dispatch(
                    schoolId: $schoolId,
                    recipientUserIds: [(int) $teacher->user_id],
                    title: 'Lịch giảng dạy học kỳ mới đã được ban hành',
                    message: "Bạn vừa được phân công giảng dạy {$assignedClasses} lớp học phần mới. Vui lòng kiểm tra lịch dạy hàng tuần.",
                    type: 'SCHEDULE_CHANGE',
                    referenceType: 'TIMETABLE_JOB',
                    referenceId: $jobId,
                );
            }
        }

        SendNotificationJob::dispatch(
            schoolId: $schoolId,
            recipientUserIds: [$adminUserId],
            title: 'Đã ban hành thời khóa biểu hàng loạt',
            message: "Đã publish thành công {$publishedCount} lớp học phần và đồng bộ slot đăng ký môn học.",
            type: 'SCHEDULE_CHANGE',
            referenceType: 'TIMETABLE_JOB',
            referenceId: $jobId,
        );
    }

    private function periodToStartTime(int $period): string
    {
        return match ($period) {
            1 => '07:00:00',
            4 => '09:45:00',
            7 => '12:30:00',
            10 => '15:15:00',
            default => sprintf('%02d:00:00', min(21, 6 + $period)),
        };
    }

    private function periodToEndTime(int $period): string
    {
        return match ($period) {
            3 => '09:30:00',
            6 => '12:15:00',
            9 => '15:00:00',
            12 => '17:45:00',
            default => sprintf('%02d:45:00', min(22, 6 + $period)),
        };
    }
}
