<?php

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
