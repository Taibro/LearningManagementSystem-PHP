<?php

namespace App\Jobs;

use App\Events\NotificationCreated;
use App\Events\SchoolAnnouncementCreated;
use App\Models\UserDevice;
use App\Services\Database\PostgresContextService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Persist multi-tenant notifications, broadcast real-time updates via Reverb,
 * and fan out Expo mobile push notifications in chunks.
 */
final class SendNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /**
     * @var array<int, int>
     */
    public array $backoff = [10, 30, 60];

    /**
     * @param  array<int, int>  $recipientUserIds
     */
    public function __construct(
        public readonly int $schoolId,
        public readonly array $recipientUserIds,
        public readonly string $title,
        public readonly string $message,
        public readonly string $type = 'GENERAL',
        public readonly ?string $referenceType = null,
        public readonly ?int $referenceId = null,
        public readonly bool $sendPush = true,
        public readonly bool $broadcastToSchoolChannel = false,
    ) {
        $this->onQueue('notifications');
    }

    public function handle(): void
    {
        $recipientIds = array_values(array_unique(array_map('intval', $this->recipientUserIds)));
        if ($recipientIds === []) {
            return;
        }

        $usePostgresRls = config('database.default') === 'pgsql';
        if ($usePostgresRls) {
            PostgresContextService::setContext($this->schoolId, null, 'SYSTEM_WORKER');
        }

        try {
            $now = now();
            $rows = [];
            $userNotificationUuids = [];

            foreach ($recipientIds as $uid) {
                $uuid = (string) Str::uuid();
                $userNotificationUuids[$uid] = $uuid;
                $rows[] = [
                    'notifications_id' => $uuid,
                    'school_id' => $this->schoolId,
                    'recipient_user_id' => $uid,
                    'title' => $this->title,
                    'message' => $this->message,
                    'notification_type' => $this->type,
                    'reference_type' => $this->referenceType,
                    'reference_id' => $this->referenceId,
                    'is_read' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($rows, 500) as $chunk) {
                DB::table('notifications')->insert($chunk);
            }

            $basePayload = [
                'title' => $this->title,
                'body' => $this->message,
                'message' => $this->message,
                'type' => $this->type,
                'referenceType' => $this->referenceType,
                'referenceId' => $this->referenceId,
                'isRead' => false,
                'createdAt' => $now->toIso8601String(),
            ];

            if ($this->broadcastToSchoolChannel) {
                broadcast(new SchoolAnnouncementCreated($this->schoolId, $basePayload));
            } else {
                foreach ($recipientIds as $uid) {
                    broadcast(new NotificationCreated(
                        $this->schoolId,
                        $uid,
                        ['id' => $userNotificationUuids[$uid]] + $basePayload
                    ));
                }
            }

            if ($this->sendPush) {
                $this->dispatchExpoPush($recipientIds);
            }
        } finally {
            if ($usePostgresRls) {
                PostgresContextService::clearContext();
            }
        }
    }

    /**
     * @param  array<int, int>  $recipientIds
     */
    private function dispatchExpoPush(array $recipientIds): void
    {
        $devices = UserDevice::query()
            ->where('school_id', $this->schoolId)
            ->whereIn('user_id', $recipientIds)
            ->where('is_active', true)
            ->select(['id', 'push_token'])
            ->get();

        if ($devices->isEmpty()) {
            return;
        }

        foreach ($devices->chunk(100) as $batch) {
            $batchItems = $batch->values();
            $messages = $batchItems->map(fn (UserDevice $device): array => [
                'to' => $device->push_token,
                'sound' => 'default',
                'title' => $this->title,
                'body' => $this->message,
                'data' => [
                    'type' => $this->type,
                    'referenceType' => $this->referenceType,
                    'referenceId' => $this->referenceId,
                ],
            ])->all();

            $response = Http::timeout(10)
                ->acceptJson()
                ->post('https://exp.host/--/api/v2/push/send', $messages);

            if ($response->successful()) {
                $tickets = $response->json('data', []);
                $deadDeviceIds = [];

                foreach ($tickets as $idx => $ticket) {
                    if (($ticket['details']['error'] ?? null) === 'DeviceNotRegistered') {
                        $device = $batchItems->get($idx);
                        if ($device !== null) {
                            $deadDeviceIds[] = $device->id;
                        }
                    }
                }

                if ($deadDeviceIds !== []) {
                    UserDevice::query()
                        ->whereIn('id', $deadDeviceIds)
                        ->update(['is_active' => false]);
                }
            }
        }
    }
}
