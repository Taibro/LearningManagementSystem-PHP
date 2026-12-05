<?php

use App\Events\NotificationCreated;
use App\Events\SchoolAnnouncementCreated;
use App\Jobs\SendNotificationJob;
use App\Models\Notification;
use App\Models\User;
use App\Models\UserDevice;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

function setupNotificationSqliteSchema(): void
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

    $schema->create('notifications', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('notifications_id')->unique();
        $table->integer('school_id');
        $table->integer('recipient_user_id');
        $table->string('title');
        $table->text('message');
        $table->string('notification_type', 50);
        $table->string('reference_type', 50)->nullable();
        $table->integer('reference_id')->nullable();
        $table->boolean('is_read')->default(false);
        $table->timestamp('read_at')->nullable();
        $table->integer('created_by')->nullable();
        $table->integer('updated_by')->nullable();
        $table->timestamps();
    });

    $schema->create('user_devices', function (Blueprint $table): void {
        $table->bigIncrements('id');
        $table->string('user_devices_id')->unique();
        $table->integer('school_id');
        $table->integer('user_id');
        $table->string('device_id', 128);
        $table->string('platform', 20);
        $table->string('push_token', 255);
        $table->boolean('is_active')->default(true);
        $table->timestamp('last_active_at')->nullable();
        $table->timestamps();
        $table->unique(['school_id', 'user_id', 'device_id']);
    });

    DB::table('schools')->insert([
        ['id' => 1, 'school_id' => (string) Str::uuid(), 'code' => 'HUIT', 'name' => 'HUIT'],
        ['id' => 2, 'school_id' => (string) Str::uuid(), 'code' => 'OTHER', 'name' => 'Other'],
    ]);

    DB::table('users')->insert([
        ['id' => 10, 'users_id' => (string) Str::uuid(), 'school_id' => 1, 'email' => 'sv1@huit.edu.vn', 'full_name' => 'Nguyen Van A'],
        ['id' => 11, 'users_id' => (string) Str::uuid(), 'school_id' => 1, 'email' => 'sv2@huit.edu.vn', 'full_name' => 'Tran Thi B'],
        ['id' => 20, 'users_id' => (string) Str::uuid(), 'school_id' => 2, 'email' => 'sv3@other.edu.vn', 'full_name' => 'Le Van C'],
    ]);
}

function makeNotificationActor(int $id, int $schoolId, array $roles = ['STUDENT']): User
{
    $user = new User;
    $user->id = $id;
    $user->school_id = $schoolId;
    $user->is_active = true;
    $user->setAttribute('jwt_role', $roles[0] ?? 'STUDENT');
    $user->setAttribute('jwt_roles', $roles);
    $user->setAttribute('jwt_school_id', $schoolId);

    return $user;
}

test('SendNotificationJob inserts notifications, broadcasts per-user events, and deactivates dead Expo push tokens', function (): void {
    setupNotificationSqliteSchema();

    UserDevice::query()->create([
        'school_id' => 1,
        'user_id' => 10,
        'device_id' => 'iphone-10',
        'platform' => 'IOS',
        'push_token' => 'ExponentPushToken[valid-10]',
        'is_active' => true,
        'last_active_at' => now(),
    ]);

    $deadDevice = UserDevice::query()->create([
        'school_id' => 1,
        'user_id' => 11,
        'device_id' => 'android-11',
        'platform' => 'ANDROID',
        'push_token' => 'ExponentPushToken[dead-11]',
        'is_active' => true,
        'last_active_at' => now(),
    ]);

    Event::fake([NotificationCreated::class]);
    Http::fake([
        'https://exp.host/--/api/v2/push/send' => Http::response([
            'data' => [
                ['status' => 'ok', 'id' => 'ticket-1'],
                ['status' => 'error', 'details' => ['error' => 'DeviceNotRegistered']],
            ],
        ], 200),
    ]);

    $job = new SendNotificationJob(
        schoolId: 1,
        recipientUserIds: [10, 11, 10],
        title: 'Thay đổi lịch học',
        message: 'Lớp INT101 dời sang phòng B203.',
        type: 'SCHEDULE_CHANGE',
        referenceType: 'SCHEDULE',
        referenceId: 42,
    );

    $job->handle();

    expect(Notification::query()->count())->toBe(2);

    Event::assertDispatched(NotificationCreated::class, 2);
    Event::assertDispatched(
        NotificationCreated::class,
        fn (NotificationCreated $e): bool => $e->schoolId === 1
            && $e->recipientUserId === 10
            && $e->payload['type'] === 'SCHEDULE_CHANGE'
    );

    Http::assertSentCount(1);
    expect($deadDevice->fresh()->is_active)->toBeFalse();
    expect(UserDevice::query()->where('user_id', 10)->firstOrFail()->is_active)->toBeTrue();
});

test('SendNotificationJob broadcasts once on school announcements channel when enabled', function (): void {
    setupNotificationSqliteSchema();

    Event::fake([SchoolAnnouncementCreated::class, NotificationCreated::class]);

    $job = new SendNotificationJob(
        schoolId: 1,
        recipientUserIds: [10, 11],
        title: 'Thông báo nghỉ lễ',
        message: 'Toàn trường nghỉ lễ theo lịch.',
        type: 'GENERAL',
        sendPush: false,
        broadcastToSchoolChannel: true,
    );

    $job->handle();

    expect(Notification::query()->count())->toBe(2);
    Event::assertDispatched(SchoolAnnouncementCreated::class, 1);
    Event::assertNotDispatched(NotificationCreated::class);
});

test('authenticated user can register, update, and deactivate device push tokens', function (): void {
    setupNotificationSqliteSchema();

    $this->postJson('/api/v1/devices/register', [])->assertStatus(401);

    $student = makeNotificationActor(10, 1, ['STUDENT']);

    $this->actingAs($student, 'api')
        ->postJson('/api/v1/devices/register', [
            'deviceId' => 'pixel-sv10',
            'platform' => 'ANDROID',
            'pushToken' => 'ExponentPushToken[token-1]',
        ])
        ->assertOk()
        ->assertJsonPath('deviceId', 'pixel-sv10')
        ->assertJsonPath('platform', 'ANDROID')
        ->assertJsonPath('isActive', true);

    // Upsert with rotated token
    $this->actingAs($student, 'api')
        ->postJson('/api/v1/devices/register', [
            'deviceId' => 'pixel-sv10',
            'platform' => 'ANDROID',
            'pushToken' => 'ExponentPushToken[token-2]',
        ])
        ->assertOk();

    expect(UserDevice::query()->count())->toBe(1)
        ->and(UserDevice::query()->firstOrFail()->push_token)->toBe('ExponentPushToken[token-2]');

    $this->actingAs($student, 'api')
        ->deleteJson('/api/v1/devices/pixel-sv10')
        ->assertOk()
        ->assertJsonPath('isActive', false);

    expect(UserDevice::query()->firstOrFail()->is_active)->toBeFalse();
});

test('authenticated user can list and mark notifications as read scoped to their account', function (): void {
    setupNotificationSqliteSchema();

    $n1Uuid = (string) Str::uuid();
    $n2Uuid = (string) Str::uuid();
    $otherUserUuid = (string) Str::uuid();

    DB::table('notifications')->insert([
        [
            'notifications_id' => $n1Uuid,
            'school_id' => 1,
            'recipient_user_id' => 10,
            'title' => 'Thông báo 1',
            'message' => 'Nội dung 1',
            'notification_type' => 'GENERAL',
            'is_read' => false,
            'created_at' => now()->subMinute(),
            'updated_at' => now()->subMinute(),
        ],
        [
            'notifications_id' => $n2Uuid,
            'school_id' => 1,
            'recipient_user_id' => 10,
            'title' => 'Thông báo 2',
            'message' => 'Nội dung 2',
            'notification_type' => 'ATTENDANCE',
            'is_read' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'notifications_id' => $otherUserUuid,
            'school_id' => 1,
            'recipient_user_id' => 11,
            'title' => 'Của SV khác',
            'message' => 'Riêng tư',
            'notification_type' => 'GENERAL',
            'is_read' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    $student = makeNotificationActor(10, 1, ['STUDENT']);

    $this->actingAs($student, 'api')
        ->getJson('/api/v1/notifications')
        ->assertOk()
        ->assertJsonPath('unreadCount', 2)
        ->assertJsonCount(2, 'items');

    // Cannot mark another user's notification as read
    $this->actingAs($student, 'api')
        ->patchJson("/api/v1/notifications/{$otherUserUuid}/read")
        ->assertStatus(404);

    // Mark first notification read
    $this->actingAs($student, 'api')
        ->patchJson("/api/v1/notifications/{$n1Uuid}/read")
        ->assertOk()
        ->assertJsonPath('id', $n1Uuid)
        ->assertJsonPath('isRead', true);

    // Filter unreadOnly=true
    $this->actingAs($student, 'api')
        ->getJson('/api/v1/notifications?unreadOnly=true')
        ->assertOk()
        ->assertJsonPath('unreadCount', 1)
        ->assertJsonCount(1, 'items')
        ->assertJsonPath('items.0.id', $n2Uuid);

    // Mark all read
    $this->actingAs($student, 'api')
        ->patchJson('/api/v1/notifications/read-all')
        ->assertOk()
        ->assertJsonPath('updatedCount', 1);

    expect(Notification::query()->where('recipient_user_id', 11)->firstOrFail()->is_read)->toBeFalse();
});

test('broadcasting private channel authorization enforces school and user tenant boundaries', function (): void {
    require base_path('routes/channels.php');

    $channels = Broadcast::getChannels();
    $userChannelCallback = $channels['school.{schoolId}.user.{userId}'];
    $schoolChannelCallback = $channels['school.{schoolId}.announcements'];

    $sv10School1 = makeNotificationActor(10, 1, ['STUDENT']);
    $sv11School1 = makeNotificationActor(11, 1, ['STUDENT']);
    $sv20School2 = makeNotificationActor(20, 2, ['STUDENT']);

    expect($userChannelCallback($sv10School1, 1, 10))->toBeTrue()
        ->and($userChannelCallback($sv11School1, 1, 10))->toBeFalse()
        ->and($userChannelCallback($sv20School2, 1, 20))->toBeFalse()
        ->and($schoolChannelCallback($sv10School1, 1))->toBeTrue()
        ->and($schoolChannelCallback($sv20School2, 1))->toBeFalse();
});
