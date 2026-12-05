<?php

namespace App\Console\Commands;

use App\Jobs\SendNotificationJob;
use App\Models\AttendanceRecord;
use App\Models\Enrollment;
use App\Models\Schedule;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FinalizeDailyAttendanceCommand extends Command
{
    protected $signature = 'lms:finalize-daily-attendance {--date= : Target YYYY-MM-DD date (defaults to today)}';

    protected $description = 'Mark missing attendance records as ABSENT for active schedules and notify students exceeding 20% absence';

    public function handle(): int
    {
        $targetDate = $this->option('date')
            ? Carbon::parse((string) $this->option('date'))
            : Carbon::now();

        $dateStr = $targetDate->toDateString();
        $dayOfWeek = $targetDate->dayOfWeekIso === 7 ? 8 : ($targetDate->dayOfWeekIso + 1);

        $schedules = Schedule::query()
            ->with('class')
            ->where('is_active', true)
            ->where('day_of_week', $dayOfWeek)
            ->whereDate('effective_from', '<=', $dateStr)
            ->whereDate('effective_to', '>=', $dateStr)
            ->get();

        $insertedCount = 0;

        foreach ($schedules as $schedule) {
            $enrollments = Enrollment::query()
                ->with('student')
                ->where('school_id', $schedule->school_id)
                ->where('class_id', $schedule->class_id)
                ->where('status', 'ENROLLED')
                ->get();

            if ($enrollments->isEmpty()) {
                continue;
            }

            $existingStudentIds = AttendanceRecord::query()
                ->where('school_id', $schedule->school_id)
                ->where('schedule_id', $schedule->id)
                ->whereDate('attendance_date', $dateStr)
                ->pluck('student_id')
                ->flip()
                ->all();

            $classScheduleIds = Schedule::query()
                ->where('school_id', $schedule->school_id)
                ->where('class_id', $schedule->class_id)
                ->pluck('id')
                ->all();

            foreach ($enrollments as $enrollment) {
                if (isset($existingStudentIds[$enrollment->student_id])) {
                    continue;
                }

                DB::table('attendance_records')->insert([
                    'attendance_records_id' => (string) Str::uuid(),
                    'school_id' => $schedule->school_id,
                    'schedule_id' => $schedule->id,
                    'student_id' => $enrollment->student_id,
                    'attendance_date' => $dateStr,
                    'status' => 'ABSENT',
                    'note' => 'Chốt vắng tự động cuối ngày',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $insertedCount++;

                if ($enrollment->student->user_id > 0) {
                    $total = AttendanceRecord::query()
                        ->where('school_id', $schedule->school_id)
                        ->where('student_id', $enrollment->student_id)
                        ->whereIn('schedule_id', $classScheduleIds)
                        ->count();

                    $absent = AttendanceRecord::query()
                        ->where('school_id', $schedule->school_id)
                        ->where('student_id', $enrollment->student_id)
                        ->whereIn('schedule_id', $classScheduleIds)
                        ->where('status', 'ABSENT')
                        ->count();

                    if ($total > 0 && ($absent / $total) * 100 > 20) {
                        SendNotificationJob::dispatch(
                            schoolId: $schedule->school_id,
                            recipientUserIds: [(int) $enrollment->student->user_id],
                            title: "Cảnh báo chuyên cần lớp {$schedule->class->code}",
                            message: "Tỷ lệ vắng mặt của bạn tại lớp {$schedule->class->code} đã vượt 20% ({$absent}/{$total} buổi) và có nguy cơ bị cấm thi.",
                            type: 'ATTENDANCE',
                            referenceType: 'CLASS',
                            referenceId: $schedule->class_id,
                        );
                    }
                }
            }
        }

        $this->info("Finalized {$insertedCount} missing attendance record(s) for {$dateStr}.");

        return self::SUCCESS;
    }
}
