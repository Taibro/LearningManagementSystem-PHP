<?php

namespace App\Services\Academic\Actions;

use App\DTOs\Academic\CourseSummaryDto;
use App\DTOs\Academic\TeacherBriefDto;
use App\DTOs\Academic\WeeklyScheduleSessionDto;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\ScheduleException;
use App\Models\Teacher;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

class ProjectWeeklyScheduleAction
{
    /**
     * Project recurring base schedules onto [weekStart, weekEnd] and overlay APPROVED exceptions.
     *
     * @param  Collection<int, Schedule>  $baseSchedules
     * @param  Collection<int, ScheduleException>  $exceptions
     * @return list<WeeklyScheduleSessionDto>
     */
    public function project(
        string $mode,
        ?int $currentTeacherId,
        CarbonImmutable $weekStart,
        CarbonImmutable $weekEnd,
        Collection $baseSchedules,
        Collection $exceptions,
    ): array {
        /** @var array<string, ScheduleException> $exceptionByScheduleDate */
        $exceptionByScheduleDate = [];
        foreach ($exceptions as $exception) {
            $excDate = CarbonImmutable::parse($exception->exception_date)->toDateString();
            $exceptionByScheduleDate[$exception->schedule_id . '|' . $excDate] = $exception;
        }

        /** @var array<int, true> $handledExceptionIds */
        $handledExceptionIds = [];
        /** @var list<WeeklyScheduleSessionDto> $sessions */
        $sessions = [];

        // Pass 1: Project recurring base schedules and apply same-date exceptions
        foreach ($baseSchedules as $schedule) {
            $dayOfWeek = (int) $schedule->day_of_week;
            if ($dayOfWeek < 2 || $dayOfWeek > 8) {
                continue;
            }

            $concreteDate = $weekStart->addDays($dayOfWeek - 2)->startOfDay();
            $effectiveFrom = CarbonImmutable::parse($schedule->effective_from)->startOfDay();
            $effectiveTo = CarbonImmutable::parse($schedule->effective_to)->startOfDay();

            if ($concreteDate->lt($effectiveFrom) || $concreteDate->gt($effectiveTo)) {
                continue;
            }

            $concreteDateStr = $concreteDate->toDateString();
            $key = $schedule->id . '|' . $concreteDateStr;
            $exception = $exceptionByScheduleDate[$key] ?? null;

            if ($exception === null) {
                $sessions[] = $this->buildSession(
                    schedule: $schedule,
                    room: $schedule->room,
                    teacher: $schedule->class->teacher,
                    date: $concreteDateStr,
                    dayOfWeek: $dayOfWeek,
                    startPeriod: (int) $schedule->start_period,
                    endPeriod: (int) $schedule->end_period,
                    startTime: (string) $schedule->start_time,
                    endTime: (string) $schedule->end_time,
                    status: 'NORMAL',
                    isSubstitute: false,
                );

                continue;
            }

            $handledExceptionIds[(int) $exception->id] = true;
            $exceptionType = strtoupper((string) $exception->exception_type);

            if ($exceptionType === 'CANCELLED') {
                $sessions[] = $this->buildSession(
                    schedule: $schedule,
                    room: $schedule->room,
                    teacher: $schedule->class->teacher,
                    date: $concreteDateStr,
                    dayOfWeek: $dayOfWeek,
                    startPeriod: (int) $schedule->start_period,
                    endPeriod: (int) $schedule->end_period,
                    startTime: (string) $schedule->start_time,
                    endTime: (string) $schedule->end_time,
                    status: 'CANCELLED',
                    isSubstitute: false,
                    exception: $exception,
                );

                continue;
            }

            if ($exceptionType === 'ROOM_CHANGED') {
                $sessions[] = $this->buildSession(
                    schedule: $schedule,
                    room: $exception->room ?? $schedule->room,
                    teacher: $schedule->class->teacher,
                    date: $concreteDateStr,
                    dayOfWeek: $dayOfWeek,
                    startPeriod: (int) $schedule->start_period,
                    endPeriod: (int) $schedule->end_period,
                    startTime: (string) $schedule->start_time,
                    endTime: (string) $schedule->end_time,
                    status: 'MODIFIED',
                    isSubstitute: false,
                    exception: $exception,
                );

                continue;
            }

            if ($exceptionType === 'TEACHER_CHANGED') {
                $effectiveTeacher = $exception->teacher ?? $schedule->class->teacher;
                $isSubForMe = $mode === 'LECTURER'
                    && $currentTeacherId !== null
                    && (int) $effectiveTeacher->id === $currentTeacherId
                    && (int) $schedule->class->teacher_id !== $currentTeacherId;

                $sessions[] = $this->buildSession(
                    schedule: $schedule,
                    room: $exception->room ?? $schedule->room,
                    teacher: $effectiveTeacher,
                    date: $concreteDateStr,
                    dayOfWeek: $dayOfWeek,
                    startPeriod: (int) $schedule->start_period,
                    endPeriod: (int) $schedule->end_period,
                    startTime: (string) $schedule->start_time,
                    endTime: (string) $schedule->end_time,
                    status: $isSubForMe ? 'SUBSTITUTE' : 'MODIFIED',
                    isSubstitute: $isSubForMe,
                    exception: $exception,
                );

                continue;
            }

            if ($exceptionType === 'RESCHEDULED') {
                // Original slot marked as rescheduled away
                $sessions[] = $this->buildSession(
                    schedule: $schedule,
                    room: $schedule->room,
                    teacher: $schedule->class->teacher,
                    date: $concreteDateStr,
                    dayOfWeek: $dayOfWeek,
                    startPeriod: (int) $schedule->start_period,
                    endPeriod: (int) $schedule->end_period,
                    startTime: (string) $schedule->start_time,
                    endTime: (string) $schedule->end_time,
                    status: 'RESCHEDULED_FROM',
                    isSubstitute: false,
                    exception: $exception,
                );

                // Makeup slot if new_date falls inside the current week
                if ($exception->new_date !== null) {
                    $newDate = CarbonImmutable::parse($exception->new_date)->startOfDay();
                    if ($newDate->gte($weekStart) && $newDate->lte($weekEnd)) {
                        $sessions[] = $this->buildSession(
                            schedule: $schedule,
                            room: $exception->room ?? $schedule->room,
                            teacher: $exception->teacher ?? $schedule->class->teacher,
                            date: $newDate->toDateString(),
                            dayOfWeek: $newDate->dayOfWeekIso + 1,
                            startPeriod: $exception->new_start_period ?? (int) $schedule->start_period,
                            endPeriod: $exception->new_end_period ?? (int) $schedule->end_period,
                            startTime: $exception->new_start_time ?? (string) $schedule->start_time,
                            endTime: $exception->new_end_time ?? (string) $schedule->end_time,
                            status: 'RESCHEDULED_TO',
                            isSubstitute: false,
                            exception: $exception,
                        );
                    }
                }
            }
        }

        // Pass 2: Incoming cross-week RESCHEDULED sessions & Lecturer substitute sessions on non-owned classes
        foreach ($exceptions as $exception) {
            if (isset($handledExceptionIds[(int) $exception->id])) {
                continue;
            }

            $schedule = $exception->schedule;
            $exceptionType = strtoupper((string) $exception->exception_type);

            if ($exceptionType === 'RESCHEDULED' && $exception->new_date !== null) {
                $newDate = CarbonImmutable::parse($exception->new_date)->startOfDay();
                if ($newDate->gte($weekStart) && $newDate->lte($weekEnd)) {
                    $isSub = $mode === 'LECTURER'
                        && $currentTeacherId !== null
                        && (int) ($exception->substitute_teacher_id ?? 0) === $currentTeacherId;

                    $sessions[] = $this->buildSession(
                        schedule: $schedule,
                        room: $exception->room ?? $schedule->room,
                        teacher: $exception->teacher ?? $schedule->class->teacher,
                        date: $newDate->toDateString(),
                        dayOfWeek: $newDate->dayOfWeekIso + 1,
                        startPeriod: $exception->new_start_period ?? (int) $schedule->start_period,
                        endPeriod: $exception->new_end_period ?? (int) $schedule->end_period,
                        startTime: $exception->new_start_time ?? (string) $schedule->start_time,
                        endTime: $exception->new_end_time ?? (string) $schedule->end_time,
                        status: $isSub ? 'SUBSTITUTE' : 'RESCHEDULED_TO',
                        isSubstitute: $isSub,
                        exception: $exception,
                    );
                    $handledExceptionIds[(int) $exception->id] = true;
                }

                continue;
            }

            if (
                $mode === 'LECTURER'
                && $currentTeacherId !== null
                && (int) ($exception->substitute_teacher_id ?? 0) === $currentTeacherId
                && $exceptionType !== 'CANCELLED'
            ) {
                $excDate = CarbonImmutable::parse($exception->exception_date)->startOfDay();
                if ($excDate->gte($weekStart) && $excDate->lte($weekEnd)) {
                    $sessions[] = $this->buildSession(
                        schedule: $schedule,
                        room: $exception->room ?? $schedule->room,
                        teacher: $exception->teacher ?? $schedule->class->teacher,
                        date: $excDate->toDateString(),
                        dayOfWeek: $excDate->dayOfWeekIso + 1,
                        startPeriod: (int) $schedule->start_period,
                        endPeriod: (int) $schedule->end_period,
                        startTime: (string) $schedule->start_time,
                        endTime: (string) $schedule->end_time,
                        status: 'SUBSTITUTE',
                        isSubstitute: true,
                        exception: $exception,
                    );
                    $handledExceptionIds[(int) $exception->id] = true;
                }
            }
        }

        usort($sessions, static function (WeeklyScheduleSessionDto $a, WeeklyScheduleSessionDto $b): int {
            $dateCmp = $a->date <=> $b->date;
            if ($dateCmp !== 0) {
                return $dateCmp;
            }

            $periodCmp = $a->startPeriod <=> $b->startPeriod;
            if ($periodCmp !== 0) {
                return $periodCmp;
            }

            return $a->scheduleId <=> $b->scheduleId;
        });

        return $sessions;
    }

    private function buildSession(
        Schedule $schedule,
        Room $room,
        Teacher $teacher,
        string $date,
        int $dayOfWeek,
        int $startPeriod,
        int $endPeriod,
        string $startTime,
        string $endTime,
        string $status,
        bool $isSubstitute,
        ?ScheduleException $exception = null,
    ): WeeklyScheduleSessionDto {
        $courseClass = $schedule->class;
        $course = $courseClass->course;
        $teacherUser = $teacher->user;

        return new WeeklyScheduleSessionDto(
            scheduleId: (string) $schedule->schedules_id,
            classId: (string) $courseClass->classes_id,
            classCode: (string) $courseClass->code,
            className: $courseClass->name,
            course: new CourseSummaryDto(
                id: (string) $course->courses_id,
                code: (string) $course->code,
                name: (string) $course->name,
                credits: (int) $course->credits,
                totalPeriods: (int) $course->total_periods,
                theoryPeriods: (int) $course->theory_periods,
                practicePeriods: (int) $course->practice_periods,
            ),
            teacher: new TeacherBriefDto(
                id: (string) $teacher->teachers_id,
                teacherCode: (string) $teacher->teacher_code,
                fullName: $teacherUser !== null ? (string) $teacherUser->full_name : (string) $teacher->teacher_code,
            ),
            roomId: (string) $room->rooms_id,
            roomCode: (string) $room->code,
            roomName: (string) $room->name,
            roomType: (string) $room->room_type,
            branchId: $room->school_branch !== null ? (string) $room->school_branch->school_branches_id : null,
            date: $date,
            dayOfWeek: $dayOfWeek,
            startPeriod: $startPeriod,
            endPeriod: $endPeriod,
            startTime: $startTime,
            endTime: $endTime,
            sessionType: (string) $schedule->session_type,
            status: $status,
            isSubstitute: $isSubstitute,
            exceptionId: $exception !== null ? (string) $exception->schedule_exceptions_id : null,
            exceptionType: $exception !== null ? strtoupper((string) $exception->exception_type) : null,
            exceptionReason: $exception?->reason,
        );
    }
}
