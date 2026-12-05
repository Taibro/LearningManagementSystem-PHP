<?php

namespace App\Console\Commands;

use App\Jobs\SendNotificationJob;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RecoverStaleTimetableJobsCommand extends Command
{
    protected $signature = 'lms:recover-stale-timetable-jobs {--minutes=5 : Minutes after started_at before a PROCESSING job is marked FAILED}';

    protected $description = 'Mark timed-out PROCESSING timetable batch jobs as FAILED and notify creators';

    public function handle(): int
    {
        $minutes = max(1, (int) $this->option('minutes'));
        $cutoff = now()->subMinutes($minutes);

        $useOwnerConn = config('database.default') === 'pgsql' && is_array(config('database.connections.pgsql_owner'));
        $conn = $useOwnerConn ? DB::connection('pgsql_owner') : DB::connection();

        $staleJobs = $conn->table('timetable_jobs')
            ->where('status', 'PROCESSING')
            ->whereNotNull('started_at')
            ->where('started_at', '<=', $cutoff)
            ->get(['id', 'school_id', 'created_by']);

        if ($staleJobs->isEmpty()) {
            $this->info('No stale timetable jobs found.');

            return self::SUCCESS;
        }

        $now = now();
        $staleIds = $staleJobs->pluck('id')->all();

        $conn->table('timetable_jobs')
            ->whereIn('id', $staleIds)
            ->where('status', 'PROCESSING')
            ->update([
                'status' => 'FAILED',
                'error_message' => "Tiến trình xếp lịch quá hạn xử lý (>{$minutes} phút) và đã được thu hồi tự động.",
                'finished_at' => $now,
                'updated_at' => $now,
            ]);

        foreach ($staleJobs as $job) {
            if ($job->created_by !== null) {
                SendNotificationJob::dispatch(
                    schoolId: (int) $job->school_id,
                    recipientUserIds: [(int) $job->created_by],
                    title: 'Tiến trình xếp lịch bị quá hạn',
                    message: "Tiến trình xếp lịch #{$job->id} không nhận được phản hồi từ bộ giải sau {$minutes} phút và đã chuyển sang FAILED.",
                    type: 'SCHEDULE_CHANGE',
                    referenceType: 'TIMETABLE_JOB',
                    referenceId: (int) $job->id,
                );
            }
        }

        $this->info('Recovered '.count($staleIds).' stale timetable job(s).');

        return self::SUCCESS;
    }
}
