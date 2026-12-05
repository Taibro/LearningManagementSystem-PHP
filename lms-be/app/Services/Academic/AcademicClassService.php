<?php

namespace App\Services\Academic;

use App\DTOs\Academic\AssignedTeacherSummaryDto;
use App\DTOs\Academic\ClassScheduleItemDto;
use App\DTOs\Academic\CourseSummaryDto;
use App\DTOs\Academic\CreateClassRequestDto;
use App\DTOs\Academic\CreatedClassResponseDto;
use App\DTOs\Academic\SemesterSummaryDto;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\Semester;
use App\Models\Teacher;
use App\Models\User;
use App\Repositories\Contracts\RepositoryWrapperInterface;
use App\Services\Academic\Actions\AutoAssignTeacherAction;
use App\Services\Academic\Actions\AutoScheduleClassAction;
use App\Services\Chat\ClassChatSyncService;
use App\Services\Contracts\AcademicClassServiceInterface;
use App\Services\Contracts\ClassSlotStoreInterface;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class AcademicClassService implements AcademicClassServiceInterface
{
    public function __construct(
        private readonly RepositoryWrapperInterface $repositories,
        private readonly AutoAssignTeacherAction $autoAssignTeacherAction,
        private readonly AutoScheduleClassAction $autoScheduleClassAction,
        private readonly ClassSlotStoreInterface $slotStore,
    ) {}

    public function createClass(
        User $actor,
        CreateClassRequestDto $dto,
        ?string $ipAddress = null,
    ): CreatedClassResponseDto {
        $schoolId = (int) ($actor->getAttribute('jwt_school_id') ?: $actor->school_id);
        if ($schoolId <= 0) {
            throw ValidationException::withMessages([
                'schoolId' => ['Không xác định được trường học (tenant) từ tài khoản hiện tại.'],
            ]);
        }

        $semester = $this->repositories->semesters()->findByUuidInSchool($dto->semesterId, $schoolId);
        if ($semester === null) {
            throw new NotFoundHttpException('Không tìm thấy học kỳ trong trường hiện tại.');
        }

        $course = $this->repositories->courses()->findActiveByUuidInSchool($dto->courseId, $schoolId);
        if ($course === null) {
            throw new NotFoundHttpException('Không tìm thấy môn học đang hoạt động trong trường hiện tại.');
        }

        $preferredBranch = null;
        if ($dto->preferredBranchId !== null) {
            $preferredBranch = $this->repositories->schoolBranches()->findActiveByUuidInSchool($dto->preferredBranchId, $schoolId);
            if ($preferredBranch === null) {
                throw new NotFoundHttpException('Không tìm thấy cơ sở (branch) đang hoạt động trong trường hiện tại.');
            }
        }

        if ($this->repositories->courseClasses()->existsByCodeInSchool($dto->code, $schoolId)) {
            throw ValidationException::withMessages([
                'code' => ['Mã lớp học phần này đã tồn tại trong trường.'],
            ]);
        }

        if ($dto->teacherId !== null) {
            $manualTeacher = $this->repositories->teachers()->findByUuidInSchool($dto->teacherId, $schoolId);
            if ($manualTeacher === null) {
                throw new NotFoundHttpException('Không tìm thấy giảng viên trong trường hiện tại.');
            }
            if (strtoupper((string) $manualTeacher->status) !== 'ACTIVE') {
                throw ValidationException::withMessages([
                    'teacherId' => ['Giảng viên được chọn hiện không ở trạng thái ACTIVE.'],
                ]);
            }

            $assignmentMode = 'MANUAL';
            $candidates = [
                ['teacher' => $manualTeacher, 'score' => null],
            ];
        } else {
            $assignmentMode = 'AUTO';
            $ranked = $this->autoAssignTeacherAction->rankCandidates($schoolId, $semester, $course);
            $candidates = array_map(
                static fn (array $item): array => [
                    'teacher' => $item['teacher'],
                    'score' => $item['score'],
                ],
                $ranked,
            );
        }

        if ($dto->autoSchedule) {
            $schedulePlan = $this->autoScheduleClassAction->planForCandidates(
                schoolId: $schoolId,
                semester: $semester,
                course: $course,
                dto: $dto,
                preferredBranch: $preferredBranch,
                candidates: $candidates,
            );
            $selectedTeacher = $schedulePlan['teacher'];
            $selectedScore = $schedulePlan['score'];
            $plannedSchedules = $schedulePlan['schedules'];
        } else {
            $selectedTeacher = $candidates[0]['teacher'];
            $selectedScore = $candidates[0]['score'];
            $plannedSchedules = [];
        }

        $className = $dto->name ?? ($course->name . ' - ' . $dto->code);
        $assignedPeriods = max(0, (int) $course->total_periods);

        /** @var array{class: CourseClass, schedules: list<array{model: Schedule, room: Room}>} $persisted */
        $persisted = $this->repositories->transaction(function () use (
            $actor,
            $schoolId,
            $semester,
            $course,
            $selectedTeacher,
            $dto,
            $className,
            $assignedPeriods,
            $assignmentMode,
            $plannedSchedules,
            $ipAddress,
        ): array {
            $actorId = (int) $actor->id;

            $courseClass = $this->repositories->courseClasses()->create([
                'classes_id' => Str::uuid()->toString(),
                'school_id' => $schoolId,
                'semester_id' => (int) $semester->id,
                'course_id' => (int) $course->id,
                'teacher_id' => (int) $selectedTeacher->id,
                'code' => $dto->code,
                'name' => $className,
                'max_students' => $dto->maxStudents,
                'status' => 'UPCOMING',
                'notes' => $dto->notes,
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ]);

            $this->repositories->classTeachers()->create([
                'class_teacher_id' => Str::uuid()->toString(),
                'school_id' => $schoolId,
                'class_id' => (int) $courseClass->id,
                'teacher_id' => (int) $selectedTeacher->id,
                'role' => 'MAIN',
                'assigned_periods' => $assignedPeriods,
                'note' => $assignmentMode === 'AUTO' ? 'Phân công tự động (Min-Load Greedy)' : 'Phân công thủ công',
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ]);

            $createdSchedules = [];
            foreach ($plannedSchedules as $item) {
                $room = $item['room'];
                $schedule = $this->repositories->schedules()->create([
                    'schedules_id' => Str::uuid()->toString(),
                    'school_id' => $schoolId,
                    'class_id' => (int) $courseClass->id,
                    'room_id' => (int) $room->id,
                    'day_of_week' => $item['day_of_week'],
                    'start_period' => $item['start_period'],
                    'end_period' => $item['end_period'],
                    'start_time' => $item['start_time'],
                    'end_time' => $item['end_time'],
                    'effective_from' => $item['effective_from'],
                    'effective_to' => $item['effective_to'],
                    'session_type' => $item['session_type'],
                    'notes' => null,
                    'is_active' => true,
                    'created_by' => $actorId,
                    'updated_by' => $actorId,
                ]);

                $createdSchedules[] = [
                    'model' => $schedule,
                    'room' => $room,
                ];
            }

            $this->repositories->auditLogs()->create([
                'audit_logs_id' => Str::uuid()->toString(),
                'school_id' => $schoolId,
                'user_id' => $actorId,
                'action' => 'CLASS_CREATED',
                'entity_name' => 'classes',
                'entity_id' => (int) $courseClass->id,
                'old_values' => null,
                'new_values' => [
                    'classUuid' => (string) $courseClass->classes_id,
                    'code' => (string) $courseClass->code,
                    'semesterUuid' => (string) $semester->semesters_id,
                    'courseUuid' => (string) $course->courses_id,
                    'teacherUuid' => (string) $selectedTeacher->teachers_id,
                    'assignmentMode' => $assignmentMode,
                    'scheduleCount' => count($createdSchedules),
                ],
                'ip_address' => $ipAddress,
            ]);

            if ((int) $selectedTeacher->user_id > 0) {
                $this->repositories->notifications()->create([
                    'notifications_id' => Str::uuid()->toString(),
                    'school_id' => $schoolId,
                    'recipient_user_id' => (int) $selectedTeacher->user_id,
                    'title' => 'Phân công giảng dạy lớp học phần mới',
                    'message' => sprintf(
                        'Bạn vừa được phân công giảng dạy lớp %s (%s) với %d buổi học/tuần.',
                        $courseClass->code,
                        $course->name,
                        count($createdSchedules),
                    ),
                    'notification_type' => 'GENERAL',
                    'reference_type' => 'classes',
                    'reference_id' => (int) $courseClass->id,
                    'is_read' => false,
                    'created_by' => $actorId,
                    'updated_by' => $actorId,
                ]);
            }

            return [
                'class' => $courseClass,
                'schedules' => $createdSchedules,
            ];
        });

        $courseClass = $persisted['class'];
        $this->slotStore->initializeClass(
            classUuid: (string) $courseClass->classes_id,
            availableSlots: (int) $courseClass->max_students,
            enrolledStudentUuids: [],
        );

        app(ClassChatSyncService::class)->ensureClassGroupConversation(
            schoolId: $schoolId,
            classId: (int) $courseClass->id,
            className: (string) ($courseClass->name ?: $courseClass->code),
            teacherUserId: $selectedTeacher->user_id,
        );

        return $this->mapToResponseDto(
            courseClass: $courseClass,
            semester: $semester,
            course: $course,
            teacher: $selectedTeacher,
            assignmentMode: $assignmentMode,
            assignedPeriods: $assignedPeriods,
            score: $selectedScore,
            createdSchedules: $persisted['schedules'],
        );
    }

    /**
     * @param  list<array{model: Schedule, room: Room}>  $createdSchedules
     */
    private function mapToResponseDto(
        CourseClass $courseClass,
        Semester $semester,
        Course $course,
        Teacher $teacher,
        string $assignmentMode,
        int $assignedPeriods,
        ?float $score,
        array $createdSchedules,
    ): CreatedClassResponseDto {
        $scheduleItems = array_map(static function (array $entry): ClassScheduleItemDto {
            $schedule = $entry['model'];
            $room = $entry['room'];

            return new ClassScheduleItemDto(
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
        }, $createdSchedules);

        $teacherUser = $teacher->user;

        return new CreatedClassResponseDto(
            id: (string) $courseClass->classes_id,
            code: (string) $courseClass->code,
            name: $courseClass->name,
            status: (string) $courseClass->status,
            maxStudents: (int) $courseClass->max_students,
            notes: $courseClass->notes,
            semester: new SemesterSummaryDto(
                id: (string) $semester->semesters_id,
                code: (string) $semester->code,
                name: (string) $semester->name,
            ),
            course: new CourseSummaryDto(
                id: (string) $course->courses_id,
                code: (string) $course->code,
                name: (string) $course->name,
                credits: (int) $course->credits,
                totalPeriods: (int) $course->total_periods,
                theoryPeriods: (int) $course->theory_periods,
                practicePeriods: (int) $course->practice_periods,
            ),
            teacher: new AssignedTeacherSummaryDto(
                id: (string) $teacher->teachers_id,
                teacherCode: (string) $teacher->teacher_code,
                fullName: $teacherUser !== null ? (string) $teacherUser->full_name : (string) $teacher->teacher_code,
                assignmentMode: $assignmentMode,
                assignedPeriods: $assignedPeriods,
                score: $score,
            ),
            schedules: $scheduleItems,
            availableSlots: (int) $courseClass->max_students,
            createdAt: $courseClass->created_at->toIso8601String(),
        );
    }
}
