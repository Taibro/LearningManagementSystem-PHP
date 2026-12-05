<?php

namespace App\Http\Controllers\Chat;

use App\DTOs\Storage\PresignedDownloadRequestDto;
use App\Http\Controllers\Controller;
use App\Http\Requests\Chat\MarkChatReadRequest;
use App\Http\Requests\Chat\PresignChatAttachmentRequest;
use App\Http\Requests\Chat\SendChatMessageRequest;
use App\Http\Requests\Chat\ToggleChatMuteRequest;
use App\Models\User;
use App\Services\Chat\ClassChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ClassChatController extends Controller
{
    public function __construct(
        private readonly ClassChatService $chatService,
    ) {}

    public function conversations(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $schoolId = (int) ($user->getAttribute('jwt_school_id') ?? $user->school_id);
        $limit = (int) $request->query('limit', '50');

        return response()->json([
            'items' => $this->chatService->listConversations($schoolId, $user->id, $limit),
        ]);
    }

    public function messages(Request $request, string $version, string $conversationId): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $schoolId = (int) ($user->getAttribute('jwt_school_id') ?? $user->school_id);
        $conversation = $this->chatService->resolveConversation($conversationId, $schoolId);

        $beforeId = $request->filled('beforeId') ? (int) $request->query('beforeId') : null;
        $afterId = $request->filled('afterId') ? (int) $request->query('afterId') : null;
        $limit = (int) $request->query('limit', '30');

        return response()->json([
            'conversationId' => $conversation->id,
            'conversationUuid' => $conversation->conversations_id,
            'items' => $this->chatService->getMessages(
                schoolId: $schoolId,
                conversationId: $conversation->id,
                userId: $user->id,
                beforeId: $beforeId,
                afterId: $afterId,
                limit: $limit,
            ),
        ]);
    }

    public function sendMessage(
        SendChatMessageRequest $request,
        string $version,
        string $conversationId,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();
        $schoolId = (int) ($user->getAttribute('jwt_school_id') ?? $user->school_id);
        $conversation = $this->chatService->resolveConversation($conversationId, $schoolId);
        $validated = $request->validated();

        $payload = $this->chatService->sendMessage(
            schoolId: $schoolId,
            conversationId: $conversation->id,
            sender: $user,
            clientMessageId: (string) $validated['clientMessageId'],
            messageType: $validated['messageType'] ?? null,
            content: $validated['content'] ?? null,
            replyToMessageId: isset($validated['replyToMessageId']) ? (int) $validated['replyToMessageId'] : null,
            attachmentUploadIds: $validated['attachmentUploadIds'] ?? [],
        );

        $statusCode = ($payload['deduplicated'] ?? false) === true ? 200 : 201;

        return response()->json($payload, $statusCode);
    }

    public function markAsRead(
        MarkChatReadRequest $request,
        string $version,
        string $conversationId,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();
        $schoolId = (int) ($user->getAttribute('jwt_school_id') ?? $user->school_id);
        $conversation = $this->chatService->resolveConversation($conversationId, $schoolId);
        $validated = $request->validated();

        return response()->json(
            $this->chatService->markAsRead(
                schoolId: $schoolId,
                conversationId: $conversation->id,
                userId: $user->id,
                lastReadMessageId: (int) $validated['lastReadMessageId'],
            )
        );
    }

    public function toggleMute(
        ToggleChatMuteRequest $request,
        string $version,
        string $conversationId,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();
        $schoolId = (int) ($user->getAttribute('jwt_school_id') ?? $user->school_id);
        $conversation = $this->chatService->resolveConversation($conversationId, $schoolId);

        return response()->json(
            $this->chatService->toggleMute(
                schoolId: $schoolId,
                conversationId: $conversation->id,
                userId: $user->id,
                isMuted: (bool) $request->validated('isMuted'),
            )
        );
    }

    public function presignAttachment(
        PresignChatAttachmentRequest $request,
        string $version,
        string $conversationId,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();
        $schoolId = (int) ($user->getAttribute('jwt_school_id') ?? $user->school_id);
        $conversation = $this->chatService->resolveConversation($conversationId, $schoolId);
        $validated = $request->validated();

        return response()->json(
            $this->chatService->presignAttachmentUpload(
                user: $user,
                schoolId: $schoolId,
                conversationId: $conversation->id,
                fileName: (string) $validated['fileName'],
                mimeType: strtolower(trim((string) $validated['mimeType'])),
                fileSize: (int) $validated['fileSize'],
            ),
            201
        );
    }

    public function confirmAttachment(
        Request $request,
        string $version,
        string $conversationId,
        int $uploadId,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();
        $schoolId = (int) ($user->getAttribute('jwt_school_id') ?? $user->school_id);
        $conversation = $this->chatService->resolveConversation($conversationId, $schoolId);

        return response()->json(
            $this->chatService->confirmAttachmentUpload(
                user: $user,
                schoolId: $schoolId,
                conversationId: $conversation->id,
                uploadId: $uploadId,
            )
        );
    }

    public function downloadAttachment(
        Request $request,
        string $version,
        string $conversationId,
        int $uploadId,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();
        $schoolId = (int) ($user->getAttribute('jwt_school_id') ?? $user->school_id);
        $conversation = $this->chatService->resolveConversation($conversationId, $schoolId);

        $dispositionParam = strtolower((string) $request->query('disposition', 'inline'));
        $disposition = $dispositionParam === PresignedDownloadRequestDto::DISPOSITION_ATTACHMENT
            ? PresignedDownloadRequestDto::DISPOSITION_ATTACHMENT
            : PresignedDownloadRequestDto::DISPOSITION_INLINE;

        return response()->json(
            $this->chatService->getAttachmentDownloadUrl(
                user: $user,
                schoolId: $schoolId,
                conversationId: $conversation->id,
                uploadId: $uploadId,
                disposition: $disposition,
            )
        );
    }

    public function deleteMessage(Request $request, string $version, int $messageId): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $schoolId = (int) ($user->getAttribute('jwt_school_id') ?? $user->school_id);

        return response()->json(
            $this->chatService->deleteMessage($schoolId, $messageId, $user->id)
        );
    }
}
