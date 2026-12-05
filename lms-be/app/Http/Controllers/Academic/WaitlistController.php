<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Academic\WaitlistService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

final class WaitlistController extends Controller
{
    public function __construct(
        private readonly WaitlistService $waitlistService,
    ) {}

    #[OA\Post(path: self::API_PREFIX . '/course-registrations/waitlist', operationId: 'joinCourseWaitlist', tags: ['Course Registrations'], summary: 'Join waitlist for a full class', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 201, description: 'Joined waitlist')])]
    public function store(Request $request): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $schoolId = (int) ($actor->getAttribute('jwt_school_id') ?? $actor->school_id);

        $validated = $request->validate([
            'classId' => ['required', 'string'],
        ]);

        return response()->json(
            $this->waitlistService->join($schoolId, $actor, (string) $validated['classId']),
            201
        );
    }

    #[OA\Delete(path: self::API_PREFIX . '/course-registrations/waitlist/{classId}', operationId: 'leaveCourseWaitlist', tags: ['Course Registrations'], summary: 'Leave waitlist for a class', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')), new OA\Parameter(name: 'classId', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Left waitlist')])]
    public function destroy(Request $request, string $version, string $classId): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $schoolId = (int) ($actor->getAttribute('jwt_school_id') ?? $actor->school_id);

        return response()->json(
            $this->waitlistService->leave($schoolId, $actor, $classId)
        );
    }
}
