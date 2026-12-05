<?php

namespace App\Services\Chat;

use App\Models\Conversation;
use App\Models\CourseClass;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Synchronizes class_group chat conversations and active memberships with class lifecycle and enrollments.
 */
class ClassChatSyncService
{
    public function ensureClassGroupConversation(
        int $schoolId,
        int $classId,
        string $className,
        ?int $teacherUserId = null,
    ): ?Conversation {
        if (! $this->chatTablesExist()) {
            return null;
        }

        $conversation = Conversation::query()
            ->where('school_id', $schoolId)
            ->where('class_id', $classId)
            ->where('type', 'class_group')
            ->first();

        if ($conversation === null) {
            $conversation = Conversation::query()->create([
                'conversations_id' => (string) Str::uuid(),
                'school_id' => $schoolId,
                'class_id' => $classId,
                'type' => 'class_group',
                'name' => $className,
            ]);
        }

        if ($teacherUserId !== null && $teacherUserId > 0) {
            $this->upsertActiveMember($schoolId, $conversation->id, $teacherUserId, 'teacher');
        }

        return $conversation;
    }

    public function addStudentToClassGroup(
        int $schoolId,
        int $classId,
        int $studentUserId,
        ?string $className = null,
    ): void {
        if ($studentUserId <= 0 || ! $this->chatTablesExist()) {
            return;
        }

        $resolvedName = $className;
        if ($resolvedName === null || trim($resolvedName) === '') {
            $courseClass = CourseClass::query()
                ->where('school_id', $schoolId)
                ->where('id', $classId)
                ->first(['name', 'code', 'teacher_id']);

            $resolvedName = $courseClass?->name ?: ($courseClass?->code ?: "Nhóm lớp #{$classId}");
        }

        $conversation = $this->ensureClassGroupConversation($schoolId, $classId, $resolvedName);
        if ($conversation === null) {
            return;
        }

        $this->upsertActiveMember($schoolId, $conversation->id, $studentUserId, 'student');
    }

    public function removeStudentFromClassGroup(int $schoolId, int $classId, int $studentUserId): void
    {
        if ($studentUserId <= 0 || ! $this->chatTablesExist()) {
            return;
        }

        $conversationId = Conversation::query()
            ->where('school_id', $schoolId)
            ->where('class_id', $classId)
            ->where('type', 'class_group')
            ->value('id');

        if ($conversationId === null) {
            return;
        }

        DB::table('conversation_members')
            ->where('school_id', $schoolId)
            ->where('conversation_id', (int) $conversationId)
            ->where('user_id', $studentUserId)
            ->whereNull('left_at')
            ->update(['left_at' => now()]);
    }

    private function upsertActiveMember(int $schoolId, int $conversationId, int $userId, string $role): void
    {
        $now = now();

        DB::statement(<<<'SQL'
            INSERT INTO conversation_members (school_id, conversation_id, user_id, role, is_muted, joined_at, left_at)
            VALUES (?, ?, ?, ?, ?, ?, NULL)
            ON CONFLICT (conversation_id, user_id)
            DO UPDATE SET
                role = EXCLUDED.role,
                left_at = NULL,
                joined_at = CASE WHEN conversation_members.left_at IS NOT NULL THEN EXCLUDED.joined_at ELSE conversation_members.joined_at END
        SQL, [$schoolId, $conversationId, $userId, $role, false, $now]);
    }

    private function chatTablesExist(): bool
    {
        return Schema::hasTable('conversations') && Schema::hasTable('conversation_members');
    }
}
