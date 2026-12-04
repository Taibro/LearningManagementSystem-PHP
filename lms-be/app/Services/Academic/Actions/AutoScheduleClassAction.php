<?php

namespace App\Services\Academic\Actions;

use App\DTOs\Academic\CreateClassRequestDto;
use App\Models\Course;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\SchoolBranch;
use App\Models\Semester;
use App\Models\Teacher;
use App\Repositories\Contracts\RepositoryWrapperInterface;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class AutoScheduleClassAction
{
    /**
     * Standard university period timings (periods 1..15).
     *
     * @var array<int, array{start: string, end: string}>
     */
    private const PERIOD_TIMES = [
        1 => ['start' => '07:00:00', 'end' => '07:50:00'],
        2 => ['start' => '07:50:00', 'end' => '08:40:00'],
        3 => ['start' => '08:40:00', 'end' => '09:30:00'],
        4 => ['start' => '09:40:00', 'end' => '10:30:00'],
        5 => ['start' => '10:30:00', 'end' => '11:20:00'],
        6 => ['start' => '11:20:00', 'end' => '12:10:00'],
        7 => ['start' => '12:30:00', 'end' => '13:20:00'],
        8 => ['start' => '13:20:00', 'end' => '14:10:00'],
        9 => ['start' => '14:10:00', 'end' => '15:00:00'],
        10 => ['start' => '15:10:00', 'end' => '16:00:00'],
        11 => ['start' => '16:00:00', 'end' => '16:50:00'],
        12 => ['start' => '16:50:00', 'end' => '17:40:00'],
        13 => ['start' => '18:00:00', 'end' => '18:50:00'],
        14 => ['start' => '18:50:00', 'end' => '19:40:00'],
        15 => ['start' => '19:40:00', 'end' => '20:30:00'],
    ];

    /**
     * Shift period boundaries: Morning (1-6), Afternoon (7-12), Evening (13-15).
     *
     * @var list<array{int, int}>
     */
    private const SHIFT_BOUNDS = [
        [1, 6],
        [7, 12],
        [13, 15],
    ];

    public function __construct(
        private readonly RepositoryWrapperInterface $repositories,
    ) {}

    /**
     * Find a conflict-free schedule plan using CSP / Greedy Best-Fit scoring across ranked teacher candidates.
     *
     * @param  list<array{teacher: Teacher, score: ?float}>  $candidates
     * @return array{
     *     teacher: Teacher,
     *     score: ?float,
     *     schedules: list<array{
     *         room: Room,
     *         day_of_week: int,
     *         start_period: int,
     *         end_period: int,
     *         start_time: string,
     *         end_time: string,
     *         effective_from: string,
     *         effective_to: string,
     *         session_type: string
     *     }>
     * }
     */
    public function planForCandidates(
        int $schoolId,
        Semester $semester,
        Course $course,
        CreateClassRequestDto $dto,
        ?SchoolBranch $preferredBranch,
        array $candidates,
    ): array {
        $effectiveFrom = CarbonImmutable::createFromFormat('Y-m-d', (string) $dto->effectiveFrom)->startOfDay();
        $semesterStart = CarbonImmutable::parse($semester->start_date)->startOfDay();
        $semesterEnd = CarbonImmutable::parse($semester->end_date)->startOfDay();

        if ($effectiveFrom->lt($semesterStart) || $effectiveFrom->gt($semesterEnd)) {
            throw ValidationException::withMessages([
                'effectiveFrom' => ['Ngày bắt đầu học phải nằm trong khoảng thời gian của học kỳ.'],
            ]);
        }

        $tracks = $this->buildTracks($course, $dto, $effectiveFrom, $semesterEnd);
        $maxEffectiveTo = $effectiveFrom;
        foreach ($tracks as $track) {
            if ($track['effective_to'] > $maxEffectiveTo->toDateString()) {
                $maxEffectiveTo = CarbonImmutable::parse($track['effective_to']);
            }
        }

        /** @var array<int, Collection<int, Room>> $trackRooms */
        $trackRooms = [];
        foreach ($tracks as $index => $track) {
            $rooms = $this->repositories->rooms()->findActiveCandidates(
                schoolId: $schoolId,
                minCapacity: $dto->maxStudents,
                roomTypes: $track['room_types'],
                preferredBranchId: $preferredBranch !== null ? (int) $preferredBranch->id : null,
            );

            if ($rooms->isEmpty()) {
                throw ValidationException::withMessages([
                    'autoSchedule' => [sprintf(
                        'Không tìm thấy phòng học (%s) đủ sức chứa %d sinh viên để xếp lịch tự động.',
                        implode('/', $track['room_types']),
                        $dto->maxStudents,
                    )],
                ]);
            }

            $trackRooms[$index] = $rooms;
        }

        $existingSchedules = $this->repositories
            ->schedules()
            ->findActiveOverlappingInSchool($schoolId, $effectiveFrom->toDateString(), $maxEffectiveTo->toDateString());

        [$roomBusy, $teacherBusy] = $this->indexBusyIntervals($existingSchedules);
        $periodBlocks = $this->buildPeriodBlocks($dto->periodsPerSession);

        foreach ($candidates as $candidate) {
            $teacher = $candidate['teacher'];
            $plan = $this->tryScheduleForTeacher(
                teacherId: (int) $teacher->id,
                dto: $dto,
                preferredBranchId: $preferredBranch !== null ? (int) $preferredBranch->id : null,
                tracks: $tracks,
                trackRooms: $trackRooms,
                periodBlocks: $periodBlocks,
                roomBusy: $roomBusy,
                teacherBusy: $teacherBusy,
            );

            if ($plan !== null) {
                return [
                    'teacher' => $teacher,
                    'score' => $candidate['score'],
                    'schedules' => $plan,
                ];
            }
        }

        throw ValidationException::withMessages([
            'autoSchedule' => ['Không thể xếp lịch tự động không trùng cho các giảng viên và phòng học khả dụng.'],
        ]);
    }

    /**
     * @return list<array{
     *     session_type: string,
     *     room_types: list<string>,
     *     periods: int,
     *     effective_from: string,
     *     effective_to: string
     * }>
     */
    private function buildTracks(
        Course $course,
        CreateClassRequestDto $dto,
        CarbonImmutable $effectiveFrom,
        CarbonImmutable $semesterEnd,
    ): array {
        $rawTracks = [];
        $theoryPeriods = (int) $course->theory_periods;
        $practicePeriods = (int) $course->practice_periods;

        if ($theoryPeriods > 0) {
            $rawTracks[] = [
                'session_type' => 'THEORY',
                'room_types' => ['LECTURE', 'HALL'],
                'periods' => $theoryPeriods,
            ];
        }

        if ($practicePeriods > 0) {
            $rawTracks[] = [
                'session_type' => 'PRACTICE',
                'room_types' => ['LAB'],
                'periods' => $practicePeriods,
            ];
        }

        if ($rawTracks === []) {
            $rawTracks[] = [
                'session_type' => 'THEORY',
                'room_types' => ['LECTURE', 'HALL'],
                'periods' => max(1, (int) $course->total_periods),
            ];
        }

        $periodsPerWeek = max(1, $dto->sessionsPerWeek * $dto->periodsPerSession);
        $tracks = [];

        foreach ($rawTracks as $rawTrack) {
            $weeks = max(1, (int) ceil($rawTrack['periods'] / $periodsPerWeek));
            $effectiveTo = $effectiveFrom->addDays(($weeks * 7) - 1);

            if ($effectiveTo->gt($semesterEnd)) {
                throw ValidationException::withMessages([
                    'effectiveFrom' => [sprintf(
                        'Lịch học dự kiến kết thúc vào %s, vượt quá ngày kết thúc học kỳ (%s).',
                        $effectiveTo->toDateString(),
                        $semesterEnd->toDateString(),
                    )],
                ]);
            }

            $tracks[] = [
                'session_type' => $rawTrack['session_type'],
                'room_types' => $rawTrack['room_types'],
                'periods' => $rawTrack['periods'],
                'effective_from' => $effectiveFrom->toDateString(),
                'effective_to' => $effectiveTo->toDateString(),
            ];
        }

        return $tracks;
    }

    /**
     * @param  Collection<int, Schedule>  $existingSchedules
     * @return array{
     *     0: array<int, list<array{day_of_week: int, start_period: int, end_period: int, effective_from: string, effective_to: string}>>,
     *     1: array<int, list<array{day_of_week: int, start_period: int, end_period: int, effective_from: string, effective_to: string}>>
     * }
     */
    private function indexBusyIntervals(Collection $existingSchedules): array
    {
        $roomBusy = [];
        $teacherBusy = [];

        foreach ($existingSchedules as $schedule) {
            $interval = [
                'day_of_week' => (int) $schedule->day_of_week,
                'start_period' => (int) $schedule->start_period,
                'end_period' => (int) $schedule->end_period,
                'effective_from' => CarbonImmutable::parse($schedule->effective_from)->toDateString(),
                'effective_to' => CarbonImmutable::parse($schedule->effective_to)->toDateString(),
            ];

            $roomBusy[(int) $schedule->room_id][] = $interval;

            $courseClass = $schedule->class;

            $teacherIds = [(int) $courseClass->teacher_id];
            /** @var Collection<int, Teacher> $coTeachers */
            $coTeachers = $courseClass->teachers;
            foreach ($coTeachers as $coTeacher) {
                $teacherIds[] = (int) $coTeacher->id;
            }

            foreach (array_unique($teacherIds) as $teacherId) {
                if ($teacherId > 0) {
                    $teacherBusy[$teacherId][] = $interval;
                }
            }
        }

        return [$roomBusy, $teacherBusy];
    }

    /**
     * @return list<array{start_period: int, end_period: int, start_time: string, end_time: string}>
     */
    private function buildPeriodBlocks(int $periodsPerSession): array
    {
        $blocks = [];

        foreach (self::SHIFT_BOUNDS as [$shiftStart, $shiftEnd]) {
            for ($start = $shiftStart; ($start + $periodsPerSession - 1) <= $shiftEnd; $start += $periodsPerSession) {
                $end = $start + $periodsPerSession - 1;
                $blocks[] = [
                    'start_period' => $start,
                    'end_period' => $end,
                    'start_time' => self::PERIOD_TIMES[$start]['start'],
                    'end_time' => self::PERIOD_TIMES[$end]['end'],
                ];
            }
        }

        return $blocks;
    }

    /**
     * @param  list<array{session_type: string, room_types: list<string>, periods: int, effective_from: string, effective_to: string}>  $tracks
     * @param  array<int, Collection<int, Room>>  $trackRooms
     * @param  list<array{start_period: int, end_period: int, start_time: string, end_time: string}>  $periodBlocks
     * @param  array<int, list<array{day_of_week: int, start_period: int, end_period: int, effective_from: string, effective_to: string}>>  $roomBusy
     * @param  array<int, list<array{day_of_week: int, start_period: int, end_period: int, effective_from: string, effective_to: string}>>  $teacherBusy
     * @return list<array{
     *     room: Room,
     *     day_of_week: int,
     *     start_period: int,
     *     end_period: int,
     *     start_time: string,
     *     end_time: string,
     *     effective_from: string,
     *     effective_to: string,
     *     session_type: string
     * }>|null
     */
    private function tryScheduleForTeacher(
        int $teacherId,
        CreateClassRequestDto $dto,
        ?int $preferredBranchId,
        array $tracks,
        array $trackRooms,
        array $periodBlocks,
        array $roomBusy,
        array $teacherBusy,
    ): ?array {
        $chosenSchedules = [];
        /** @var array<int, list<array{day_of_week: int, start_period: int, end_period: int, effective_from: string, effective_to: string}>> $chosenRoomIntervals */
        $chosenRoomIntervals = [];
        /** @var list<array{day_of_week: int, start_period: int, end_period: int, effective_from: string, effective_to: string}> $chosenTeacherIntervals */
        $chosenTeacherIntervals = [];
        $existingTeacherIntervals = $teacherBusy[$teacherId] ?? [];

        foreach ($tracks as $trackIndex => $track) {
            $rooms = $trackRooms[$trackIndex] ?? new Collection;

            for ($session = 0; $session < $dto->sessionsPerWeek; $session++) {
                $bestCandidate = null;
                $bestScore = -INF;

                for ($dayOfWeek = 2; $dayOfWeek <= 7; $dayOfWeek++) {
                    foreach ($periodBlocks as $block) {
                        $candidateInterval = [
                            'day_of_week' => $dayOfWeek,
                            'start_period' => $block['start_period'],
                            'end_period' => $block['end_period'],
                            'effective_from' => $track['effective_from'],
                            'effective_to' => $track['effective_to'],
                        ];

                        if (
                            $this->hasOverlap($candidateInterval, $existingTeacherIntervals)
                            || $this->hasOverlap($candidateInterval, $chosenTeacherIntervals)
                        ) {
                            continue;
                        }

                        foreach ($rooms as $room) {
                            $roomId = (int) $room->id;
                            $roomIntervals = array_merge(
                                $roomBusy[$roomId] ?? [],
                                $chosenRoomIntervals[$roomId] ?? [],
                            );

                            if ($this->hasOverlap($candidateInterval, $roomIntervals)) {
                                continue;
                            }

                            $score = $this->scoreSlot(
                                dayOfWeek: $dayOfWeek,
                                startPeriod: $block['start_period'],
                                room: $room,
                                maxStudents: $dto->maxStudents,
                                preferredBranchId: $preferredBranchId,
                                chosenTeacherIntervals: $chosenTeacherIntervals,
                                existingTeacherIntervals: $existingTeacherIntervals,
                                candidateInterval: $candidateInterval,
                            );

                            if ($score > $bestScore) {
                                $bestScore = $score;
                                $bestCandidate = [
                                    'room' => $room,
                                    'day_of_week' => $dayOfWeek,
                                    'start_period' => $block['start_period'],
                                    'end_period' => $block['end_period'],
                                    'start_time' => $block['start_time'],
                                    'end_time' => $block['end_time'],
                                    'effective_from' => $track['effective_from'],
                                    'effective_to' => $track['effective_to'],
                                    'session_type' => $track['session_type'],
                                    'interval' => $candidateInterval,
                                ];
                            }
                        }
                    }
                }

                if ($bestCandidate === null) {
                    return null;
                }

                $interval = $bestCandidate['interval'];
                unset($bestCandidate['interval']);

                $chosenSchedules[] = $bestCandidate;
                $chosenRoomIntervals[(int) $bestCandidate['room']->id][] = $interval;
                $chosenTeacherIntervals[] = $interval;
            }
        }

        return $chosenSchedules;
    }

    /**
     * @param  array{day_of_week: int, start_period: int, end_period: int, effective_from: string, effective_to: string}  $candidate
     * @param  list<array{day_of_week: int, start_period: int, end_period: int, effective_from: string, effective_to: string}>  $intervals
     */
    private function hasOverlap(array $candidate, array $intervals): bool
    {
        foreach ($intervals as $existing) {
            if ($existing['day_of_week'] !== $candidate['day_of_week']) {
                continue;
            }

            if ($candidate['effective_from'] > $existing['effective_to'] || $candidate['effective_to'] < $existing['effective_from']) {
                continue;
            }

            if ($candidate['start_period'] <= $existing['end_period'] && $candidate['end_period'] >= $existing['start_period']) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<array{day_of_week: int, start_period: int, end_period: int, effective_from: string, effective_to: string}>  $chosenTeacherIntervals
     * @param  list<array{day_of_week: int, start_period: int, end_period: int, effective_from: string, effective_to: string}>  $existingTeacherIntervals
     * @param  array{day_of_week: int, start_period: int, end_period: int, effective_from: string, effective_to: string}  $candidateInterval
     */
    private function scoreSlot(
        int $dayOfWeek,
        int $startPeriod,
        Room $room,
        int $maxStudents,
        ?int $preferredBranchId,
        array $chosenTeacherIntervals,
        array $existingTeacherIntervals,
        array $candidateInterval,
    ): float {
        $score = 100.0;
        $score += $startPeriod <= 12 ? 20.0 : -30.0;

        if ($preferredBranchId !== null && (int) $room->branch_id === $preferredBranchId) {
            $score += 25.0;
        }

        $excessCapacity = max(0, (int) $room->capacity - $maxStudents);
        $score -= min(20.0, $excessCapacity / 5.0);

        $sameDayForClass = false;
        foreach ($chosenTeacherIntervals as $chosen) {
            if ($chosen['day_of_week'] === $dayOfWeek) {
                $sameDayForClass = true;
                break;
            }
        }
        if ($sameDayForClass) {
            $score -= 40.0;
        }

        $teacherShiftsOnDay = [];
        foreach (array_merge($existingTeacherIntervals, $chosenTeacherIntervals) as $interval) {
            if ($interval['day_of_week'] !== $dayOfWeek) {
                continue;
            }
            if ($candidateInterval['effective_from'] > $interval['effective_to'] || $candidateInterval['effective_to'] < $interval['effective_from']) {
                continue;
            }

            $teacherShiftsOnDay[$this->resolveShiftIndex($interval['start_period'])] = true;
        }

        if (count($teacherShiftsOnDay) >= 2) {
            $score -= 50.0;
        }

        $score -= ($dayOfWeek - 2) * 0.5;

        return $score;
    }

    private function resolveShiftIndex(int $startPeriod): int
    {
        if ($startPeriod <= 6) {
            return 1;
        }
        if ($startPeriod <= 12) {
            return 2;
        }

        return 3;
    }
}
