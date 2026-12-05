<?php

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
use App\Services\Chat\ClassChatSyncService;
use App\Services\Contracts\FileStorageServiceInterface;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

function setupChatSqliteSchema(): array
{
    Config::set('database.default', 'sqlite');
    Config::set('database.connections.sqlite.database', ':memory:');
    DB::purge('sqlite');

    $schema = Schema::connection('sqlite');

    $schema->create('schools', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('school_id')->unique();
        $table->string('code')->unique();
        $table->string('name');
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    $schema->create('users', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('users_id')->unique();
        $table->integer('school_id');
        $table->string('email');
        $table->string('full_name');
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    $schema->create('classes', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('classes_id')->unique();
        $table->integer('school_id');
        $table->integer('semester_id')->default(1);
        $table->integer('course_id')->default(1);
        $table->integer('teacher_id')->default(1);
        $table->string('code');
        $table->string('name');
        $table->integer('max_students')->default(40);
        $table->string('status')->default('UPCOMING');
        $table->timestamps();
    });

    $schema->create('image_uploads', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('image_uploads_id')->unique();
        $table->integer('school_id');
        $table->integer('uploaded_by')->nullable();
        $table->string('disk')->default('r2');
        $table->string('bucket')->default('lms-bucket');
        $table->string('object_key')->unique();
        $table->string('original_name');
        $table->string('mime_type');
        $table->integer('file_size');
        $table->string('category')->default('CLASS_MATERIAL');
        $table->string('visibility')->default('PRIVATE');
        $table->string('status')->default('PENDING');
        $table->timestamp('expires_at')->nullable();
        $table->timestamp('uploaded_at')->nullable();
        $table->timestamps();
    });

    $schema->create('conversations', function (Blueprint $table): void {
        $table->bigIncrements('id');
        $table->string('conversations_id')->unique();
        $table->integer('school_id');
        $table->integer('class_id')->nullable();
        $table->string('type', 20);
        $table->string('name')->nullable();
        $table->integer('last_message_id')->nullable();
        $table->string('last_message_preview')->nullable();
        $table->timestamp('last_message_at')->nullable();
        $table->timestamps();
    });

    $schema->create('conversation_members', function (Blueprint $table): void {
        $table->integer('school_id');
        $table->integer('conversation_id');
        $table->integer('user_id');
        $table->string('role', 20)->default('student');
        $table->boolean('is_muted')->default(false);
        $table->timestamp('joined_at')->nullable();
        $table->timestamp('left_at')->nullable();
        $table->primary(['conversation_id', 'user_id']);
    });

    $schema->create('messages', function (Blueprint $table): void {
        $table->bigIncrements('id');
        $table->integer('school_id');
        $table->integer('conversation_id');
        $table->integer('sender_id');
        $table->string('client_message_id');
        $table->integer('reply_to_message_id')->nullable();
        $table->string('message_type', 20)->default('text');
        $table->text('content')->nullable();
        $table->timestamp('edited_at')->nullable();
        $table->timestamp('deleted_at')->nullable();
        $table->timestamp('created_at')->nullable();
        $table->unique(['conversation_id', 'sender_id', 'client_message_id']);
    });

    $schema->create('message_attachments', function (Blueprint $table): void {
        $table->bigIncrements('id');
        $table->integer('school_id');
        $table->integer('message_id');
        $table->integer('file_upload_id');
        $table->timestamp('created_at')->nullable();
    });

    $schema->create('conversation_read_states', function (Blueprint $table): void {
        $table->integer('school_id');
        $table->integer('conversation_id');
        $table->integer('user_id');
        $table->integer('last_read_message_id')->default(0);
        $table->integer('unread_count')->default(0);
        $table->timestamp('last_read_at')->nullable();
        $table->primary(['conversation_id', 'user_id']);
    });

    DB::table('schools')->insert([
        ['id' => 1, 'school_id' => (string) Str::uuid(), 'code' => 'HUIT', 'name' => 'HUIT'],
        ['id' => 2, 'school_id' => (string) Str::uuid(), 'code' => 'OTHER', 'name' => 'Other'],
    ]);

    DB::table('users')->insert([
        ['id' => 2, 'users_id' => (string) Str::uuid(), 'school_id' => 1, 'email' => 'gv1@huit.edu.vn', 'full_name' => 'Giang Vien A'],
        ['id' => 10, 'users_id' => (string) Str::uuid(), 'school_id' => 1, 'email' => 'sv1@huit.edu.vn', 'full_name' => 'Sinh Vien 1'],
        ['id' => 11, 'users_id' => (string) Str::uuid(), 'school_id' => 1, 'email' => 'sv2@huit.edu.vn', 'full_name' => 'Sinh Vien 2'],
        ['id' => 12, 'users_id' => (string) Str::uuid(), 'school_id' => 1, 'email' => 'outsider@huit.edu.vn', 'full_name' => 'Sinh Vien Ngoai'],
        ['id' => 20, 'users_id' => (string) Str::uuid(), 'school_id' => 2, 'email' => 'sv@other.edu.vn', 'full_name' => 'Other School'],
    ]);

    DB::table('classes')->insert([
        ['id' => 50, 'classes_id' => (string) Str::uuid(), 'school_id' => 1, 'code' => 'INT101_N01', 'name' => 'Lap trinh Web - N01'],
    ]);

    return ['classId' => 50];
}

function makeChatActor(int $id, int $schoolId, string $fullName, string $role = 'STUDENT'): User
{
    $user = new User;
    $user->id = $id;
    $user->school_id = $schoolId;
    $user->full_name = $fullName;
    $user->is_active = true;
    $user->setAttribute('jwt_role', $role);
    $user->setAttribute('jwt_roles', [$role]);
    $user->setAttribute('jwt_school_id', $schoolId);

    return $user;
}

test('ClassChatSyncService automates class group creation, student join on enroll, and soft-leave on drop', function (): void {
    setupChatSqliteSchema();

    $sync = app(ClassChatSyncService::class);
    $conv = $sync->ensureClassGroupConversation(1, 50, 'Lap trinh Web - N01', 2);

    expect($conv)->not->toBeNull();

    $sync->addStudentToClassGroup(1, 50, 10, 'Lap trinh Web - N01');
    $sync->addStudentToClassGroup(1, 50, 11, 'Lap trinh Web - N01');

    expect(DB::table('conversation_members')->where('conversation_id', $conv->id)->whereNull('left_at')->count())->toBe(3);

    $sync->removeStudentFromClassGroup(1, 50, 11);

    expect(DB::table('conversation_members')->where('conversation_id', $conv->id)->where('user_id', 11)->value('left_at'))->not->toBeNull();

    // Re-enrolling restores left_at = null
    $sync->addStudentToClassGroup(1, 50, 11, 'Lap trinh Web - N01');
    expect(DB::table('conversation_members')->where('conversation_id', $conv->id)->where('user_id', 11)->value('left_at'))->toBeNull();
});

test('chat supports R2 file presign/confirm/attach/download, idempotency, notifications, read states, and soft delete', function (): void {
    setupChatSqliteSchema();
    Event::fake([ChatMessageSent::class, ChatMessageDeleted::class]);
    Bus::fake([SendNotificationJob::class]);

    $sync = app(ClassChatSyncService::class);
    $conv = $sync->ensureClassGroupConversation(1, 50, 'Lap trinh Web - N01', 2);
    $sync->addStudentToClassGroup(1, 50, 10, 'Lap trinh Web - N01');
    $sync->addStudentToClassGroup(1, 50, 11, 'Lap trinh Web - N01');

    $lecturer = makeChatActor(2, 1, 'Giang Vien A', 'LECTURER');
    $sv1 = makeChatActor(10, 1, 'Sinh Vien 1', 'STUDENT');
    $sv2 = makeChatActor(11, 1, 'Sinh Vien 2', 'STUDENT');
    $outsider = makeChatActor(12, 1, 'Sinh Vien Ngoai', 'STUDENT');

    // Mute notifications for SV2
    $this->actingAs($sv2, 'api')
        ->patchJson("/api/v1/chat/conversations/{$conv->id}/mute", ['isMuted' => true])
        ->assertOk()
        ->assertJsonPath('isMuted', true);

    // Prepare mock FileStorageServiceInterface for R2 operations
    $uploadUuid = (string) Str::uuid();
    $uploadRecord = ImageUpload::query()->create([
        'image_uploads_id' => $uploadUuid,
        'school_id' => 1,
        'uploaded_by' => 10,
        'disk' => 'r2',
        'bucket' => 'lms-bucket',
        'object_key' => "schools/1/chat/{$conv->id}/2026/12/06/{$uploadUuid}.pdf",
        'original_name' => 'bai-tap-tuan-1.pdf',
        'mime_type' => 'application/pdf',
        'file_size' => 102400,
        'category' => ImageUpload::CATEGORY_CLASS_MATERIAL,
        'visibility' => ImageUpload::VISIBILITY_PRIVATE,
        'status' => ImageUpload::STATUS_UPLOADED,
    ]);

    $mockStorage = Mockery::mock(FileStorageServiceInterface::class);
    $mockStorage->shouldReceive('createPresignedUploadForResource')
        ->once()
        ->andReturn(new PresignedUploadResponseDto(
            id: $uploadRecord->id,
            uploadId: $uploadUuid,
            category: ImageUpload::CATEGORY_CLASS_MATERIAL,
            objectKey: $uploadRecord->object_key,
            uploadUrl: 'https://r2.example.test/presigned-put',
            method: 'PUT',
            headers: ['Content-Type' => 'application/pdf'],
            expiresAt: now()->addMinutes(10)->toIso8601String(),
            status: ImageUpload::STATUS_PENDING,
        ));
    $mockStorage->shouldReceive('confirmUpload')
        ->once()
        ->andReturn(new UploadFileResponseDto(
            id: $uploadRecord->id,
            uploadId: $uploadUuid,
            category: ImageUpload::CATEGORY_CLASS_MATERIAL,
            visibility: ImageUpload::VISIBILITY_PRIVATE,
            status: ImageUpload::STATUS_UPLOADED,
            objectKey: $uploadRecord->object_key,
            originalName: 'bai-tap-tuan-1.pdf',
            mimeType: 'application/pdf',
            fileSize: 102400,
            publicUrl: null,
            uploadedAt: now()->toIso8601String(),
        ));
    $mockStorage->shouldReceive('tryGenerateSingleDownloadUrl')
        ->andReturn('https://r2.example.test/presigned-get');
    $mockStorage->shouldReceive('generateDownloadUrlForRecord')
        ->once()
        ->withArgs(fn (ImageUpload $r, int $actorId, string $disp): bool => $r->id === $uploadRecord->id && $actorId === 11 && $disp === PresignedDownloadRequestDto::DISPOSITION_ATTACHMENT)
        ->andReturn(new PresignedDownloadResponseDto(
            id: $uploadRecord->id,
            uploadId: $uploadUuid,
            originalName: 'bai-tap-tuan-1.pdf',
            mimeType: 'application/pdf',
            fileSize: 102400,
            downloadUrl: 'https://r2.example.test/download-attachment',
            expiresAt: now()->addMinutes(15)->toIso8601String(),
        ));

    app()->instance(FileStorageServiceInterface::class, $mockStorage);

    // 1. Non-member cannot presign upload or read messages
    $this->actingAs($outsider, 'api')
        ->getJson("/api/v1/chat/conversations/{$conv->id}/messages")
        ->assertStatus(403);

    // 2. SV1 presigns and confirms attachment upload in R2
    $this->actingAs($sv1, 'api')
        ->postJson("/api/v1/chat/conversations/{$conv->conversations_id}/attachments/presign", [
            'fileName' => 'bai-tap-tuan-1.pdf',
            'mimeType' => 'application/pdf',
            'fileSize' => 102400,
        ])
        ->assertStatus(201)
        ->assertJsonPath('uploadUrl', 'https://r2.example.test/presigned-put');

    $this->actingAs($sv1, 'api')
        ->postJson("/api/v1/chat/conversations/{$conv->id}/attachments/{$uploadRecord->id}/confirm")
        ->assertOk()
        ->assertJsonPath('status', 'UPLOADED');

    // 3. SV1 sends message with attachment + clientMessageId (idempotent)
    $clientMsgUuid = (string) Str::uuid();
    $sendRes = $this->actingAs($sv1, 'api')
        ->postJson("/api/v1/chat/conversations/{$conv->id}/messages", [
            'clientMessageId' => $clientMsgUuid,
            'messageType' => 'file',
            'content' => 'Em gui bai tap nhom a',
            'attachmentUploadIds' => [$uploadRecord->id],
        ])
        ->assertStatus(201)
        ->assertJsonPath('attachments.0.uploadId', $uploadRecord->id)
        ->assertJsonPath('attachments.0.downloadUrl', 'https://r2.example.test/presigned-get');

    $msgId = (int) $sendRes->json('id');

    // Retry with same clientMessageId returns 200 and same id without duplicating
    $this->actingAs($sv1, 'api')
        ->postJson("/api/v1/chat/conversations/{$conv->id}/messages", [
            'clientMessageId' => $clientMsgUuid,
            'messageType' => 'file',
            'content' => 'Em gui bai tap nhom a',
            'attachmentUploadIds' => [$uploadRecord->id],
        ])
        ->assertOk()
        ->assertJsonPath('id', $msgId)
        ->assertJsonPath('deduplicated', true);

    expect(DB::table('messages')->count())->toBe(1);

    // Real-time event sent once + SendNotificationJob targets ONLY lecturer (user 2), skipping muted SV2 (user 11)
    Event::assertDispatched(ChatMessageSent::class, 1);
    Bus::assertDispatched(
        SendNotificationJob::class,
        fn (SendNotificationJob $job): bool => $job->schoolId === 1
            && $job->recipientUserIds === [2]
            && $job->referenceType === 'CLASS_CHAT'
    );

    // 4. SV2 checks conversations unreadCount = 1, loads messages with attachments, downloads file, and marks read
    $this->actingAs($sv2, 'api')
        ->getJson('/api/v1/chat/conversations')
        ->assertOk()
        ->assertJsonPath('items.0.unreadCount', 1);

    $this->actingAs($sv2, 'api')
        ->getJson("/api/v1/chat/conversations/{$conv->id}/messages")
        ->assertOk()
        ->assertJsonPath('items.0.attachments.0.originalName', 'bai-tap-tuan-1.pdf');

    $this->actingAs($sv2, 'api')
        ->getJson("/api/v1/chat/conversations/{$conv->id}/attachments/{$uploadRecord->id}/download-url?disposition=attachment")
        ->assertOk()
        ->assertJsonPath('downloadUrl', 'https://r2.example.test/download-attachment');

    $this->actingAs($sv2, 'api')
        ->putJson("/api/v1/chat/conversations/{$conv->id}/read", ['lastReadMessageId' => $msgId])
        ->assertOk()
        ->assertJsonPath('unreadCount', 0);

    // 5. SV2 cannot delete SV1's message (403), but Lecturer can moderate/delete it (200)
    $this->actingAs($sv2, 'api')
        ->deleteJson("/api/v1/chat/messages/{$msgId}")
        ->assertStatus(403);

    $this->actingAs($lecturer, 'api')
        ->deleteJson("/api/v1/chat/messages/{$msgId}")
        ->assertOk();

    Event::assertDispatched(ChatMessageDeleted::class, 1);

    $this->actingAs($sv2, 'api')
        ->getJson("/api/v1/chat/conversations/{$conv->id}/messages")
        ->assertOk()
        ->assertJsonPath('items.0.content', null)
        ->assertJsonPath('items.0.attachments', []);
});

test('Presence channel authorizes active class members only and masks cross-tenant access', function (): void {
    setupChatSqliteSchema();

    $sync = app(ClassChatSyncService::class);
    $conv = $sync->ensureClassGroupConversation(1, 50, 'Lap trinh Web - N01', 2);
    $sync->addStudentToClassGroup(1, 50, 10, 'Lap trinh Web - N01');

    require base_path('routes/channels.php');
    $channels = Broadcast::getChannels();
    $callback = $channels['school.{schoolId}.conversation.{conversationId}'];

    $sv1 = makeChatActor(10, 1, 'Sinh Vien 1', 'STUDENT');
    $outsider = makeChatActor(12, 1, 'Sinh Vien Ngoai', 'STUDENT');
    $crossSchool = makeChatActor(20, 2, 'Other School', 'STUDENT');

    $allowed = $callback($sv1, 1, $conv->id);
    expect($allowed)->toBe([
        'id' => 10,
        'fullName' => 'Sinh Vien 1',
        'role' => 'student',
    ])
        ->and($callback($outsider, 1, $conv->id))->toBeFalse()
        ->and($callback($crossSchool, 1, $conv->id))->toBeFalse();
});
