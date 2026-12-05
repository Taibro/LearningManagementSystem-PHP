<?php

namespace App\Http\Controllers\Notification;

use App\Http\Controllers\Controller;
use App\Http\Requests\Notification\RegisterUserDeviceRequest;
use App\Models\User;
use App\Models\UserDevice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class UserDeviceController extends Controller
{
    #[OA\Post(
        path: self::API_PREFIX . '/notifications/devices',
        operationId: 'registerNotificationDevice',
        tags: ['Notifications'],
        summary: 'Register a push notification device',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')),
        ],
        responses: [new OA\Response(response: 200, description: 'Device registered')]
    )]
    public function register(RegisterUserDeviceRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $schoolId = (int) ($user->getAttribute('jwt_school_id') ?? $user->school_id);
        $validated = $request->validated();

        $device = UserDevice::query()->updateOrCreate(
            [
                'school_id' => $schoolId,
                'user_id' => $user->id,
                'device_id' => $validated['deviceId'],
            ],
            [
                'platform' => $validated['platform'],
                'push_token' => $validated['pushToken'],
                'is_active' => true,
                'last_active_at' => now(),
            ]
        );

        return response()->json([
            'id' => $device->user_devices_id,
            'deviceId' => $device->device_id,
            'platform' => $device->platform,
            'isActive' => $device->is_active,
            'lastActiveAt' => $device->last_active_at->toIso8601String(),
        ]);
    }

    #[OA\Delete(
        path: self::API_PREFIX . '/notifications/devices/{deviceId}',
        operationId: 'unregisterNotificationDevice',
        tags: ['Notifications'],
        summary: 'Unregister a push notification device',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')),
            new OA\Parameter(name: 'deviceId', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ],
        responses: [new OA\Response(response: 200, description: 'Device unregistered')]
    )]
    public function destroy(Request $request, string $version, string $deviceId): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $schoolId = (int) ($user->getAttribute('jwt_school_id') ?? $user->school_id);

        UserDevice::query()
            ->where('school_id', $schoolId)
            ->where('user_id', $user->id)
            ->where('device_id', $deviceId)
            ->update(['is_active' => false]);

        return response()->json([
            'message' => 'Đã hủy đăng ký thiết bị nhận thông báo.',
            'deviceId' => $deviceId,
            'isActive' => false,
        ]);
    }
}
