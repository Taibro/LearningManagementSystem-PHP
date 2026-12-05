<?php

namespace App\Services\Ai;

use App\Exceptions\AiServiceException;
use App\Models\AiChatMessage;
use App\Services\Ai\Contracts\RoleAiToolsInterface;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

final class GeminiChatbotService
{
    public function __construct(
        private readonly StudentAiToolsService $studentTools,
        private readonly LecturerAiToolsService $lecturerTools,
        private readonly SchoolAdminAiToolsService $schoolAdminTools,
    ) {}

    public function ask(int $schoolId, int $userId, string $question, string $role = 'STUDENT'): string
    {
        $tools = $this->resolveToolsForRole($role);

        $apiKey = trim((string) config('services.gemini.api_key', ''));
        if ($apiKey === '') {
            throw new AiServiceException('Trợ lý AI chưa được cấu hình (thiếu GEMINI_API_KEY).', 503);
        }

        $history = AiChatMessage::query()
            ->where('school_id', $schoolId)
            ->where('user_id', $userId)
            ->orderByDesc('id')
            ->limit(6)
            ->get(['role', 'content'])
            ->reverse()
            ->values();

        /** @var list<array<string, mixed>> $contents */
        $contents = [];
        foreach ($history as $msg) {
            $contents[] = [
                'role' => $msg->role,
                'parts' => [['text' => $msg->content]],
            ];
        }
        $contents[] = [
            'role' => AiChatMessage::ROLE_USER,
            'parts' => [['text' => $question]],
        ];

        $replyText = 'Xin lỗi, mình chưa thể tổng hợp được câu trả lời phù hợp lúc này.';

        for ($step = 0; $step < 3; $step++) {
            $response = $this->callGemini($apiKey, $contents, $tools);
            $parts = $response['candidates'][0]['content']['parts'] ?? [];
            if (! is_array($parts)) {
                break;
            }

            /** @var list<array<string, mixed>> $functionCallParts */
            $functionCallParts = [];
            /** @var list<string> $textChunks */
            $textChunks = [];

            foreach ($parts as $part) {
                if (! is_array($part)) {
                    continue;
                }
                if (isset($part['functionCall']) && is_array($part['functionCall'])) {
                    $normalizedCall = $part['functionCall'];
                    $rawArgs = $normalizedCall['args'] ?? [];
                    $normalizedCall['args'] = (object) (is_array($rawArgs) ? $rawArgs : []);
                    $part['functionCall'] = $normalizedCall;
                    $functionCallParts[] = $part;
                } elseif (isset($part['text']) && is_string($part['text']) && trim($part['text']) !== '') {
                    $textChunks[] = trim($part['text']);
                }
            }

            if ($functionCallParts === []) {
                if ($textChunks !== []) {
                    $replyText = implode("\n", $textChunks);
                }
                break;
            }

            $contents[] = [
                'role' => AiChatMessage::ROLE_MODEL,
                'parts' => $functionCallParts,
            ];

            /** @var list<array<string, mixed>> $functionResponseParts */
            $functionResponseParts = [];
            foreach ($functionCallParts as $callPart) {
                $fnCall = is_array($callPart['functionCall'] ?? null) ? $callPart['functionCall'] : [];
                $fnName = (string) ($fnCall['name'] ?? '');
                $rawFnArgs = $fnCall['args'] ?? [];
                $fnArgs = is_object($rawFnArgs) ? (array) $rawFnArgs : (is_array($rawFnArgs) ? $rawFnArgs : []);

                $toolResult = $tools->execute($fnName, $fnArgs, $schoolId, $userId);
                $responsePayload = [
                    'name' => $fnName,
                    'response' => (object) $toolResult,
                ];
                if (isset($fnCall['id']) && is_string($fnCall['id']) && $fnCall['id'] !== '') {
                    $responsePayload['id'] = $fnCall['id'];
                }

                $functionResponseParts[] = [
                    'functionResponse' => $responsePayload,
                ];
            }

            $contents[] = [
                'role' => AiChatMessage::ROLE_USER,
                'parts' => $functionResponseParts,
            ];
        }

        $now = now();
        AiChatMessage::query()->insert([
            [
                'school_id' => $schoolId,
                'user_id' => $userId,
                'role' => AiChatMessage::ROLE_USER,
                'content' => $question,
                'created_at' => $now,
            ],
            [
                'school_id' => $schoolId,
                'user_id' => $userId,
                'role' => AiChatMessage::ROLE_MODEL,
                'content' => $replyText,
                'created_at' => $now,
            ],
        ]);

        return $replyText;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function history(int $schoolId, int $userId, int $limit = 30): array
    {
        $rows = AiChatMessage::query()
            ->where('school_id', $schoolId)
            ->where('user_id', $userId)
            ->orderByDesc('id')
            ->limit(min(max($limit, 1), 100))
            ->get(['id', 'role', 'content', 'created_at'])
            ->reverse()
            ->map(static fn (AiChatMessage $m): array => [
                'id' => $m->id,
                'role' => $m->role,
                'content' => $m->content,
                'createdAt' => $m->created_at->toIso8601String(),
            ])
            ->all();

        return array_values($rows);
    }

    public function clearHistory(int $schoolId, int $userId): int
    {
        return (int) AiChatMessage::query()
            ->where('school_id', $schoolId)
            ->where('user_id', $userId)
            ->delete();
    }

    private function resolveToolsForRole(string $role): RoleAiToolsInterface
    {
        return match (strtoupper(trim($role))) {
            'STUDENT' => $this->studentTools,
            'LECTURER' => $this->lecturerTools,
            'SCHOOL_ADMIN' => $this->schoolAdminTools,
            default => throw new AiServiceException('Vai trò hiện tại chưa được hỗ trợ trợ lý AI.', 403),
        };
    }

    /**
     * @param  list<array<string, mixed>>  $contents
     * @return array<string, mixed>
     */
    private function callGemini(string $apiKey, array $contents, RoleAiToolsInterface $tools): array
    {
        $model = (string) config('services.gemini.model', 'gemini-3.5-flash-lite');
        $baseUrl = rtrim((string) config('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $timeout = (int) config('services.gemini.timeout', 25);
        $url = "{$baseUrl}/models/{$model}:generateContent";

        $timezone = (string) config('academic.timezone', 'Asia/Ho_Chi_Minh');
        $today = CarbonImmutable::now($timezone);
        $systemDayOfWeek = $today->dayOfWeekIso + 1;

        try {
            $res = Http::timeout($timeout)
                ->withHeaders([
                    'x-goog-api-key' => $apiKey,
                ])
                ->post($url, [
                    'systemInstruction' => [
                        'parts' => [[
                            'text' => $tools->systemPrompt($today->format('Y-m-d'), $systemDayOfWeek),
                        ]],
                    ],
                    'contents' => $contents,
                    'tools' => [[
                        'functionDeclarations' => $tools->toolDeclarations(),
                    ]],
                    'safetySettings' => [
                        ['category' => 'HARM_CATEGORY_HARASSMENT', 'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'],
                        ['category' => 'HARM_CATEGORY_HATE_SPEECH', 'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'],
                        ['category' => 'HARM_CATEGORY_SEXUALLY_EXPLICIT', 'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'],
                        ['category' => 'HARM_CATEGORY_DANGEROUS_CONTENT', 'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'],
                    ],
                    'generationConfig' => [
                        'temperature' => 0.2,
                        'maxOutputTokens' => 800,
                    ],
                ]);
        } catch (ConnectionException $e) {
            Log::warning('Gemini API connection error', ['error' => $e->getMessage(), 'role' => $tools->role()]);
            throw new AiServiceException('Không thể kết nối máy chủ AI lúc này, vui lòng thử lại sau.', 503);
        }

        if ($res->status() === 429) {
            throw new AiServiceException('Trợ lý AI đang quá tải, vui lòng thử lại sau 1 phút.', 429);
        }

        if (! $res->successful()) {
            $upstreamMsg = data_get($res->json(), 'error.message');
            Log::warning('Gemini API returned non-2xx status', [
                'status' => $res->status(),
                'model' => $model,
                'role' => $tools->role(),
                'error' => is_string($upstreamMsg) ? $upstreamMsg : null,
            ]);
            throw new AiServiceException('Trợ lý AI tạm thời không phản hồi được, vui lòng thử lại sau.', 503);
        }

        $json = $res->json();

        return is_array($json) ? $json : [];
    }
}
