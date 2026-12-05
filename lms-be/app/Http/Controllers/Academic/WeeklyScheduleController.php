<?php

namespace App\Http\Controllers\Academic;

use App\DTOs\Academic\GetWeeklyScheduleRequestDto;
use App\DTOs\Academic\WeeklyScheduleResponseDto;
use App\DTOs\Common\ErrorResponseDto;
use App\DTOs\Common\MessageResponseDto;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Contracts\WeeklyScheduleServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

#[OA\Tag(name: 'Schedules', description: 'API endpoints for weekly study and teaching schedule projection')]
class WeeklyScheduleController extends Controller
{
    private const SCHEDULES_PREFIX = self::API_PREFIX . '/schedules';

    public function __construct(
        private readonly WeeklyScheduleServiceInterface $weeklyScheduleService,
    ) {}

    /**
     * GET /api/{version}/schedules/weekly
     */
    #[OA\Get(
        path: self::SCHEDULES_PREFIX . '/weekly',
        operationId: 'getWeeklySchedule',
        tags: ['Schedules'],
        summary: 'Get projected Monday-to-Sunday weekly schedule with approved exceptions and Redis cache',
        description: 'Projects the authenticated student or lecturer weekly timetable in Asia/Ho_Chi_Minh timezone, overlaying approved schedule exceptions (CANCELLED, ROOM_CHANGED, TEACHER_CHANGED, RESCHEDULED, and substitute teaching) with 15-minute Redis caching.',
        parameters: [
            new OA\Parameter(
                name: 'version',
                in: 'path',
                required: true,
                description: 'API version (e.g. v1)',
                schema: new OA\Schema(type: 'string', default: 'v1')
            ),
            new OA\Parameter(
                name: 'date',
                in: 'query',
                required: false,
                description: 'Any date within the target week in Y-m-d format (defaults to today in Asia/Ho_Chi_Minh)',
                schema: new OA\Schema(type: 'string')
            ),
            new OA\Parameter(
                name: 'view',
                in: 'query',
                required: false,
                description: 'Optional role perspective (STUDENT or LECTURER) when the user holds multiple roles',
                schema: new OA\Schema(type: 'string')
            ),
        ],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Weekly schedule projected successfully',
                content: new OA\JsonContent(ref: WeeklyScheduleResponseDto::class)
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated',
                content: new OA\JsonContent(ref: ErrorResponseDto::class)
            ),
            new OA\Response(
                response: 403,
                description: 'Forbidden (requires STUDENT or LECTURER role)',
                content: new OA\JsonContent(ref: ErrorResponseDto::class)
            ),
            new OA\Response(
                response: 404,
                description: 'Student or lecturer profile not found',
                content: new OA\JsonContent(ref: ErrorResponseDto::class)
            ),
            new OA\Response(
                response: 422,
                description: 'Invalid query parameters',
                content: new OA\JsonContent(ref: ErrorResponseDto::class)
            ),
        ]
    )]
    public function weekly(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return response()->json(new MessageResponseDto('Unauthenticated.'), 401);
        }

        $dto = GetWeeklyScheduleRequestDto::fromRequest($request);

        return response()->json($this->weeklyScheduleService->getWeeklySchedule($user, $dto));
    }
}
