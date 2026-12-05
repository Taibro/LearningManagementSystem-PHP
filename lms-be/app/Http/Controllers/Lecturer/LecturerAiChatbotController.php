<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Concerns\HandlesAiChatbot;
use App\Http\Controllers\Controller;
use App\Http\Requests\Ai\AskAiChatbotRequest;
use App\Services\Ai\GeminiChatbotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

final class LecturerAiChatbotController extends Controller
{
    use HandlesAiChatbot;

    public function __construct(
        private readonly GeminiChatbotService $chatbot,
    ) {}

    #[OA\Post(
        path: self::API_PREFIX . '/lecturer/ai-chat',
        operationId: 'askLecturerAiChatbot',
        tags: ['AI Assistant'],
        summary: 'Ask the lecturer AI teaching assistant a question',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['message'],
                properties: [
                    new OA\Property(property: 'message', type: 'string', maxLength: 500, example: 'Tuần này tôi dạy những lớp nào?'),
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
        return $this->handleAsk($request, $this->chatbot, 'LECTURER');
    }

    #[OA\Get(
        path: self::API_PREFIX . '/lecturer/ai-chat/history',
        operationId: 'getLecturerAiChatHistory',
        tags: ['AI Assistant'],
        summary: 'Get recent AI chat messages for the authenticated lecturer',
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
        path: self::API_PREFIX . '/lecturer/ai-chat/history',
        operationId: 'clearLecturerAiChatHistory',
        tags: ['AI Assistant'],
        summary: 'Clear AI chat history for the authenticated lecturer',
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
