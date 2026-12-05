<?php

use App\Models\ConversationMember;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
*/

Broadcast::channel('school.{schoolId}.user.{userId}', function (User $user, int $schoolId, int $userId): bool {
    $userSchoolId = (int) ($user->getAttribute('jwt_school_id') ?? $user->school_id);

    return $userSchoolId === $schoolId && (int) $user->id === $userId;
});

Broadcast::channel('school.{schoolId}.announcements', function (User $user, int $schoolId): bool {
    $userSchoolId = (int) ($user->getAttribute('jwt_school_id') ?? $user->school_id);

    return $userSchoolId === $schoolId;
});

Broadcast::channel('school.{schoolId}.conversation.{conversationId}', function (User $user, int $schoolId, int $conversationId): array|false {
    $userSchoolId = (int) ($user->getAttribute('jwt_school_id') ?? $user->school_id);
    if ($userSchoolId !== $schoolId) {
        return false;
    }

    $member = ConversationMember::query()
        ->where('school_id', $schoolId)
        ->where('conversation_id', $conversationId)
        ->where('user_id', (int) $user->id)
        ->whereNull('left_at')
        ->first(['role']);

    if ($member === null) {
        return false;
    }

    return [
        'id' => (int) $user->id,
        'fullName' => $user->full_name,
        'role' => $member->role,
    ];
});
