<?php

namespace App\Services\Academic;

use App\DTOs\Academic\CourseSummaryDto;
use App\DTOs\Academic\GetWeeklyScheduleRequestDto;
use App\DTOs\Academic\TeacherBriefDto;
use App\DTOs\Academic\WeeklyScheduleResponseDto;
use App\DTOs\Academic\WeeklyScheduleSessionDto;
use App\Models\User;
use App\Repositories\Contracts\RepositoryWrapperInterface;
use App\Services\Academic\Actions\ProjectWeeklyScheduleAction;
use App\Services\Contracts\ClassSlotStoreInterface;
use App\Services\Contracts\WeeklyScheduleServiceInterface;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class WeeklyScheduleService implements WeeklyScheduleServiceInterface
{
    public function __construct(
        private readonly RepositoryWrapperInterface $repositories,
        private readonly ClassSlotStoreInterface $slotStore,
        private readonly ProjectWeeklyScheduleAction $projectWeeklyScheduleAction,
    ) {}

    public function getWeeklySchedule(
        User $actor,
        GetWeeklyScheduleRequestDto $dto,
    ): WeeklyScheduleResponseDto {
        $schoolId = (int) ($actor->getAttribute('jwt_school_id') ?: $actor->school_id);
        if ($schoolId <= 0) {
            throw ValidationException::withMessages([
                'schoolId' => ['Không xác định được trường học (tenant) từ tài khoản hiện tại.'],
            ]);
        }

        $mode = $this->resolveMode($actor, $schoolId, $dto->view);
        $timezone = (string) config('academic.timezone', 'Asia/Ho_Chi_Minh');

        $targetDate = $dto->date !== null
            ? CarbonImmutable::createFromFormat('Y-m-d', $dto->date, $timezone)->startOfDay()
            : CarbonImmutable::now($timezone)->startOfDay();

        $weekStart = $targetDate->startOfWeek(CarbonInterface::MONDAY)->startOfDay();
        $weekEnd = $weekStart->addDays(6)->startOfDay();
        $weekStartStr = $weekStart->toDateString();
        $weekEndStr = $weekEnd->toDateString();

        if ($mode === 'STUDENT') {
            $student = $this->repositories->students()->findProfileByUserId((int) $actor->id, $schoolId);
            if ($student === null) {
                throw new NotFoundHttpException('Không tìm thấy hồ sơ sinh viên.');
            }

            $ownerUuid = (string) $student->students_id;
            $ownerCode = (string) $student->student_code;
            $ownerName = $student->user !== null ? (string) $student->user->full_name : (string) $actor->full_name;
            $ownerNumericId = (int) $student->id;
            $currentTeacherId = null;
        } else {
            $teacher = $this->repositories->teachers()->findByUserIdInSchool((int) $actor->id, $schoolId);
            if ($teacher === null) {
                throw new NotFoundHttpException('Không tìm thấy hồ sơ giảng viên.');
            }

            $ownerUuid = (string) $teacher->teachers_id;
            $ownerCode = (string) $teacher->teacher_code;
            $ownerName = $teacher->user !== null ? (string) $teacher->user->full_name : (string) $actor->full_name;
            $ownerNumericId = (int) $teacher->id;
            $currentTeacherId = $ownerNumericId;
        }

        $cacheRole = strtolower($mode);
        $cachedPayload = $this->slotStore->getWeeklyScheduleCache($cacheRole, $ownerUuid, $weekStartStr);
        if ($cachedPayload !== null) {
            return $this->hydrateFromCache($cachedPayload);
        }

        if ($mode === 'STUDENT') {
            $baseSchedules = $this->repositories->schedules()->findActiveForStudentInWindow(
                $schoolId,
                $ownerNumericId,
                $weekStartStr,
                $weekEndStr,
            );
            $exceptions = $this->repositories->scheduleExceptions()->findApprovedForStudentInWindow(
                $schoolId,
                $ownerNumericId,
                $weekStartStr,
                $weekEndStr,
            );
        } else {
            $baseSchedules = $this->repositories->schedules()->findActiveForLecturerInWindow(
                $schoolId,
                $ownerNumericId,
                $weekStartStr,
                $weekEndStr,
            );
            $exceptions = $this->repositories->scheduleExceptions()->findApprovedForLecturerInWindow(
                $schoolId,
                $ownerNumericId,
                $weekStartStr,
                $weekEndStr,
            );
        }

        $sessions = $this->projectWeeklyScheduleAction->project(
            mode: $mode,
            currentTeacherId: $currentTeacherId,
            weekStart: $weekStart,
            weekEnd: $weekEnd,
            baseSchedules: $baseSchedules,
            exceptions: $exceptions,
        );

        $response = new WeeklyScheduleResponseDto(
            role: $mode,
            ownerId: $ownerUuid,
            ownerCode: $ownerCode,
            ownerName: $ownerName,
            timezone: $timezone,
            weekStart: $weekStartStr,
            weekEnd: $weekEndStr,
            cached: false,
            totalSessions: count($sessions),
            sessions: $sessions,
        );

        $ttl = (int) config('academic.weekly_schedule_cache_ttl_seconds', 900);
        $this->slotStore->putWeeklyScheduleCache($cacheRole, $ownerUuid, $weekStartStr, $response->toArray(), $ttl);

        return $response;
    }

    private function resolveMode(User $actor, int $schoolId, ?string $requestedView): string
    {
        $rawRoles = (array) ($actor->getAttribute('jwt_roles') ?? [$actor->getAttribute('jwt_role')]);
        $roles = array_map(static fn (mixed $r): string => strtoupper(trim((string) $r)), $rawRoles);

        $isSaasAdmin = in_array('SAAS_ADMIN', $roles, true);
        $hasStudent = in_array('STUDENT', $roles, true);
        $hasLecturer = in_array('LECTURER', $roles, true);

        if ($requestedView !== null) {
            if ($requestedView === 'STUDENT' && ($hasStudent || $isSaasAdmin)) {
                return 'STUDENT';
            }

            if ($requestedView === 'LECTURER' && ($hasLecturer || $isSaasAdmin)) {
                return 'LECTURER';
            }

            throw new AccessDeniedHttpException('Bạn không có quyền xem thời khóa biểu theo vai trò đã chọn.');
        }

        if ($hasStudent) {
            return 'STUDENT';
        }

        if ($hasLecturer) {
            return 'LECTURER';
        }

        if ($isSaasAdmin) {
            if ($this->repositories->teachers()->findByUserIdInSchool((int) $actor->id, $schoolId) !== null) {
                return 'LECTURER';
            }

            return 'STUDENT';
        }

        throw new AccessDeniedHttpException('Bạn không có quyền truy cập lịch học hoặc lịch giảng dạy.');
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function hydrateFromCache(array $payload): WeeklyScheduleResponseDto
    {
        $rawSessions = is_array($payload['sessions'] ?? null) ? $payload['sessions'] : [];
        $sessions = [];

        foreach ($rawSessions as $item) {
            if (! is_array($item)) {
                continue;
            }
            $course = is_array($item['course'] ?? null) ? $item['course'] : [];
            $teacher = is_array($item['teacher'] ?? null) ? $item['teacher'] : [];

            $sessions[] = new WeeklyScheduleSessionDto(
                scheduleId: (string) ($item['scheduleId'] ?? ''),
                classId: (string) ($item['classId'] ?? ''),
                classCode: (string) ($item['classCode'] ?? ''),
                className: isset($item['className']) ? (string) $item['className'] : null,
                course: new CourseSummaryDto(
                    id: (string) ($course['id'] ?? ''),
                    code: (string) ($course['code'] ?? ''),
                    name: (string) ($course['name'] ?? ''),
                    credits: (int) ($course['credits'] ?? 0),
                    totalPeriods: (int) ($course['totalPeriods'] ?? 0),
                    theoryPeriods: (int) ($course['theoryPeriods'] ?? 0),
                    practicePeriods: (int) ($course['practicePeriods'] ?? 0),
                ),
                teacher: new TeacherBriefDto(
                    id: (string) ($teacher['id'] ?? ''),
                    teacherCode: (string) ($teacher['teacherCode'] ?? ''),
                    fullName: (string) ($teacher['fullName'] ?? ''),
                ),
                roomId: (string) ($item['roomId'] ?? ''),
                roomCode: (string) ($item['roomCode'] ?? ''),
                roomName: (string) ($item['roomName'] ?? ''),
                roomType: (string) ($item['roomType'] ?? ''),
                branchId: isset($item['branchId']) ? (string) $item['branchId'] : null,
                date: (string) ($item['date'] ?? ''),
                dayOfWeek: (int) ($item['dayOfWeek'] ?? 2),
                startPeriod: (int) ($item['startPeriod'] ?? 1),
                endPeriod: (int) ($item['endPeriod'] ?? 1),
                startTime: (string) ($item['startTime'] ?? ''),
                endTime: (string) ($item['endTime'] ?? ''),
                sessionType: (string) ($item['sessionType'] ?? 'THEORY'),
                status: (string) ($item['status'] ?? 'NORMAL'),
                isSubstitute: (bool) ($item['isSubstitute'] ?? false),
                exceptionId: isset($item['exceptionId']) ? (string) $item['exceptionId'] : null,
                exceptionType: isset($item['exceptionType']) ? (string) $item['exceptionType'] : null,
                exceptionReason: isset($item['exceptionReason']) ? (string) $item['exceptionReason'] : null,
            );
        }

        return new WeeklyScheduleResponseDto(
            role: (string) ($payload['role'] ?? 'STUDENT'),
            ownerId: (string) ($payload['ownerId'] ?? ''),
            ownerCode: (string) ($payload['ownerCode'] ?? ''),
            ownerName: (string) ($payload['ownerName'] ?? ''),
            timezone: (string) ($payload['timezone'] ?? 'Asia/Ho_Chi_Minh'),
            weekStart: (string) ($payload['weekStart'] ?? ''),
            weekEnd: (string) ($payload['weekEnd'] ?? ''),
            cached: true,
            totalSessions: count($sessions),
            sessions: $sessions,
        );
    }
}
