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
use OpenApi\Attributes as OA;

#[OA\Tag(name: 'Class Chat', description: 'API endpoints for class group chat conversations, messages, and R2 attachments')]
final class ClassChatController extends Controller
{
    public function __construct(
        private readonly ClassChatService $chatService,
    ) {}

    #[OA\Get(
        path: self::API_PREFIX . '/chat/conversations',
        operationId: 'listClassChatConversations',
        tags: ['Class Chat'],
        summary: 'List class group chat conversations for the authenticated user',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')),
            new OA\Parameter(name: 'limit', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 50)),
        ],
        responses: [new OA\Response(response: 200, description: 'Conversations retrieved')]
    )]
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

    #[OA\Get(
        path: self::API_PREFIX . '/chat/conversations/{conversationId}/messages',
        operationId: 'listClassChatMessages',
        tags: ['Class Chat'],
        summary: 'Get messages in a class chat conversation',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')),
            new OA\Parameter(name: 'conversationId', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'beforeId', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'afterId', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'limit', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 30)),
        ],
        responses: [new OA\Response(response: 200, description: 'Messages retrieved')]
    )]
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

    #[OA\Post(
        path: self::API_PREFIX . '/chat/conversations/{conversationId}/messages',
        operationId: 'sendClassChatMessage',
        tags: ['Class Chat'],
        summary: 'Send a message to a class chat conversation',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')),
            new OA\Parameter(name: 'conversationId', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'content', type: 'string', nullable: true),
                    new OA\Property(property: 'messageType', type: 'string', default: 'TEXT'),
                    new OA\Property(property: 'attachmentIds', type: 'array', items: new OA\Items(type: 'string')),
                ]
            )
        ),
        responses: [new OA\Response(response: 201, description: 'Message sent')]
    )]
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

    #[OA\Post(
        path: self::API_PREFIX . '/chat/conversations/{conversationId}/read',
        operationId: 'markClassChatRead',
        tags: ['Class Chat'],
        summary: 'Mark messages in a class chat conversation as read',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')),
            new OA\Parameter(name: 'conversationId', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ],
        responses: [new OA\Response(response: 200, description: 'Marked as read')]
    )]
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

    #[OA\Patch(
        path: self::API_PREFIX . '/chat/conversations/{conversationId}/mute',
        operationId: 'toggleClassChatMute',
        tags: ['Class Chat'],
        summary: 'Mute or unmute a class chat conversation',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')),
            new OA\Parameter(name: 'conversationId', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ],
        responses: [new OA\Response(response: 200, description: 'Mute status updated')]
    )]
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

    #[OA\Post(
        path: self::API_PREFIX . '/chat/conversations/{conversationId}/attachments/presign',
        operationId: 'presignClassChatAttachment',
        tags: ['Class Chat'],
        summary: 'Generate a presigned R2 upload URL for a chat attachment',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')),
            new OA\Parameter(name: 'conversationId', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ],
        responses: [new OA\Response(response: 200, description: 'Presigned upload URL generated')]
    )]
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

    #[OA\Post(
        path: self::API_PREFIX . '/chat/conversations/{conversationId}/attachments/{fileId}/confirm',
        operationId: 'confirmClassChatAttachment',
        tags: ['Class Chat'],
        summary: 'Confirm an uploaded R2 chat attachment',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')),
            new OA\Parameter(name: 'conversationId', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'fileId', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ],
        responses: [new OA\Response(response: 200, description: 'Attachment confirmed')]
    )]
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

    #[OA\Get(
        path: self::API_PREFIX . '/chat/attachments/{fileId}/download',
        operationId: 'downloadClassChatAttachment',
        tags: ['Class Chat'],
        summary: 'Get a presigned R2 download URL for a chat attachment',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')),
            new OA\Parameter(name: 'fileId', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ],
        responses: [new OA\Response(response: 200, description: 'Download URL generated')]
    )]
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

    #[OA\Delete(
        path: self::API_PREFIX . '/chat/messages/{messageId}',
        operationId: 'deleteClassChatMessage',
        tags: ['Class Chat'],
        summary: 'Delete a chat message',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')),
            new OA\Parameter(name: 'messageId', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [new OA\Response(response: 200, description: 'Message deleted')]
    )]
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
