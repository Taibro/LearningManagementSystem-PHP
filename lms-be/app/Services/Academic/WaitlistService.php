<?php

namespace App\Services\Academic;

use App\Jobs\SendNotificationJob;
use App\Models\CourseClass;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\User;
use App\Services\Contracts\ClassSlotStoreInterface;
use Illuminate\Support\Facades\Redis;

/**
 * Class registration waitlist using Redis Sorted Set (waitlist:class:{uuid})
 * with automatic in-memory fallback for non-Redis test runs.
 */
class WaitlistService
{
    /**
     * @var array<string, array<string, float>>
     */
    private static array $memoryQueues = [];

    public function __construct(
        private readonly ClassSlotStoreInterface $slotStore,
    ) {}

    /**
     * @return array{classId: string, position: int, totalWaiting: int}
     */
    public function join(int $schoolId, User $actor, string $classParam): array
    {
        $courseClass = CourseClass::query()
            ->where('school_id', $schoolId)
            ->where(fn ($q) => ctype_digit($classParam) ? $q->where('id', (int) $classParam) : $q->where('classes_id', $classParam))
            ->first();

        abort_if($courseClass === null, 404, 'Không tìm thấy lớp học phần.');

        $student = Student::query()->where('school_id', $schoolId)->where('user_id', $actor->id)->first();
        abort_if($student === null, 404, 'Không tìm thấy hồ sơ sinh viên.');

        $alreadyEnrolled = Enrollment::query()
            ->where('school_id', $schoolId)
            ->where('class_id', $courseClass->id)
            ->where('student_id', $student->id)
            ->where('status', 'ENROLLED')
            ->exists();

        abort_if($alreadyEnrolled, 422, 'Bạn đã đăng ký lớp học phần này rồi.');

        $enrolledCount = Enrollment::query()
            ->where('school_id', $schoolId)
            ->where('class_id', $courseClass->id)
            ->where('status', 'ENROLLED')
            ->count();

        $cached = $this->slotStore->getAvailableSlots($courseClass->classes_id);
        $available = $cached !== null ? $cached : max(0, $courseClass->max_students - $enrolledCount);

        abort_if($available > 0, 422, 'Lớp học phần vẫn còn chỗ trống, bạn có thể đăng ký trực tiếp.');

        $member = "{$student->students_id}:{$actor->id}";
        $key = $this->queueKey($courseClass->classes_id);
        $score = microtime(true);

        if ($this->useRedis()) {
            $conn = Redis::connection('cache');
            if ($conn->zscore($key, $member) === false) {
                $conn->zadd($key, $score, $member);
            }
            $rank = $conn->zrank($key, $member);
            $total = (int) $conn->zcard($key);
            $position = is_numeric($rank) ? ((int) $rank + 1) : $total;
        } else {
            self::$memoryQueues[$key] ??= [];
            if (! isset(self::$memoryQueues[$key][$member])) {
                self::$memoryQueues[$key][$member] = $score;
            }
            asort(self::$memoryQueues[$key]);
            $keys = array_keys(self::$memoryQueues[$key]);
            $idx = array_search($member, $keys, true);
            $position = $idx !== false ? ((int) $idx + 1) : count($keys);
            $total = count($keys);
        }

        return [
            'classId' => $courseClass->classes_id,
            'position' => $position,
            'totalWaiting' => $total,
        ];
    }

    /**
     * @return array{classId: string, removed: bool}
     */
    public function leave(int $schoolId, User $actor, string $classParam): array
    {
        $courseClass = CourseClass::query()
            ->where('school_id', $schoolId)
            ->where(fn ($q) => ctype_digit($classParam) ? $q->where('id', (int) $classParam) : $q->where('classes_id', $classParam))
            ->first();

        abort_if($courseClass === null, 404, 'Không tìm thấy lớp học phần.');

        $student = Student::query()->where('school_id', $schoolId)->where('user_id', $actor->id)->first();
        abort_if($student === null, 404, 'Không tìm thấy hồ sơ sinh viên.');

        $member = "{$student->students_id}:{$actor->id}";
        $key = $this->queueKey($courseClass->classes_id);

        if ($this->useRedis()) {
            $removed = (int) Redis::connection('cache')->zrem($key, $member) > 0;
        } else {
            $removed = isset(self::$memoryQueues[$key][$member]);
            unset(self::$memoryQueues[$key][$member]);
        }

        return [
            'classId' => $courseClass->classes_id,
            'removed' => $removed,
        ];
    }

    public function notifyNextInLine(int $schoolId, string $classUuid, string $classCode, string $className): void
    {
        $key = $this->queueKey($classUuid);
        $member = null;

        if ($this->useRedis()) {
            $popped = Redis::connection('cache')->zpopmin($key, 1);
            if (is_array($popped) && $popped !== []) {
                $firstKey = array_key_first($popped);
                $member = is_string($firstKey) ? $firstKey : null;
            }
        } elseif (! empty(self::$memoryQueues[$key])) {
            asort(self::$memoryQueues[$key]);
            $member = array_key_first(self::$memoryQueues[$key]);
            unset(self::$memoryQueues[$key][$member]);
        }

        if ($member === null || ! str_contains($member, ':')) {
            return;
        }

        [, $userIdStr] = explode(':', $member, 2);
        $userId = (int) $userIdStr;
        if ($userId <= 0) {
            return;
        }

        SendNotificationJob::dispatch(
            schoolId: $schoolId,
            recipientUserIds: [$userId],
            title: "Lớp {$classCode} vừa có chỗ trống",
            message: "Một chỗ trống vừa mở ra tại lớp {$classCode} ({$className}). Hãy đăng ký ngay trước khi hết lượt!",
            type: 'ENROLLMENT',
            referenceType: 'CLASS_WAITLIST',
            referenceId: null,
        );
    }

    private function queueKey(string $classUuid): string
    {
        return 'waitlist:class:'.strtolower(trim($classUuid));
    }

    private function useRedis(): bool
    {
        return config('cache.default') === 'redis' && config('database.default') === 'pgsql';
    }
}
