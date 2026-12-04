<?php

namespace App\Http\Controllers\Academic;

use App\DTOs\Academic\CreateClassRequestDto;
use App\DTOs\Academic\CreatedClassResponseDto;
use App\DTOs\Common\ErrorResponseDto;
use App\DTOs\Common\MessageResponseDto;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Contracts\AcademicClassServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

#[OA\Tag(name: 'Classes', description: 'API endpoints for academic class management and auto-scheduling')]
class CourseClassController extends Controller
{
    private const CLASSES_PREFIX = self::API_PREFIX . '/classes';

    public function __construct(
        private readonly AcademicClassServiceInterface $academicClassService,
    ) {}

    /**
     * POST /api/{version}/classes
     */
    #[OA\Post(
        path: self::CLASSES_PREFIX,
        operationId: 'createAcademicClass',
        tags: ['Classes'],
        summary: 'Create an academic course class with fallback auto teacher assignment and auto-scheduling',
        description: 'Creates a new course class using public UUID identifiers exclusively, optionally assigns a lecturer automatically using Weighted Min-Load Greedy scoring, and generates conflict-free schedules.',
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
            content: new OA\JsonContent(ref: CreateClassRequestDto::class)
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Class created and scheduled successfully',
                content: new OA\JsonContent(ref: CreatedClassResponseDto::class)
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated',
                content: new OA\JsonContent(ref: ErrorResponseDto::class)
            ),
            new OA\Response(
                response: 403,
                description: 'Forbidden (requires SCHOOL_ADMIN or SAAS_ADMIN role)',
                content: new OA\JsonContent(ref: ErrorResponseDto::class)
            ),
            new OA\Response(
                response: 404,
                description: 'Semester, course, teacher, or branch UUID not found in tenant',
                content: new OA\JsonContent(ref: ErrorResponseDto::class)
            ),
            new OA\Response(
                response: 422,
                description: 'Validation error, overloaded teachers, duplicate code, or no conflict-free slot available',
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

        $dto = CreateClassRequestDto::fromRequest($request);
        $response = $this->academicClassService->createClass($user, $dto, $request->ip());

        return response()->json($response, 201);
    }
}
