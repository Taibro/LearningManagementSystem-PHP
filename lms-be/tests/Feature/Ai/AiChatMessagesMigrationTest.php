<?php

use App\Models\AiChatMessage;
use App\Models\School;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

test('ai_chat_messages migration runs up/down cleanly and AiChatMessage model persists messages', function () {
    Config::set('database.default', 'sqlite');
    Config::set('database.connections.sqlite.database', ':memory:');
    DB::purge('sqlite');

    $schema = Schema::connection('sqlite');

    $schema->create('schools', function (Blueprint $table): void {
        $table->increments('id');
        $table->uuid('school_id')->unique();
        $table->string('code')->unique();
        $table->string('name');
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    $schema->create('users', function (Blueprint $table): void {
        $table->increments('id');
        $table->uuid('users_id')->unique();
        $table->unsignedInteger('school_id');
        $table->string('email');
        $table->string('full_name')->default('Sinh viên Test');
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    $migration = require database_path('migrations/2026_12_06_000003_create_ai_chat_messages_table.php');
    $migration->up();

    expect($schema->hasTable('ai_chat_messages'))->toBeTrue()
        ->and($schema->hasColumns('ai_chat_messages', [
            'id',
            'school_id',
            'user_id',
            'role',
            'content',
            'created_at',
        ]))->toBeTrue();

    // Idempotent second run should not throw
    $migration->up();

    $school = School::query()->create([
        'school_id' => (string) Str::uuid(),
        'code' => 'HUIT',
        'name' => 'ĐH Công Thương TP.HCM',
        'is_active' => true,
    ]);

    $user = User::query()->create([
        'users_id' => (string) Str::uuid(),
        'school_id' => $school->id,
        'email' => 'sv01@huit.edu.vn',
        'full_name' => 'Nguyễn Văn A',
        'is_active' => true,
    ]);

    $userMsg = AiChatMessage::query()->create([
        'school_id' => $school->id,
        'user_id' => $user->id,
        'role' => AiChatMessage::ROLE_USER,
        'content' => 'Thứ 4 tuần này tôi học môn gì?',
        'created_at' => now(),
    ]);

    $modelMsg = AiChatMessage::query()->create([
        'school_id' => $school->id,
        'user_id' => $user->id,
        'role' => AiChatMessage::ROLE_MODEL,
        'content' => 'Thứ 4 bạn có môn Lập trình Web tại phòng A204.',
        'created_at' => now(),
    ]);

    $recent = AiChatMessage::query()
        ->where('school_id', $school->id)
        ->where('user_id', $user->id)
        ->orderByDesc('id')
        ->get();

    expect($recent)->toHaveCount(2)
        ->and($recent->first()->id)->toBe($modelMsg->id)
        ->and($userMsg->school->code)->toBe('HUIT')
        ->and($modelMsg->user->email)->toBe('sv01@huit.edu.vn');

    $migration->down();

    expect($schema->hasTable('ai_chat_messages'))->toBeFalse();
});
