<?php

namespace App\Services\Academic;

use App\DTOs\Academic\AvailableClassForRegistrationDto;
use App\DTOs\Academic\AvailableCourseRegistrationsResponseDto;
use App\DTOs\Academic\CancelCourseRegistrationResponseDto;
use App\DTOs\Academic\ClassScheduleItemDto;
use App\DTOs\Academic\CourseRegistrationResultDto;
use App\DTOs\Academic\CourseSummaryDto;
use App\DTOs\Academic\ListAvailableClassesRequestDto;
use App\DTOs\Academic\RegisterCourseClassRequestDto;
use App\DTOs\Academic\SemesterSummaryDto;
use App\DTOs\Academic\TeacherBriefDto;
use App\DTOs\Academic\TuitionInvoiceSummaryDto;
use App\Models\CourseClass;
use App\Models\Enrollment;
use App\Models\Schedule;
use App\Models\Semester;
use App\Models\Student;
use App\Models\TuitionInvoice;
use App\Models\User;
use App\Repositories\Contracts\RepositoryWrapperInterface;
use App\Services\Academic\WaitlistService;
use App\Services\Chat\ClassChatSyncService;
use App\Services\Contracts\ClassSlotStoreInterface;
use App\Services\Contracts\CourseRegistrationServiceInterface;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class CourseRegistrationService implements CourseRegistrationServiceInterface
{
    public function __construct(
        private readonly RepositoryWrapperInterface $repositories,
        private readonly ClassSlotStoreInterface $slotStore,
    ) {}

    public function listAvailableClasses(
        User $actor,
        ListAvailableClassesRequestDto $dto,
    ): AvailableCourseRegistrationsResponseDto {
        [$schoolId, $student] = $this->resolveStudentContext($actor);

        $semester = $this->repositories->semesters()->findByUuidInSchool($dto->semesterId, $schoolId);
        if ($semester === null) {
            throw new NotFoundHttpException('Không tìm thấy học kỳ trong trường hiện tại.');
        }

        $openClasses = $this->repositories->courseClasses()->findOpenClassesBySemesterInSchool($schoolId, (int) $semester->id);
        $activeEnrollments = $this->repositories->enrollments()->findActiveByStudentInSemester($schoolId, (int) $student->id, (int) $semester->id);
        $history = $this->repositories->enrollments()->findHistoryByStudent($schoolId, (int) $student->id);

        [$currentCredits, $enrolledClassIds, $enrolledCourseIds, $occupiedSchedules] = $this->buildCurrentSemesterState($activeEnrollments);
        [$passedCourseIds, $failedCourseIds] = $this->summarizeCourseHistory($history);
        $maxCredits = (int) config('academic.max_student_credits_per_semester', 25);

        $items = [];
        foreach ($openClasses as $courseClass) {
            $classId = (int) $courseClass->id;
            $course = $courseClass->course;
            $teacher = $courseClass->teacher;
            $teacherUser = $teacher->user;

            $enrolledCount = (int) ($courseClass->getAttribute('enrolled_count') ?? 0);
            $maxStudents = (int) $courseClass->max_students;
            $dbAvailable = max(0, $maxStudents - $enrolledCount);
            $cachedAvailable = $this->slotStore->getAvailableSlots((string) $courseClass->classes_id);
            $availableSlots = $cachedAvailable !== null ? min($dbAvailable, max(0, $cachedAvailable)) : $dbAvailable;

            $isEnrolled = isset($enrolledClassIds[$classId]);
            $ineligibleReason = $this->determineEligibilityReason(
                courseClass: $courseClass,
                enrollmentType: $dto->type,
                availableSlots: $availableSlots,
                isEnrolled: $isEnrolled,
                enrolledCourseIds: $enrolledCourseIds,
                passedCourseIds: $passedCourseIds,
                failedCourseIds: $failedCourseIds,
                currentCredits: $currentCredits,
                maxCredits: $maxCredits,
                occupiedSchedules: $occupiedSchedules,
            );

            $scheduleDtos = [];
            /** @var Collection<int, Schedule> $schedules */
            $schedules = $courseClass->schedules;
            foreach ($schedules as $schedule) {
                if (! $schedule->is_active) {
                    continue;
                }
                $room = $schedule->room;
                $scheduleDtos[] = new ClassScheduleItemDto(
                    id: (string) $schedule->schedules_id,
                    roomId: (string) $room->rooms_id,
                    roomCode: (string) $room->code,
                    roomName: (string) $room->name,
                    roomType: (string) $room->room_type,
                    branchId: $room->school_branch !== null ? (string) $room->school_branch->school_branches_id : null,
                    dayOfWeek: (int) $schedule->day_of_week,
                    startPeriod: (int) $schedule->start_period,
                    endPeriod: (int) $schedule->end_period,
                    startTime: (string) $schedule->start_time,
                    endTime: (string) $schedule->end_time,
                    effectiveFrom: $schedule->effective_from->format('Y-m-d'),
                    effectiveTo: $schedule->effective_to->format('Y-m-d'),
                    sessionType: (string) $schedule->session_type,
                );
            }

            $items[] = new AvailableClassForRegistrationDto(
                id: (string) $courseClass->classes_id,
                code: (string) $courseClass->code,
                name: $courseClass->name,
                status: (string) $courseClass->status,
                maxStudents: $maxStudents,
                enrolledCount: $enrolledCount,
                availableSlots: $availableSlots,
                isEnrolled: $isEnrolled,
                canEnroll: $ineligibleReason === null,
                ineligibleReason: $ineligibleReason,
                course: $this->mapCourseSummary($course),
                teacher: new TeacherBriefDto(
                    id: (string) $teacher->teachers_id,
                    teacherCode: (string) $teacher->teacher_code,
                    fullName: $teacherUser !== null ? (string) $teacherUser->full_name : (string) $teacher->teacher_code,
                ),
                schedules: $scheduleDtos,
            );
        }

        return new AvailableCourseRegistrationsResponseDto(
            semester: $this->mapSemesterSummary($semester),
            enrollmentType: $dto->type,
            currentCredits: $currentCredits,
            maxCredits: $maxCredits,
            classes: $items,
        );
    }

    public function registerClass(
        User $actor,
        RegisterCourseClassRequestDto $dto,
        ?string $ipAddress = null,
    ): CourseRegistrationResultDto {
        [$schoolId, $student] = $this->resolveStudentContext($actor);

        $targetClass = $this->repositories->courseClasses()->findByUuidInSchool($dto->classId, $schoolId);
        if ($targetClass === null) {
            throw new NotFoundHttpException('Không tìm thấy lớp học phần trong trường hiện tại.');
        }

        $classUuid = (string) $targetClass->classes_id;
        $studentUuid = (string) $student->students_id;
        $lockTtl = (int) config('academic.student_lock_ttl_seconds', 10);

        $lockToken = $this->slotStore->acquireStudentLock($studentUuid, $lockTtl);
        if ($lockToken === null) {
            throw new ConflictHttpException('Hệ thống đang xử lý yêu cầu đăng ký trước đó của bạn, vui lòng thử lại sau giây lát.');
        }

        try {
            $reservedInRedis = false;
            $luaResult = $this->slotStore->reserveSlot($classUuid, $studentUuid);

            if ($luaResult === ClassSlotStoreInterface::RESULT_NOT_INITIALIZED) {
                $enrolledUuids = $this->repositories->enrollments()->getEnrolledStudentUuidsForClass($schoolId, (int) $targetClass->id);
                $initialSlots = max(0, (int) $targetClass->max_students - count($enrolledUuids));
                $this->slotStore->initializeClass($classUuid, $initialSlots, $enrolledUuids);

                $luaResult = $this->slotStore->reserveSlot($classUuid, $studentUuid);
            }

            if ($luaResult === ClassSlotStoreInterface::RESULT_ALREADY_ENROLLED) {
                throw ValidationException::withMessages([
                    'classId' => ['Bạn đã đăng ký lớp học phần này rồi.'],
                ]);
            }

            if ($luaResult === ClassSlotStoreInterface::RESULT_SOLD_OUT) {
                throw ValidationException::withMessages([
                    'classId' => ['Lớp học phần đã đủ sĩ số.'],
                ]);
            }

            if ($luaResult >= 0) {
                $reservedInRedis = true;
            }

            try {
                /** @var array{enrollment: Enrollment, class: CourseClass, invoice: TuitionInvoice, remainingSlots: int} $result */
                $result = $this->repositories->transaction(function () use ($actor, $schoolId, $student, $dto, $classUuid, $ipAddress): array {
                    $lockedClass = $this->repositories->courseClasses()->findByUuidInSchoolForUpdate($classUuid, $schoolId);
                    if ($lockedClass === null) {
                        throw new NotFoundHttpException('Không tìm thấy lớp học phần.');
                    }

                    if (! in_array(strtoupper((string) $lockedClass->status), ['UPCOMING', 'ONGOING'], true)) {
                        throw ValidationException::withMessages([
                            'classId' => ['Lớp học phần hiện không mở đăng ký.'],
                        ]);
                    }

                    $classId = (int) $lockedClass->id;
                    $studentId = (int) $student->id;
                    $semesterId = (int) $lockedClass->semester_id;

                    $existingEnrollment = $this->repositories->enrollments()->findByClassAndStudent($schoolId, $classId, $studentId);
                    if ($existingEnrollment !== null && strtoupper((string) $existingEnrollment->status) === 'ENROLLED') {
                        throw ValidationException::withMessages([
                            'classId' => ['Bạn đã đăng ký lớp học phần này rồi.'],
                        ]);
                    }

                    $currentEnrolledCount = $this->repositories->enrollments()->countEnrolledInClass($schoolId, $classId);
                    if ($currentEnrolledCount >= (int) $lockedClass->max_students) {
                        throw ValidationException::withMessages([
                            'classId' => ['Lớp học phần đã đủ sĩ số.'],
                        ]);
                    }

                    $activeEnrollments = $this->repositories->enrollments()->findActiveByStudentInSemester($schoolId, $studentId, $semesterId);
                    $history = $this->repositories->enrollments()->findHistoryByStudent($schoolId, $studentId);

                    [$currentCredits, , $enrolledCourseIds, $occupiedSchedules] = $this->buildCurrentSemesterState($activeEnrollments);
                    [$passedCourseIds, $failedCourseIds] = $this->summarizeCourseHistory($history);
                    $maxCredits = (int) config('academic.max_student_credits_per_semester', 25);

                    $reason = $this->determineEligibilityReason(
                        courseClass: $lockedClass,
                        enrollmentType: $dto->enrollmentType,
                        availableSlots: max(0, (int) $lockedClass->max_students - $currentEnrolledCount),
                        isEnrolled: false,
                        enrolledCourseIds: $enrolledCourseIds,
                        passedCourseIds: $passedCourseIds,
                        failedCourseIds: $failedCourseIds,
                        currentCredits: $currentCredits,
                        maxCredits: $maxCredits,
                        occupiedSchedules: $occupiedSchedules,
                    );

                    if ($reason !== null) {
                        throw ValidationException::withMessages([
                            'classId' => [$reason],
                        ]);
                    }

                    $actorId = (int) $actor->id;
                    if ($existingEnrollment !== null) {
                        $enrollment = $this->repositories->enrollments()->update($existingEnrollment, [
                            'status' => 'ENROLLED',
                            'enrollment_type' => $dto->enrollmentType,
                            'enrolled_at' => now(),
                            'updated_by' => $actorId,
                        ]);
                    } else {
                        $enrollment = $this->repositories->enrollments()->create([
                            'enrollments_id' => Str::uuid()->toString(),
                            'school_id' => $schoolId,
                            'class_id' => $classId,
                            'student_id' => $studentId,
                            'enrolled_at' => now(),
                            'status' => 'ENROLLED',
                            'enrollment_type' => $dto->enrollmentType,
                            'created_by' => $actorId,
                            'updated_by' => $actorId,
                        ]);
                    }

                    $invoice = $this->syncTuitionInvoice($schoolId, $student, $lockedClass->semester, $actorId);

                    $this->repositories->auditLogs()->create([
                        'audit_logs_id' => Str::uuid()->toString(),
                        'school_id' => $schoolId,
                        'user_id' => $actorId,
                        'action' => 'CLASS_ENROLLED',
                        'entity_name' => 'enrollments',
                        'entity_id' => (int) $enrollment->id,
                        'old_values' => null,
                        'new_values' => [
                            'enrollmentUuid' => (string) $enrollment->enrollments_id,
                            'classUuid' => (string) $lockedClass->classes_id,
                            'studentUuid' => (string) $student->students_id,
                            'enrollmentType' => $dto->enrollmentType,
                        ],
                        'ip_address' => $ipAddress,
                    ]);

                    $remainingSlots = max(0, (int) $lockedClass->max_students - ($currentEnrolledCount + 1));

                    return [
                        'enrollment' => $enrollment,
                        'class' => $lockedClass,
                        'invoice' => $invoice,
                        'remainingSlots' => $remainingSlots,
                    ];
                });
            } catch (Throwable $e) {
                if ($reservedInRedis) {
                    $this->slotStore->releaseSlot($classUuid, $studentUuid);
                }

                throw $e;
            }

            $this->slotStore->invalidateStudentScheduleCache($studentUuid);

            $enrollment = $result['enrollment'];
            $lockedClass = $result['class'];

            app(ClassChatSyncService::class)->addStudentToClassGroup(
                schoolId: $schoolId,
                classId: (int) $lockedClass->id,
                studentUserId: (int) $actor->id,
                className: (string) ($lockedClass->name ?: $lockedClass->code),
            );

            return new CourseRegistrationResultDto(
                enrollmentId: (string) $enrollment->enrollments_id,
                classId: (string) $lockedClass->classes_id,
                classCode: (string) $lockedClass->code,
                className: $lockedClass->name,
                course: $this->mapCourseSummary($lockedClass->course),
                semester: $this->mapSemesterSummary($lockedClass->semester),
                status: (string) $enrollment->status,
                enrollmentType: (string) $enrollment->enrollment_type,
                enrolledAt: $enrollment->enrolled_at->toIso8601String(),
                remainingSlots: $result['remainingSlots'],
                tuitionInvoice: $this->mapInvoiceSummary($result['invoice']),
            );
        } finally {
            $this->slotStore->releaseStudentLock($studentUuid, $lockToken);
        }
    }

    public function cancelRegistration(
        User $actor,
        string $classUuid,
        ?string $ipAddress = null,
    ): CancelCourseRegistrationResponseDto {
        $normalizedClassUuid = strtolower(trim($classUuid));
        if (! Str::isUuid($normalizedClassUuid)) {
            throw ValidationException::withMessages([
                'classId' => ['Mã lớp học phần (classId) phải là UUID hợp lệ.'],
            ]);
        }

        [$schoolId, $student] = $this->resolveStudentContext($actor);
        $studentUuid = (string) $student->students_id;
        $lockTtl = (int) config('academic.student_lock_ttl_seconds', 10);

        $lockToken = $this->slotStore->acquireStudentLock($studentUuid, $lockTtl);
        if ($lockToken === null) {
            throw new ConflictHttpException('Hệ thống đang xử lý yêu cầu đăng ký trước đó của bạn, vui lòng thử lại sau giây lát.');
        }

        try {
            /** @var array{enrollment: Enrollment, class: CourseClass, invoice: TuitionInvoice, dbRemainingSlots: int} $result */
            $result = $this->repositories->transaction(function () use ($actor, $schoolId, $student, $normalizedClassUuid, $ipAddress): array {
                $lockedClass = $this->repositories->courseClasses()->findByUuidInSchoolForUpdate($normalizedClassUuid, $schoolId);
                if ($lockedClass === null) {
                    throw new NotFoundHttpException('Không tìm thấy lớp học phần trong trường hiện tại.');
                }

                $enrollment = $this->repositories->enrollments()->findByClassAndStudent(
                    $schoolId,
                    (int) $lockedClass->id,
                    (int) $student->id,
                );

                if ($enrollment === null || strtoupper((string) $enrollment->status) !== 'ENROLLED') {
                    throw new NotFoundHttpException('Bạn chưa đăng ký lớp học phần này.');
                }

                if (! in_array(strtoupper((string) $lockedClass->status), ['UPCOMING', 'ONGOING'], true)) {
                    throw ValidationException::withMessages([
                        'classId' => ['Không thể hủy lớp học phần đã hoàn tất hoặc đã bị hủy.'],
                    ]);
                }

                if ($enrollment->final_score !== null || $enrollment->total_score !== null || $enrollment->is_passed !== null) {
                    throw ValidationException::withMessages([
                        'classId' => ['Không thể hủy lớp học phần đã có điểm tổng kết.'],
                    ]);
                }

                $actorId = (int) $actor->id;
                $updatedEnrollment = $this->repositories->enrollments()->update($enrollment, [
                    'status' => 'DROPPED',
                    'updated_by' => $actorId,
                ]);

                $invoice = $this->syncTuitionInvoice($schoolId, $student, $lockedClass->semester, $actorId);

                $this->repositories->auditLogs()->create([
                    'audit_logs_id' => Str::uuid()->toString(),
                    'school_id' => $schoolId,
                    'user_id' => $actorId,
                    'action' => 'CLASS_DROPPED',
                    'entity_name' => 'enrollments',
                    'entity_id' => (int) $updatedEnrollment->id,
                    'old_values' => ['status' => 'ENROLLED'],
                    'new_values' => [
                        'status' => 'DROPPED',
                        'enrollmentUuid' => (string) $updatedEnrollment->enrollments_id,
                        'classUuid' => (string) $lockedClass->classes_id,
                        'studentUuid' => (string) $student->students_id,
                    ],
                    'ip_address' => $ipAddress,
                ]);

                $enrolledAfterDrop = $this->repositories->enrollments()->countEnrolledInClass($schoolId, (int) $lockedClass->id);
                $dbRemainingSlots = max(0, (int) $lockedClass->max_students - $enrolledAfterDrop);

                return [
                    'enrollment' => $updatedEnrollment,
                    'class' => $lockedClass,
                    'invoice' => $invoice,
                    'dbRemainingSlots' => $dbRemainingSlots,
                ];
            });

            $releasedSlots = $this->slotStore->releaseSlot($normalizedClassUuid, $studentUuid);
            if ($releasedSlots === ClassSlotStoreInterface::RESULT_NOT_INITIALIZED) {
                $enrolledUuids = $this->repositories->enrollments()->getEnrolledStudentUuidsForClass($schoolId, (int) $result['class']->id);
                $this->slotStore->initializeClass($normalizedClassUuid, $result['dbRemainingSlots'], $enrolledUuids);
                $releasedSlots = $result['dbRemainingSlots'];
            }

            $this->slotStore->invalidateStudentScheduleCache($studentUuid);

            app(ClassChatSyncService::class)->removeStudentFromClassGroup(
                schoolId: $schoolId,
                classId: (int) $result['class']->id,
                studentUserId: (int) $actor->id,
            );

            app(WaitlistService::class)->notifyNextInLine(
                schoolId: $schoolId,
                classUuid: $normalizedClassUuid,
                classCode: (string) $result['class']->code,
                className: (string) ($result['class']->name ?: $result['class']->code),
            );

            return new CancelCourseRegistrationResponseDto(
                enrollmentId: (string) $result['enrollment']->enrollments_id,
                classId: (string) $result['class']->classes_id,
                classCode: (string) $result['class']->code,
                status: (string) $result['enrollment']->status,
                remainingSlots: $releasedSlots >= 0 ? $releasedSlots : $result['dbRemainingSlots'],
                tuitionInvoice: $this->mapInvoiceSummary($result['invoice']),
                message: 'Hủy đăng ký lớp học phần thành công.',
            );
        } finally {
            $this->slotStore->releaseStudentLock($studentUuid, $lockToken);
        }
    }

    /**
     * @return array{0: int, 1: Student}
     */
    private function resolveStudentContext(User $actor): array
    {
        $schoolId = (int) ($actor->getAttribute('jwt_school_id') ?: $actor->school_id);
        if ($schoolId <= 0) {
            throw ValidationException::withMessages([
                'schoolId' => ['Không xác định được trường học (tenant) từ tài khoản hiện tại.'],
            ]);
        }

        $student = $this->repositories->students()->findProfileByUserId((int) $actor->id, $schoolId);
        if ($student === null) {
            throw new NotFoundHttpException('Không tìm thấy hồ sơ sinh viên.');
        }

        if (strtoupper((string) $student->enrollment_status) !== 'ENROLLED') {
            throw ValidationException::withMessages([
                'student' => ['Sinh viên hiện không ở trạng thái đang học (ENROLLED).'],
            ]);
        }

        return [$schoolId, $student];
    }

    /**
     * @param  Collection<int, Enrollment>  $activeEnrollments
     * @return array{
     *     0: int,
     *     1: array<int, true>,
     *     2: array<int, true>,
     *     3: list<array{day_of_week: int, start_period: int, end_period: int, effective_from: string, effective_to: string, class_code: string}>
     * }
     */
    private function buildCurrentSemesterState(Collection $activeEnrollments): array
    {
        $currentCredits = 0;
        $enrolledClassIds = [];
        $enrolledCourseIds = [];
        $occupiedSchedules = [];

        foreach ($activeEnrollments as $enrollment) {
            $courseClass = $enrollment->class;
            $course = $courseClass->course;

            $currentCredits += (int) $course->credits;
            $enrolledClassIds[(int) $courseClass->id] = true;
            $enrolledCourseIds[(int) $course->id] = true;

            /** @var Collection<int, Schedule> $schedules */
            $schedules = $courseClass->schedules;
            foreach ($schedules as $schedule) {
                if (! $schedule->is_active) {
                    continue;
                }

                $occupiedSchedules[] = [
                    'day_of_week' => (int) $schedule->day_of_week,
                    'start_period' => (int) $schedule->start_period,
                    'end_period' => (int) $schedule->end_period,
                    'effective_from' => CarbonImmutable::parse($schedule->effective_from)->toDateString(),
                    'effective_to' => CarbonImmutable::parse($schedule->effective_to)->toDateString(),
                    'class_code' => (string) $courseClass->code,
                ];
            }
        }

        return [$currentCredits, $enrolledClassIds, $enrolledCourseIds, $occupiedSchedules];
    }

    /**
     * @param  Collection<int, Enrollment>  $history
     * @return array{0: array<int, true>, 1: array<int, true>}
     */
    private function summarizeCourseHistory(Collection $history): array
    {
        $passed = [];
        $failed = [];

        foreach ($history as $record) {
            $courseId = (int) $record->class->course_id;
            if ($record->is_passed === true) {
                $passed[$courseId] = true;
                continue;
            }

            if (strtoupper((string) $record->status) === 'COMPLETED' && $record->is_passed === false) {
                $failed[$courseId] = true;
            }
        }

        return [$passed, $failed];
    }

    /**
     * @param  array<int, true>  $enrolledCourseIds
     * @param  array<int, true>  $passedCourseIds
     * @param  array<int, true>  $failedCourseIds
     * @param  list<array{day_of_week: int, start_period: int, end_period: int, effective_from: string, effective_to: string, class_code: string}>  $occupiedSchedules
     */
    private function determineEligibilityReason(
        CourseClass $courseClass,
        string $enrollmentType,
        int $availableSlots,
        bool $isEnrolled,
        array $enrolledCourseIds,
        array $passedCourseIds,
        array $failedCourseIds,
        int $currentCredits,
        int $maxCredits,
        array $occupiedSchedules,
    ): ?string {
        if ($isEnrolled) {
            return 'Bạn đã đăng ký lớp học phần này.';
        }

        $course = $courseClass->course;
        $courseId = (int) $course->id;

        if (isset($enrolledCourseIds[$courseId])) {
            return 'Bạn đã đăng ký một lớp khác của môn học này trong cùng học kỳ.';
        }

        if ($availableSlots <= 0) {
            return 'Lớp học phần đã đủ sĩ số.';
        }

        if ($enrollmentType === 'NORMAL' && isset($passedCourseIds[$courseId])) {
            return 'Bạn đã đạt môn học này trước đó (hãy chọn IMPROVE để học cải thiện).';
        }

        if ($enrollmentType === 'RETAKE' && ! isset($failedCourseIds[$courseId])) {
            return 'Chỉ có thể đăng ký học lại (RETAKE) với môn học chưa đạt.';
        }

        if ($enrollmentType === 'IMPROVE' && ! isset($passedCourseIds[$courseId])) {
            return 'Chỉ có thể đăng ký học cải thiện (IMPROVE) với môn học đã đạt.';
        }

        if (($currentCredits + (int) $course->credits) > $maxCredits) {
            return sprintf('Vượt quá giới hạn tối đa %d tín chỉ trong học kỳ.', $maxCredits);
        }

        /** @var Collection<int, Schedule> $candidateSchedules */
        $candidateSchedules = $courseClass->schedules;
        foreach ($candidateSchedules as $candidate) {
            if (! $candidate->is_active) {
                continue;
            }

            $candFrom = CarbonImmutable::parse($candidate->effective_from)->toDateString();
            $candTo = CarbonImmutable::parse($candidate->effective_to)->toDateString();

            foreach ($occupiedSchedules as $occupied) {
                if ((int) $candidate->day_of_week !== $occupied['day_of_week']) {
                    continue;
                }

                if ($candFrom > $occupied['effective_to'] || $candTo < $occupied['effective_from']) {
                    continue;
                }

                if ((int) $candidate->start_period <= $occupied['end_period'] && (int) $candidate->end_period >= $occupied['start_period']) {
                    return sprintf('Trùng lịch học với lớp %s (Thứ %d, tiết %d-%d).', $occupied['class_code'], $occupied['day_of_week'], $occupied['start_period'], $occupied['end_period']);
                }
            }
        }

        return null;
    }

    private function syncTuitionInvoice(
        int $schoolId,
        Student $student,
        Semester $semester,
        int $actorId,
    ): TuitionInvoice {
        $activeEnrollments = $this->repositories->enrollments()->findActiveByStudentInSemester($schoolId, (int) $student->id, (int) $semester->id);

        $totalCredits = 0;
        $totalAmount = 0.0;
        foreach ($activeEnrollments as $enrollment) {
            $course = $enrollment->class->course;
            $credits = (int) $course->credits;
            $totalCredits += $credits;
            $totalAmount += $credits * (float) $course->price_per_credit;
        }

        $totalAmount = round($totalAmount, 2);
        $existing = $this->repositories->tuitionInvoices()->findByStudentAndSemester($schoolId, (int) $student->id, (int) $semester->id);

        if ($existing !== null) {
            $paid = (float) $existing->paid_amount;
            $status = $this->resolveInvoiceStatus($totalAmount, $paid);

            return $this->repositories->tuitionInvoices()->update($existing, [
                'total_credits' => $totalCredits,
                'total_amount' => $totalAmount,
                'status' => $status,
                'updated_by' => $actorId,
            ]);
        }

        $suffix = strtoupper(substr(str_replace('-', '', (string) $student->students_id), 0, 6));
        $invoiceCode = sprintf('INV-%s-%s-%s', strtoupper((string) $semester->code), strtoupper((string) $student->student_code), $suffix);

        return $this->repositories->tuitionInvoices()->create([
            'tuition_invoices_id' => Str::uuid()->toString(),
            'school_id' => $schoolId,
            'student_id' => (int) $student->id,
            'semester_id' => (int) $semester->id,
            'invoice_code' => substr($invoiceCode, 0, 50),
            'total_credits' => $totalCredits,
            'total_amount' => $totalAmount,
            'paid_amount' => 0.0,
            'due_date' => CarbonImmutable::parse($semester->end_date)->toDateString(),
            'status' => $this->resolveInvoiceStatus($totalAmount, 0.0),
            'created_by' => $actorId,
            'updated_by' => $actorId,
        ]);
    }

    private function resolveInvoiceStatus(float $totalAmount, float $paidAmount): string
    {
        if ($totalAmount <= 0.0 && $paidAmount <= 0.0) {
            return 'CANCELLED';
        }

        if ($paidAmount >= $totalAmount && $totalAmount > 0.0) {
            return 'PAID';
        }

        if ($paidAmount > 0.0) {
            return 'PARTIAL';
        }

        return 'UNPAID';
    }

    private function mapCourseSummary(\App\Models\Course $course): CourseSummaryDto
    {
        return new CourseSummaryDto(
            id: (string) $course->courses_id,
            code: (string) $course->code,
            name: (string) $course->name,
            credits: (int) $course->credits,
            totalPeriods: (int) $course->total_periods,
            theoryPeriods: (int) $course->theory_periods,
            practicePeriods: (int) $course->practice_periods,
        );
    }

    private function mapSemesterSummary(Semester $semester): SemesterSummaryDto
    {
        return new SemesterSummaryDto(
            id: (string) $semester->semesters_id,
            code: (string) $semester->code,
            name: (string) $semester->name,
        );
    }

    private function mapInvoiceSummary(TuitionInvoice $invoice): TuitionInvoiceSummaryDto
    {
        return new TuitionInvoiceSummaryDto(
            id: (string) $invoice->tuition_invoices_id,
            invoiceCode: (string) $invoice->invoice_code,
            totalCredits: (int) $invoice->total_credits,
            totalAmount: (float) $invoice->total_amount,
            paidAmount: (float) $invoice->paid_amount,
            dueDate: CarbonImmutable::parse($invoice->due_date)->format('Y-m-d'),
            status: (string) $invoice->status,
        );
    }
}
