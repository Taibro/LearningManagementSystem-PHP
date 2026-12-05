<?php

namespace App\Http\Controllers\Academic;

use App\DTOs\Academic\AttendanceCheckInRequestDto;
use App\DTOs\Academic\AttendanceCheckInResponseDto;
use App\DTOs\Academic\AttendanceQrTokenResponseDto;
use App\DTOs\Academic\GetAttendanceQrTokenRequestDto;
use App\DTOs\Academic\OpenAttendanceQrSessionRequestDto;
use App\DTOs\Common\ErrorResponseDto;
use App\DTOs\Common\MessageResponseDto;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Contracts\AttendanceQrServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

#[OA\Tag(name: 'Attendance', description: 'API endpoints for rotating dynamic QR attendance sessions and student check-in')]
class AttendanceController extends Controller
{
    private const ATTENDANCE_PREFIX = self::API_PREFIX . '/attendance';

    public function __construct(
        private readonly AttendanceQrServiceInterface $attendanceQrService,
    ) {}

    /**
     * POST /api/{version}/attendance/schedules/{scheduleId}/qr-session
     */
    #[OA\Post(
        path: self::ATTENDANCE_PREFIX . '/schedules/{scheduleId}/qr-session',
        operationId: 'openAttendanceQrSession',
        tags: ['Attendance'],
        summary: 'Open a rotating dynamic QR attendance session for a schedule',
        description: 'Allows the assigned lecturer (or approved substitute teacher) to open an active dynamic QR session on Redis and obtain the first 15-second HMAC-signed QR token.',
        parameters: [
            new OA\Parameter(
                name: 'version',
                in: 'path',
                required: true,
                description: 'API version (e.g. v1)',
                schema: new OA\Schema(type: 'string', default: 'v1')
            ),
            new OA\Parameter(
                name: 'scheduleId',
                in: 'path',
                required: true,
                description: 'Public UUID of the schedule (schedules.schedules_id)',
                schema: new OA\Schema(type: 'string')
            ),
        ],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: false,
            content: new OA\JsonContent(ref: OpenAttendanceQrSessionRequestDto::class)
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Dynamic QR session opened and initial token issued',
                content: new OA\JsonContent(ref: AttendanceQrTokenResponseDto::class)
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated',
                content: new OA\JsonContent(ref: ErrorResponseDto::class)
            ),
            new OA\Response(
                response: 403,
                description: 'Forbidden (requires LECTURER role assigned to this schedule)',
                content: new OA\JsonContent(ref: ErrorResponseDto::class)
            ),
            new OA\Response(
                response: 404,
                description: 'Lecturer profile or schedule UUID not found',
                content: new OA\JsonContent(ref: ErrorResponseDto::class)
            ),
            new OA\Response(
                response: 422,
                description: 'Invalid request parameters',
                content: new OA\JsonContent(ref: ErrorResponseDto::class)
            ),
        ]
    )]
    public function openQrSession(Request $request, string $version, string $scheduleId): JsonResponse
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return response()->json(new MessageResponseDto('Unauthenticated.'), 401);
        }

        $dto = OpenAttendanceQrSessionRequestDto::fromRequest($request);
        $response = $this->attendanceQrService->openSession($user, $scheduleId, $dto, $request->ip());

        return response()->json($response, 201);
    }

    /**
     * GET /api/{version}/attendance/schedules/{scheduleId}/qr-token
     */
    #[OA\Get(
        path: self::ATTENDANCE_PREFIX . '/schedules/{scheduleId}/qr-token',
        operationId: 'getCurrentAttendanceQrToken',
        tags: ['Attendance'],
        summary: 'Poll the current rotating 15-second HMAC QR token for projector display',
        parameters: [
            new OA\Parameter(
                name: 'version',
                in: 'path',
                required: true,
                description: 'API version (e.g. v1)',
                schema: new OA\Schema(type: 'string', default: 'v1')
            ),
            new OA\Parameter(
                name: 'scheduleId',
                in: 'path',
                required: true,
                description: 'Public UUID of the schedule (schedules.schedules_id)',
                schema: new OA\Schema(type: 'string')
            ),
            new OA\Parameter(
                name: 'date',
                in: 'query',
                required: false,
                description: 'Optional attendance date in Y-m-d format (defaults to today in Asia/Ho_Chi_Minh)',
                schema: new OA\Schema(type: 'string')
            ),
        ],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Current rotating QR token returned',
                content: new OA\JsonContent(ref: AttendanceQrTokenResponseDto::class)
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated',
                content: new OA\JsonContent(ref: ErrorResponseDto::class)
            ),
            new OA\Response(
                response: 403,
                description: 'Forbidden (requires assigned LECTURER)',
                content: new OA\JsonContent(ref: ErrorResponseDto::class)
            ),
            new OA\Response(
                response: 404,
                description: 'No active QR session found for this schedule and date',
                content: new OA\JsonContent(ref: ErrorResponseDto::class)
            ),
            new OA\Response(
                response: 422,
                description: 'Invalid schedule UUID or query date',
                content: new OA\JsonContent(ref: ErrorResponseDto::class)
            ),
        ]
    )]
    public function getQrToken(Request $request, string $version, string $scheduleId): JsonResponse
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return response()->json(new MessageResponseDto('Unauthenticated.'), 401);
        }

        $dto = GetAttendanceQrTokenRequestDto::fromRequest($request);

        return response()->json($this->attendanceQrService->getCurrentToken($user, $scheduleId, $dto));
    }

    /**
     * POST /api/{version}/attendance/check-in
     */
    #[OA\Post(
        path: self::ATTENDANCE_PREFIX . '/check-in',
        operationId: 'studentAttendanceCheckIn',
        tags: ['Attendance'],
        summary: 'Verify dynamic QR token, GPS geofence, and device fingerprint to record attendance',
        description: 'Verifies HMAC-SHA256 signature within the 15-30s time window, student ENROLLED status, optional Haversine geofence radius, and Redis device lock to record idempotent PRESENT/LATE attendance.',
        parameters: [
            new OA\Parameter(
                name: 'version',
                in: 'path',
                required: true,
                description: 'API version (e.g. v1)',
                schema: new OA\Schema(type: 'string', default: 'v1')
            ),
        ],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: AttendanceCheckInRequestDto::class)
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Attendance checked in (or returned idempotently if already checked in)',
                content: new OA\JsonContent(ref: AttendanceCheckInResponseDto::class)
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated',
                content: new OA\JsonContent(ref: ErrorResponseDto::class)
            ),
            new OA\Response(
                response: 403,
                description: 'Forbidden (unenrolled student, wrong tenant, or device already used by another student)',
                content: new OA\JsonContent(ref: ErrorResponseDto::class)
            ),
            new OA\Response(
                response: 404,
                description: 'Student profile or schedule not found',
                content: new OA\JsonContent(ref: ErrorResponseDto::class)
            ),
            new OA\Response(
                response: 422,
                description: 'Expired/tampered QR token, missing GPS coordinates, or outside allowed distance radius',
                content: new OA\JsonContent(ref: ErrorResponseDto::class)
            ),
        ]
    )]
    public function checkIn(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return response()->json(new MessageResponseDto('Unauthenticated.'), 401);
        }

        $dto = AttendanceCheckInRequestDto::fromRequest($request);

        return response()->json($this->attendanceQrService->checkIn($user, $dto, $request->ip()));
    }
}
