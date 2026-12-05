<?php

namespace App\Http\Controllers\SchoolAdmin;

use App\Http\Controllers\Concerns\HandlesAiChatbot;
use App\Http\Controllers\Controller;
use App\Http\Requests\Ai\AskAiChatbotRequest;
use App\Services\Ai\GeminiChatbotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

final class SchoolAdminAiChatbotController extends Controller
{
    use HandlesAiChatbot;

    public function __construct(
        private readonly GeminiChatbotService $chatbot,
    ) {}

    #[OA\Post(
        path: self::API_PREFIX . '/school-admin/ai-chat',
        operationId: 'askSchoolAdminAiChatbot',
        tags: ['AI Assistant'],
        summary: 'Ask the school admin AI assistant a question',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['message'],
                properties: [
                    new OA\Property(property: 'message', type: 'string', maxLength: 500, example: 'Thống kê tổng quan của trường hiện tại?'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'AI reply generated'),
            new OA\Response(response: 422, description: 'Validation failed'),
            new OA\Response(response: 429, description: 'Rate limit exceeded'),
            new OA\Response(response: 503, description: 'AI service unavailable'),
        ]
    )]
    public function ask(AskAiChatbotRequest $request): JsonResponse
    {
        return $this->handleAsk($request, $this->chatbot, 'SCHOOL_ADMIN');
    }

    #[OA\Get(
        path: self::API_PREFIX . '/school-admin/ai-chat/history',
        operationId: 'getSchoolAdminAiChatHistory',
        tags: ['AI Assistant'],
        summary: 'Get recent AI chat messages for the authenticated school admin',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')),
            new OA\Parameter(name: 'limit', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 30)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'AI chat history retrieved'),
        ]
    )]
    public function history(Request $request): JsonResponse
    {
        return $this->handleHistory($request, $this->chatbot);
    }

    #[OA\Delete(
        path: self::API_PREFIX . '/school-admin/ai-chat/history',
        operationId: 'clearSchoolAdminAiChatHistory',
        tags: ['AI Assistant'],
        summary: 'Clear AI chat history for the authenticated school admin',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'AI chat history cleared'),
        ]
    )]
    public function clearHistory(Request $request): JsonResponse
    {
        return $this->handleClearHistory($request, $this->chatbot);
    }
}
