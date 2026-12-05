<?php

namespace App\Http\Controllers\Academic;

use App\DTOs\Academic\AvailableCourseRegistrationsResponseDto;
use App\DTOs\Academic\CancelCourseRegistrationResponseDto;
use App\DTOs\Academic\CourseRegistrationResultDto;
use App\DTOs\Academic\ListAvailableClassesRequestDto;
use App\DTOs\Academic\RegisterCourseClassRequestDto;
use App\DTOs\Common\ErrorResponseDto;
use App\DTOs\Common\MessageResponseDto;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Contracts\CourseRegistrationServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

#[OA\Tag(name: 'Course Registrations', description: 'API endpoints for student course registration with Redis + PostgreSQL concurrency protection')]
class CourseRegistrationController extends Controller
{
    private const REGISTRATIONS_PREFIX = self::API_PREFIX . '/course-registrations';

    public function __construct(
        private readonly CourseRegistrationServiceInterface $courseRegistrationService,
    ) {}

    /**
     * GET /api/{version}/course-registrations
     */
    #[OA\Get(
        path: self::REGISTRATIONS_PREFIX,
        operationId: 'listAvailableCourseRegistrations',
        tags: ['Course Registrations'],
        summary: 'List open classes available for student course registration',
        description: 'Lists open UPCOMING/ONGOING classes in the requested semester UUID along with live remaining slots and student eligibility checks.',
        parameters: [
            new OA\Parameter(
                name: 'version',
                in: 'path',
                required: true,
                description: 'API version (e.g. v1)',
                schema: new OA\Schema(type: 'string', default: 'v1')
            ),
            new OA\Parameter(
                name: 'semesterId',
                in: 'query',
                required: true,
                description: 'Public UUID of the semester (semesters.semesters_id)',
                schema: new OA\Schema(type: 'string')
            ),
            new OA\Parameter(
                name: 'type',
                in: 'query',
                required: false,
                description: 'Enrollment type: NORMAL, RETAKE, or IMPROVE',
                schema: new OA\Schema(type: 'string', default: 'NORMAL')
            ),
        ],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Open classes retrieved successfully',
                content: new OA\JsonContent(ref: AvailableCourseRegistrationsResponseDto::class)
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated',
                content: new OA\JsonContent(ref: ErrorResponseDto::class)
            ),
            new OA\Response(
                response: 403,
                description: 'Forbidden (requires STUDENT role)',
                content: new OA\JsonContent(ref: ErrorResponseDto::class)
            ),
            new OA\Response(
                response: 404,
                description: 'Student profile or semester UUID not found',
                content: new OA\JsonContent(ref: ErrorResponseDto::class)
            ),
            new OA\Response(
                response: 422,
                description: 'Validation error',
                content: new OA\JsonContent(ref: ErrorResponseDto::class)
            ),
        ]
    )]
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return response()->json(new MessageResponseDto('Unauthenticated.'), 401);
        }

        $dto = ListAvailableClassesRequestDto::fromRequest($request);

        return response()->json($this->courseRegistrationService->listAvailableClasses($user, $dto));
    }

    /**
     * POST /api/{version}/course-registrations
     */
    #[OA\Post(
        path: self::REGISTRATIONS_PREFIX,
        operationId: 'registerCourseClass',
        tags: ['Course Registrations'],
        summary: 'Register authenticated student into a course class (Redis Lua + PostgreSQL FOR UPDATE)',
        description: 'Enrolls the authenticated student using a 2-layer concurrency guard: Redis student lock + atomic Lua slot reservation, followed by PostgreSQL FOR UPDATE transaction, schedule conflict checks, and tuition invoice recalculation.',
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
            content: new OA\JsonContent(ref: RegisterCourseClassRequestDto::class)
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Enrolled successfully',
                content: new OA\JsonContent(ref: CourseRegistrationResultDto::class)
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated',
                content: new OA\JsonContent(ref: ErrorResponseDto::class)
            ),
            new OA\Response(
                response: 403,
                description: 'Forbidden (requires STUDENT role)',
                content: new OA\JsonContent(ref: ErrorResponseDto::class)
            ),
            new OA\Response(
                response: 404,
                description: 'Student profile or class UUID not found',
                content: new OA\JsonContent(ref: ErrorResponseDto::class)
            ),
            new OA\Response(
                response: 409,
                description: 'Concurrent registration request in progress for this student',
                content: new OA\JsonContent(ref: ErrorResponseDto::class)
            ),
            new OA\Response(
                response: 422,
                description: 'Class full, duplicate enrollment, credit limit exceeded, or schedule conflict',
                content: new OA\JsonContent(ref: ErrorResponseDto::class)
            ),
        ]
    )]
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return response()->json(new MessageResponseDto('Unauthenticated.'), 401);
        }

        $dto = RegisterCourseClassRequestDto::fromRequest($request);
        $result = $this->courseRegistrationService->registerClass($user, $dto, $request->ip());

        return response()->json($result, 201);
    }

    /**
     * DELETE /api/{version}/course-registrations/{classId}
     */
    #[OA\Delete(
        path: self::REGISTRATIONS_PREFIX . '/{classId}',
        operationId: 'cancelCourseRegistration',
        tags: ['Course Registrations'],
        summary: 'Drop an enrolled course class and release its slot in PostgreSQL and Redis',
        parameters: [
            new OA\Parameter(
                name: 'version',
                in: 'path',
                required: true,
                description: 'API version (e.g. v1)',
                schema: new OA\Schema(type: 'string', default: 'v1')
            ),
            new OA\Parameter(
                name: 'classId',
                in: 'path',
                required: true,
                description: 'Public UUID of the class (classes.classes_id)',
                schema: new OA\Schema(type: 'string')
            ),
        ],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Course registration cancelled successfully',
                content: new OA\JsonContent(ref: CancelCourseRegistrationResponseDto::class)
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated',
                content: new OA\JsonContent(ref: ErrorResponseDto::class)
            ),
            new OA\Response(
                response: 403,
                description: 'Forbidden (requires STUDENT role)',
                content: new OA\JsonContent(ref: ErrorResponseDto::class)
            ),
            new OA\Response(
                response: 404,
                description: 'Active enrollment or class UUID not found',
                content: new OA\JsonContent(ref: ErrorResponseDto::class)
            ),
            new OA\Response(
                response: 409,
                description: 'Concurrent registration operation in progress for this student',
                content: new OA\JsonContent(ref: ErrorResponseDto::class)
            ),
            new OA\Response(
                response: 422,
                description: 'Invalid UUID or class cannot be dropped',
                content: new OA\JsonContent(ref: ErrorResponseDto::class)
            ),
        ]
    )]
    public function destroy(Request $request, string $version, string $classId): JsonResponse
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return response()->json(new MessageResponseDto('Unauthenticated.'), 401);
        }

        return response()->json(
            $this->courseRegistrationService->cancelRegistration($user, $classId, $request->ip())
        );
    }
}
