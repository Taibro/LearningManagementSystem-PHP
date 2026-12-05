<?php

namespace App\Http\Controllers\Concerns;

use App\Exceptions\AiServiceException;
use App\Http\Requests\Ai\AskAiChatbotRequest;
use App\Models\User;
use App\Services\Ai\GeminiChatbotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

trait HandlesAiChatbot
{
    protected function handleAsk(AskAiChatbotRequest $request, GeminiChatbotService $chatbot, string $role): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $schoolId = (int) ($user->getAttribute('jwt_school_id') ?? $user->school_id);
        $message = (string) $request->validated('message');

        try {
            $reply = $chatbot->ask($schoolId, (int) $user->id, $message, $role);
        } catch (AiServiceException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], $e->statusCode);
        }

        return response()->json([
            'reply' => $reply,
        ]);
    }

    protected function handleHistory(Request $request, GeminiChatbotService $chatbot): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $schoolId = (int) ($user->getAttribute('jwt_school_id') ?? $user->school_id);
        $limit = (int) $request->query('limit', '30');

        return response()->json([
            'items' => $chatbot->history($schoolId, (int) $user->id, $limit),
        ]);
    }

    protected function handleClearHistory(Request $request, GeminiChatbotService $chatbot): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $schoolId = (int) ($user->getAttribute('jwt_school_id') ?? $user->school_id);
        $deletedCount = $chatbot->clearHistory($schoolId, (int) $user->id);

        return response()->json([
            'deletedCount' => $deletedCount,
            'message' => 'Đã xóa lịch sử trò chuyện AI.',
        ]);
    }
}
