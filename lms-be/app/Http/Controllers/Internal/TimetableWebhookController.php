<?php

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Jobs\SendNotificationJob;
use App\Models\TimetableDraftItem;
use App\Models\TimetableJob;
use App\Services\Database\PostgresContextService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class TimetableWebhookController extends Controller
{
    public function handleCallback(Request $request, string $version, int $jobId): JsonResponse
    {
        $secret = (string) config('services.solver.webhook_secret', '');
        $signatureHeader = (string) $request->header('X-Solver-Signature', '');
        $providedHex = str_starts_with($signatureHeader, 'sha256=')
            ? substr($signatureHeader, 7)
            : $signatureHeader;

        $expectedHex = hash_hmac('sha256', $request->getContent(), $secret);
        if ($secret === '' || $providedHex === '' || ! hash_equals($expectedHex, strtolower($providedHex))) {
            abort(401, 'Invalid solver webhook signature');
        }

        $useOwnerConn = config('database.default') === 'pgsql' && is_array(config('database.connections.pgsql_owner'));
        $jobRecord = $useOwnerConn
            ? DB::connection('pgsql_owner')->table('timetable_jobs')->where('id', $jobId)->first()
            : DB::table('timetable_jobs')->where('id', $jobId)->first();

        abort_if($jobRecord === null, 404, 'Không tìm thấy tiến trình xếp lịch.');

        $schoolId = (int) $jobRecord->school_id;
        $payload = $request->json()->all();

        $usePostgresRls = config('database.default') === 'pgsql';
        if ($usePostgresRls) {
            PostgresContextService::setContext($schoolId, null, 'SYSTEM_WORKER');
        }

        try {
            $assignments = is_array($payload['assignments'] ?? null) ? $payload['assignments'] : [];
            $unscheduledIds = is_array($payload['unscheduled_class_ids'] ?? null) ? $payload['unscheduled_class_ids'] : [];

            DB::transaction(function () use ($jobId, $schoolId, $payload, $assignments, $unscheduledIds): void {
                $periodBlocks = [[1, 3], [4, 6], [7, 9], [10, 12]];

                foreach ($assignments as $assignment) {
                    $dayOfWeek = $assignment['day_of_week'] ?? null;
                    $startPeriod = $assignment['start_period'] ?? null;
                    $endPeriod = $assignment['end_period'] ?? null;

                    if (($dayOfWeek === null || $startPeriod === null || $endPeriod === null) && isset($assignment['slot_id'])) {
                        $zeroBased = max(0, (int) $assignment['slot_id'] - 1);
                        $dayOfWeek = 2 + intdiv($zeroBased, 4);
                        [$startPeriod, $endPeriod] = $periodBlocks[$zeroBased % 4];
                    }

                    TimetableDraftItem::query()
                        ->where('job_id', $jobId)
                        ->where('school_id', $schoolId)
                        ->where('id', (int) $assignment['class_id'])
                        ->update([
                            'room_id' => (int) $assignment['room_id'],
                            'teacher_id' => (int) $assignment['teacher_id'],
                            'day_of_week' => (int) $dayOfWeek,
                            'start_period' => (int) $startPeriod,
                            'end_period' => (int) $endPeriod,
                            'status' => 'ASSIGNED',
                            'conflict_reason' => null,
                            'updated_at' => now(),
                        ]);
                }

                if ($unscheduledIds !== []) {
                    TimetableDraftItem::query()
                        ->where('job_id', $jobId)
                        ->where('school_id', $schoolId)
                        ->whereIn('id', array_map('intval', $unscheduledIds))
                        ->update([
                            'status' => 'UNSCHEDULED',
                            'conflict_reason' => 'Thiếu phòng học hoặc giảng viên trống lịch.',
                            'updated_at' => now(),
                        ]);
                }

                TimetableJob::query()
                    ->where('id', $jobId)
                    ->where('school_id', $schoolId)
                    ->update([
                        'status' => 'COMPLETED',
                        'stats' => json_encode([
                            'solverStatus' => $payload['status'] ?? 'UNKNOWN',
                            'assigned' => count($assignments),
                            'unscheduled' => count($unscheduledIds),
                            'objectiveCost' => $payload['objective_cost'] ?? null,
                            'wallTimeSeconds' => $payload['wall_time_seconds'] ?? null,
                        ]),
                        'finished_at' => now(),
                        'updated_at' => now(),
                    ]);
            });

            if ($jobRecord->created_by !== null) {
                $assignedCount = count($assignments);
                $unscheduledCount = count($unscheduledIds);

                SendNotificationJob::dispatch(
                    schoolId: $schoolId,
                    recipientUserIds: [(int) $jobRecord->created_by],
                    title: 'Hoàn tất xếp lịch tự động đầu học kỳ',
                    message: "Đã xếp thành công {$assignedCount} lớp ({$unscheduledCount} lớp cần xử lý thủ công).",
                    type: 'SCHEDULE_CHANGE',
                    referenceType: 'TIMETABLE_JOB',
                    referenceId: $jobId,
                );
            }

            return response()->json(['status' => 'OK']);
        } finally {
            if ($usePostgresRls) {
                PostgresContextService::clearContext();
            }
        }
    }
}
