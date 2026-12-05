<?php

namespace App\Http\Controllers\Notification;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

#[OA\Tag(name: 'Notifications', description: 'API endpoints for user notifications and push devices')]
class NotificationController extends Controller
{
    #[OA\Get(
        path: self::API_PREFIX . '/notifications',
        operationId: 'listNotifications',
        tags: ['Notifications'],
        summary: 'List notifications for the authenticated user',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')),
            new OA\Parameter(name: 'perPage', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 20)),
            new OA\Parameter(name: 'unreadOnly', in: 'query', required: false, schema: new OA\Schema(type: 'boolean', default: false)),
        ],
        responses: [new OA\Response(response: 200, description: 'Notifications retrieved')]
    )]
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $schoolId = (int) ($user->getAttribute('jwt_school_id') ?? $user->school_id);

        $perPage = min(max((int) $request->query('perPage', '20'), 1), 100);
        $unreadOnly = filter_var($request->query('unreadOnly', false), FILTER_VALIDATE_BOOLEAN);

        $baseQuery = Notification::query()
            ->where('school_id', $schoolId)
            ->where('recipient_user_id', $user->id);

        $unreadCount = (clone $baseQuery)->where('is_read', false)->count();

        if ($unreadOnly) {
            $baseQuery->where('is_read', false);
        }

        $paginator = $baseQuery
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);

        $items = collect($paginator->items())->map(fn (Notification $n): array => [
            'id' => $n->notifications_id,
            'title' => $n->title,
            'message' => $n->message,
            'type' => $n->notification_type,
            'referenceType' => $n->reference_type,
            'referenceId' => $n->reference_id,
            'isRead' => $n->is_read,
            'readAt' => $n->read_at?->toIso8601String(),
            'createdAt' => $n->created_at->toIso8601String(),
        ])->all();

        return response()->json([
            'unreadCount' => $unreadCount,
            'items' => $items,
            'meta' => [
                'currentPage' => $paginator->currentPage(),
                'lastPage' => $paginator->lastPage(),
                'perPage' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    #[OA\Patch(
        path: self::API_PREFIX . '/notifications/{notificationId}/read',
        operationId: 'markNotificationRead',
        tags: ['Notifications'],
        summary: 'Mark a notification as read',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')),
            new OA\Parameter(name: 'notificationId', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ],
        responses: [new OA\Response(response: 200, description: 'Notification marked as read')]
    )]
    public function markAsRead(Request $request, string $version, string $notificationId): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $schoolId = (int) ($user->getAttribute('jwt_school_id') ?? $user->school_id);

        $notification = Notification::query()
            ->where('school_id', $schoolId)
            ->where('recipient_user_id', $user->id)
            ->where('notifications_id', $notificationId)
            ->first();

        if ($notification === null) {
            return response()->json([
                'message' => 'Không tìm thấy thông báo yêu cầu.',
            ], 404);
        }

        if (! $notification->is_read) {
            $notification->is_read = true;
            $notification->read_at = Carbon::now();
            $notification->save();
        }

        return response()->json([
            'id' => $notification->notifications_id,
            'isRead' => $notification->is_read,
            'readAt' => $notification->read_at?->toIso8601String(),
        ]);
    }

    #[OA\Patch(
        path: self::API_PREFIX . '/notifications/read-all',
        operationId: 'markAllNotificationsRead',
        tags: ['Notifications'],
        summary: 'Mark all notifications as read',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')),
        ],
        responses: [new OA\Response(response: 200, description: 'All notifications marked as read')]
    )]
    public function markAllAsRead(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $schoolId = (int) ($user->getAttribute('jwt_school_id') ?? $user->school_id);

        $updatedCount = Notification::query()
            ->where('school_id', $schoolId)
            ->where('recipient_user_id', $user->id)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return response()->json([
            'updatedCount' => $updatedCount,
        ]);
    }
}
