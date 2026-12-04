<?php

namespace App\Services\Contracts;

interface ClassSlotStoreInterface
{
    public const RESULT_NOT_INITIALIZED = -3;

    public const RESULT_ALREADY_ENROLLED = -2;

    public const RESULT_SOLD_OUT = -1;

    /**
     * Initialize or synchronize remaining slots and enrolled student set for a class.
     *
     * @param  list<string>  $enrolledStudentUuids
     */
    public function initializeClass(string $classUuid, int $availableSlots, array $enrolledStudentUuids = []): void;

    /**
     * Get currently cached remaining slots for a class, or null if not initialized.
     */
    public function getAvailableSlots(string $classUuid): ?int;

    /**
     * Atomically reserve 1 slot for a student.
     * Returns remaining slots (>= 0), or RESULT_SOLD_OUT (-1), RESULT_ALREADY_ENROLLED (-2), or RESULT_NOT_INITIALIZED (-3).
     */
    public function reserveSlot(string $classUuid, string $studentUuid): int;

    /**
     * Atomically release 1 slot for a student (compensation or cancellation).
     * Returns updated slots (>= 0) or RESULT_NOT_INITIALIZED (-3).
     */
    public function releaseSlot(string $classUuid, string $studentUuid): int;

    /**
     * Acquire a per-student distributed lock token (returns token string or null if already locked).
     */
    public function acquireStudentLock(string $studentUuid, int $ttlSeconds = 10): ?string;

    /**
     * Release the per-student distributed lock if owned by the given token.
     */
    public function releaseStudentLock(string $studentUuid, string $token): void;

    /**
     * Invalidate cached weekly schedule entries for a student.
     */
    public function invalidateStudentScheduleCache(string $studentUuid): void;
}
