<?php

namespace App\Services\Chat;

use App\DTOs\Storage\PresignedDownloadRequestDto;
use App\DTOs\Storage\PresignedDownloadResponseDto;
use App\DTOs\Storage\PresignedUploadResponseDto;
use App\DTOs\Storage\UploadFileResponseDto;
use App\Events\ChatMessageDeleted;
use App\Events\ChatMessageSent;
use App\Jobs\SendNotificationJob;
use App\Models\Conversation;
use App\Models\ImageUpload;
use App\Models\User;
use App\Services\Contracts\FileStorageServiceInterface;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Business service for multi-tenant class group chat, cursor pagination, R2 attachments, and notifications.
 */
final class ClassChatService
{
    public function __construct(
        private readonly FileStorageServiceInterface $fileStorage,
    ) {}

    public function resolveConversation(string $conversationParam, int $schoolId): Conversation
    {
        $query = Conversation::query()->where('school_id', $schoolId);
        if (ctype_digit($conversationParam)) {
            $query->where('id', (int) $conversationParam);
        } elseif (Str::isUuid($conversationParam)) {
            $query->where('conversations_id', $conversationParam);
        } else {
            abort(404, 'Không tìm thấy cuộc hội thoại.');
        }

        $conversation = $query->first();
        abort_if($conversation === null, 404, 'Không tìm thấy cuộc hội thoại.');

        return $conversation;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listConversations(int $schoolId, int $userId, int $limit = 50): array
    {
        $rows = DB::table('conversation_members as cm')
            ->join('conversations as c', 'c.id', '=', 'cm.conversation_id')
            ->leftJoin('conversation_read_states as rs', function ($join) use ($schoolId, $userId): void {
                $join->on('rs.conversation_id', '=', 'c.id')
                    ->where('rs.school_id', '=', $schoolId)
                    ->where('rs.user_id', '=', $userId);
            })
            ->where('cm.school_id', $schoolId)
            ->where('cm.user_id', $userId)
            ->whereNull('cm.left_at')
            ->orderByRaw('COALESCE(c.last_message_at, c.created_at) DESC')
            ->limit(max(1, min($limit, 100)))
            ->select([
                'c.id',
                'c.conversations_id',
                'c.class_id',
                'c.type',
                'c.name',
                'c.last_message_id',
                'c.last_message_preview',
                'c.last_message_at',
                'cm.role',
                'cm.is_muted',
                DB::raw('COALESCE(rs.unread_count, 0) as unread_count'),
            ])
            ->get();

        return $rows->map(fn (object $row): array => [
            'id' => (int) $row->id,
            'conversationUuid' => $row->conversations_id,
            'classId' => $row->class_id !== null ? (int) $row->class_id : null,
            'type' => $row->type,
            'name' => $row->name,
            'lastMessageId' => $row->last_message_id !== null ? (int) $row->last_message_id : null,
            'lastMessagePreview' => $row->last_message_preview,
            'lastMessageAt' => $row->last_message_at !== null
                ? Carbon::parse((string) $row->last_message_at)->toIso8601String()
                : null,
            'myRole' => $row->role,
            'isMuted' => (bool) $row->is_muted,
            'unreadCount' => (int) $row->unread_count,
        ])->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getMessages(
        int $schoolId,
        int $conversationId,
        int $userId,
        ?int $beforeId = null,
        ?int $afterId = null,
        int $limit = 30,
    ): array {
        $this->assertActiveMember($schoolId, $conversationId, $userId);

        $query = DB::table('messages as m')
            ->join('users as u', 'u.id', '=', 'm.sender_id')
            ->where('m.school_id', $schoolId)
            ->where('m.conversation_id', $conversationId)
            ->select([
                'm.id',
                'm.conversation_id',
                'm.sender_id',
                'u.full_name as sender_name',
                'm.client_message_id',
                'm.reply_to_message_id',
                'm.message_type',
                'm.content',
                'm.edited_at',
                'm.deleted_at',
                'm.created_at',
            ]);

        if ($beforeId !== null) {
            $query->where('m.id', '<', $beforeId)->orderBy('m.id', 'desc');
        } elseif ($afterId !== null) {
            $query->where('m.id', '>', $afterId)->orderBy('m.id', 'asc');
        } else {
            $query->orderBy('m.id', 'desc');
        }

        $messages = $query->limit(max(1, min($limit, 100)))->get();
        if ($messages->isEmpty()) {
            return [];
        }

        $nonDeletedIds = $messages
            ->filter(fn (object $m): bool => $m->deleted_at === null)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();

        $attachmentsByMsg = $this->loadAttachmentsGroupedByMessage($schoolId, $nonDeletedIds);

        return $messages->map(function (object $msg) use ($attachmentsByMsg): array {
            $isDeleted = $msg->deleted_at !== null;
            $msgId = (int) $msg->id;

            return [
                'id' => $msgId,
                'conversationId' => (int) $msg->conversation_id,
                'senderId' => (int) $msg->sender_id,
                'senderName' => $msg->sender_name,
                'clientMessageId' => $msg->client_message_id,
                'replyToMessageId' => $msg->reply_to_message_id !== null ? (int) $msg->reply_to_message_id : null,
                'messageType' => $msg->message_type,
                'content' => $isDeleted ? null : $msg->content,
                'attachments' => $isDeleted ? [] : ($attachmentsByMsg[$msgId] ?? []),
                'editedAt' => $msg->edited_at !== null ? Carbon::parse((string) $msg->edited_at)->toIso8601String() : null,
                'deletedAt' => $msg->deleted_at !== null ? Carbon::parse((string) $msg->deleted_at)->toIso8601String() : null,
                'createdAt' => Carbon::parse((string) $msg->created_at)->toIso8601String(),
            ];
        })->all();
    }

    public function presignAttachmentUpload(
        User $user,
        int $schoolId,
        int $conversationId,
        string $fileName,
        string $mimeType,
        int $fileSize,
    ): PresignedUploadResponseDto {
        $this->assertActiveMember($schoolId, $conversationId, (int) $user->id);

        return $this->fileStorage->createPresignedUploadForResource(
            schoolId: $schoolId,
            userId: (int) $user->id,
            category: ImageUpload::CATEGORY_CLASS_MATERIAL,
            keyPrefix: "schools/{$schoolId}/chat/{$conversationId}",
            originalName: $fileName,
            mimeType: $mimeType,
            fileSize: $fileSize,
            visibility: ImageUpload::VISIBILITY_PRIVATE,
        );
    }

    public function confirmAttachmentUpload(
        User $user,
        int $schoolId,
        int $conversationId,
        int $uploadId,
    ): UploadFileResponseDto {
        $this->assertActiveMember($schoolId, $conversationId, (int) $user->id);

        return $this->fileStorage->confirmUpload($user, $uploadId);
    }

    public function getAttachmentDownloadUrl(
        User $user,
        int $schoolId,
        int $conversationId,
        int $uploadId,
        string $disposition = PresignedDownloadRequestDto::DISPOSITION_INLINE,
    ): PresignedDownloadResponseDto {
        $this->assertActiveMember($schoolId, $conversationId, (int) $user->id);

        $isAttachedInConversation = DB::table('message_attachments as ma')
            ->join('messages as m', 'm.id', '=', 'ma.message_id')
            ->where('ma.school_id', $schoolId)
            ->where('m.conversation_id', $conversationId)
            ->where('ma.file_upload_id', $uploadId)
            ->whereNull('m.deleted_at')
            ->exists();

        /** @var ImageUpload|null $upload */
        $upload = ImageUpload::query()
            ->where('school_id', $schoolId)
            ->where('id', $uploadId)
            ->first();

        abort_if($upload === null, 404, 'Không tìm thấy tệp đính kèm.');

        $isOwnUploadedInChat = (int) $upload->uploaded_by === (int) $user->id
            && str_starts_with($upload->object_key, "schools/{$schoolId}/chat/{$conversationId}/");

        abort_if(
            ! $isAttachedInConversation && ! $isOwnUploadedInChat,
            404,
            'Tệp đính kèm không thuộc cuộc hội thoại này hoặc tin nhắn đã bị thu hồi.'
        );

        return $this->fileStorage->generateDownloadUrlForRecord($upload, (int) $user->id, $disposition);
    }

    /**
     * @param  array<int, int>  $attachmentUploadIds
     * @return array<string, mixed>
     */
    public function sendMessage(
        int $schoolId,
        int $conversationId,
        User $sender,
        string $clientMessageId,
        ?string $messageType,
        ?string $content,
        ?int $replyToMessageId = null,
        array $attachmentUploadIds = [],
    ): array {
        $this->assertActiveMember($schoolId, $conversationId, (int) $sender->id);

        $existing = DB::table('messages')
            ->where('school_id', $schoolId)
            ->where('conversation_id', $conversationId)
            ->where('sender_id', (int) $sender->id)
            ->where('client_message_id', $clientMessageId)
            ->first();

        if ($existing !== null) {
            $attachmentsByMsg = $this->loadAttachmentsGroupedByMessage($schoolId, [(int) $existing->id]);

            return [
                'id' => (int) $existing->id,
                'conversationId' => (int) $existing->conversation_id,
                'senderId' => (int) $existing->sender_id,
                'senderName' => $sender->full_name,
                'clientMessageId' => $existing->client_message_id,
                'replyToMessageId' => $existing->reply_to_message_id !== null ? (int) $existing->reply_to_message_id : null,
                'messageType' => $existing->message_type,
                'content' => $existing->deleted_at !== null ? null : $existing->content,
                'attachments' => $existing->deleted_at !== null ? [] : ($attachmentsByMsg[(int) $existing->id] ?? []),
                'createdAt' => Carbon::parse((string) $existing->created_at)->toIso8601String(),
                'deduplicated' => true,
            ];
        }

        $trimmedContent = $content !== null ? trim($content) : null;
        if ($trimmedContent === '') {
            $trimmedContent = null;
        }

        $normalizedUploadIds = array_values(array_unique(array_map('intval', $attachmentUploadIds)));

        abort_if(
            $trimmedContent === null && $normalizedUploadIds === [],
            422,
            'Tin nhắn phải có nội dung hoặc ít nhất một tệp đính kèm.'
        );

        if ($replyToMessageId !== null) {
            $replyExists = DB::table('messages')
                ->where('school_id', $schoolId)
                ->where('conversation_id', $conversationId)
                ->where('id', $replyToMessageId)
                ->exists();
            abort_if(! $replyExists, 422, 'Tin nhắn được trả lời không tồn tại trong cuộc hội thoại này.');
        }

        $confirmedUploads = [];
        if ($normalizedUploadIds !== []) {
            $uploads = ImageUpload::query()
                ->where('school_id', $schoolId)
                ->where('uploaded_by', (int) $sender->id)
                ->where('status', ImageUpload::STATUS_UPLOADED)
                ->whereIn('id', $normalizedUploadIds)
                ->get()
                ->keyBy('id');

            abort_if(
                $uploads->count() !== count($normalizedUploadIds),
                422,
                'Một hoặc nhiều tệp đính kèm chưa được xác nhận upload hoặc không thuộc quyền sở hữu của bạn.'
            );

            foreach ($normalizedUploadIds as $uid) {
                $confirmedUploads[] = $uploads->get($uid);
            }
        }

        $resolvedType = $messageType ?? ($normalizedUploadIds !== [] ? 'file' : 'text');
        $now = Carbon::now();
        $preview = $trimmedContent !== null
            ? Str::limit($trimmedContent, 120)
            : ($resolvedType === 'image' ? '[Đã gửi hình ảnh]' : '[Đã gửi tệp đính kèm]');

        $messageId = (int) DB::transaction(function () use (
            $schoolId,
            $conversationId,
            $sender,
            $clientMessageId,
            $replyToMessageId,
            $resolvedType,
            $trimmedContent,
            $normalizedUploadIds,
            $now,
            $preview
        ): int {
            $msgId = DB::table('messages')->insertGetId([
                'school_id' => $schoolId,
                'conversation_id' => $conversationId,
                'sender_id' => (int) $sender->id,
                'client_message_id' => $clientMessageId,
                'reply_to_message_id' => $replyToMessageId,
                'message_type' => $resolvedType,
                'content' => $trimmedContent,
                'created_at' => $now,
            ]);

            if ($normalizedUploadIds !== []) {
                $rows = array_map(fn (int $uploadId): array => [
                    'school_id' => $schoolId,
                    'message_id' => $msgId,
                    'file_upload_id' => $uploadId,
                    'created_at' => $now,
                ], $normalizedUploadIds);

                DB::table('message_attachments')->insert($rows);
            }

            DB::table('conversations')
                ->where('school_id', $schoolId)
                ->where('id', $conversationId)
                ->update([
                    'last_message_id' => $msgId,
                    'last_message_preview' => $preview,
                    'last_message_at' => $now,
                    'updated_at' => $now,
                ]);

            DB::statement(<<<'SQL'
                INSERT INTO conversation_read_states (school_id, conversation_id, user_id, last_read_message_id, unread_count)
                SELECT cm.school_id, cm.conversation_id, cm.user_id, 0, 1
                FROM conversation_members cm
                WHERE cm.school_id = ? AND cm.conversation_id = ? AND cm.user_id != ? AND cm.left_at IS NULL
                ON CONFLICT (conversation_id, user_id)
                DO UPDATE SET unread_count = conversation_read_states.unread_count + 1
            SQL, [$schoolId, $conversationId, (int) $sender->id]);

            return $msgId;
        });

        $attachments = array_map(fn (?ImageUpload $upload): array => $this->formatAttachment($upload), array_filter($confirmedUploads));

        $payload = [
            'id' => $messageId,
            'conversationId' => $conversationId,
            'senderId' => (int) $sender->id,
            'senderName' => $sender->full_name,
            'clientMessageId' => $clientMessageId,
            'replyToMessageId' => $replyToMessageId,
            'messageType' => $resolvedType,
            'content' => $trimmedContent,
            'attachments' => array_values($attachments),
            'createdAt' => $now->toIso8601String(),
        ];

        broadcast(new ChatMessageSent($schoolId, $conversationId, $payload))->toOthers();

        $recipientIds = DB::table('conversation_members')
            ->where('school_id', $schoolId)
            ->where('conversation_id', $conversationId)
            ->where('user_id', '!=', (int) $sender->id)
            ->where('is_muted', false)
            ->whereNull('left_at')
            ->pluck('user_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        if ($recipientIds !== []) {
            SendNotificationJob::dispatch(
                schoolId: $schoolId,
                recipientUserIds: $recipientIds,
                title: $sender->full_name,
                message: $preview,
                type: 'GENERAL',
                referenceType: 'CLASS_CHAT',
                referenceId: $conversationId,
                sendPush: true,
            );
        }

        return $payload;
    }

    /**
     * @return array{conversationId: int, lastReadMessageId: int, unreadCount: int}
     */
    public function markAsRead(int $schoolId, int $conversationId, int $userId, int $lastReadMessageId): array
    {
        $this->assertActiveMember($schoolId, $conversationId, $userId);
        $now = Carbon::now();

        DB::statement(<<<'SQL'
            INSERT INTO conversation_read_states (school_id, conversation_id, user_id, last_read_message_id, unread_count, last_read_at)
            VALUES (?, ?, ?, ?, 0, ?)
            ON CONFLICT (conversation_id, user_id)
            DO UPDATE SET
                last_read_message_id = CASE
                    WHEN conversation_read_states.last_read_message_id > EXCLUDED.last_read_message_id
                    THEN conversation_read_states.last_read_message_id
                    ELSE EXCLUDED.last_read_message_id
                END,
                unread_count = 0,
                last_read_at = EXCLUDED.last_read_at
        SQL, [$schoolId, $conversationId, $userId, $lastReadMessageId, $now]);

        $savedMaxId = (int) DB::table('conversation_read_states')
            ->where('school_id', $schoolId)
            ->where('conversation_id', $conversationId)
            ->where('user_id', $userId)
            ->value('last_read_message_id');

        return [
            'conversationId' => $conversationId,
            'lastReadMessageId' => $savedMaxId,
            'unreadCount' => 0,
        ];
    }

    /**
     * @return array{conversationId: int, isMuted: bool}
     */
    public function toggleMute(int $schoolId, int $conversationId, int $userId, bool $isMuted): array
    {
        $this->assertActiveMember($schoolId, $conversationId, $userId);

        DB::table('conversation_members')
            ->where('school_id', $schoolId)
            ->where('conversation_id', $conversationId)
            ->where('user_id', $userId)
            ->update(['is_muted' => $isMuted]);

        return [
            'conversationId' => $conversationId,
            'isMuted' => $isMuted,
        ];
    }

    /**
     * @return array{id: int, conversationId: int, deletedAt: string}
     */
    public function deleteMessage(int $schoolId, int $messageId, int $actorUserId): array
    {
        $message = DB::table('messages')
            ->where('school_id', $schoolId)
            ->where('id', $messageId)
            ->first();

        abort_if($message === null, 404, 'Không tìm thấy tin nhắn.');

        $conversationId = (int) $message->conversation_id;
        $member = $this->assertActiveMember($schoolId, $conversationId, $actorUserId);

        $isOwner = (int) $message->sender_id === $actorUserId;
        $isModerator = in_array($member->role, ['teacher', 'admin'], true);

        abort_if(! $isOwner && ! $isModerator, 403, 'Bạn không có quyền thu hồi tin nhắn này.');

        if ($message->deleted_at !== null) {
            return [
                'id' => $messageId,
                'conversationId' => $conversationId,
                'deletedAt' => Carbon::parse((string) $message->deleted_at)->toIso8601String(),
            ];
        }

        $now = Carbon::now();

        DB::table('messages')
            ->where('school_id', $schoolId)
            ->where('id', $messageId)
            ->update(['deleted_at' => $now]);

        DB::table('conversations')
            ->where('school_id', $schoolId)
            ->where('id', $conversationId)
            ->where('last_message_id', $messageId)
            ->update([
                'last_message_preview' => 'Tin nhắn đã bị thu hồi',
                'updated_at' => $now,
            ]);

        $deletedAtIso = $now->toIso8601String();
        broadcast(new ChatMessageDeleted($schoolId, $conversationId, $messageId, $deletedAtIso))->toOthers();

        return [
            'id' => $messageId,
            'conversationId' => $conversationId,
            'deletedAt' => $deletedAtIso,
        ];
    }

    private function assertActiveMember(int $schoolId, int $conversationId, int $userId): object
    {
        $member = DB::table('conversation_members')
            ->where('school_id', $schoolId)
            ->where('conversation_id', $conversationId)
            ->where('user_id', $userId)
            ->whereNull('left_at')
            ->first(['role', 'is_muted']);

        abort_if($member === null, 403, 'Bạn không phải thành viên của nhóm lớp học này.');

        return $member;
    }

    /**
     * @param  array<int, int>  $messageIds
     * @return array<int, array<int, array<string, mixed>>>
     */
    private function loadAttachmentsGroupedByMessage(int $schoolId, array $messageIds): array
    {
        if ($messageIds === []) {
            return [];
        }

        $rows = DB::table('message_attachments as ma')
            ->join('image_uploads as iu', 'iu.id', '=', 'ma.file_upload_id')
            ->where('ma.school_id', $schoolId)
            ->whereIn('ma.message_id', $messageIds)
            ->select([
                'ma.message_id',
                'iu.id',
                'iu.image_uploads_id',
                'iu.original_name',
                'iu.mime_type',
                'iu.file_size',
                'iu.visibility',
                'iu.status',
                'iu.disk',
                'iu.object_key',
            ])
            ->get();

        $grouped = [];
        foreach ($rows as $row) {
            $upload = new ImageUpload;
            $upload->id = (int) $row->id;
            $upload->image_uploads_id = (string) $row->image_uploads_id;
            $upload->original_name = (string) $row->original_name;
            $upload->mime_type = (string) $row->mime_type;
            $upload->file_size = (int) $row->file_size;
            $upload->visibility = (string) $row->visibility;
            $upload->status = (string) $row->status;
            $upload->disk = (string) $row->disk;
            $upload->object_key = (string) $row->object_key;

            $grouped[(int) $row->message_id][] = $this->formatAttachment($upload);
        }

        return $grouped;
    }

    /**
     * @return array<string, mixed>
     */
    private function formatAttachment(ImageUpload $upload): array
    {
        return [
            'uploadId' => $upload->id,
            'uploadUuid' => $upload->image_uploads_id,
            'originalName' => $upload->original_name,
            'mimeType' => $upload->mime_type,
            'fileSize' => $upload->file_size,
            'downloadUrl' => $this->fileStorage->tryGenerateSingleDownloadUrl($upload),
        ];
    }
}
