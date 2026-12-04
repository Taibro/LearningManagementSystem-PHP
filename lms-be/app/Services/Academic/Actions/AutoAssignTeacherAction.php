<?php

namespace App\Services\Academic\Actions;

use App\Models\Course;
use App\Models\Semester;
use App\Models\Teacher;
use App\Repositories\Contracts\RepositoryWrapperInterface;
use Illuminate\Validation\ValidationException;

class AutoAssignTeacherAction
{
    public const MAX_SEMESTER_PERIODS = 270;

    public function __construct(
        private readonly RepositoryWrapperInterface $repositories,
    ) {}

    /**
     * Rank eligible active teachers for a course using Weighted Min-Load Greedy scoring.
     *
     * @return list<array{teacher: Teacher, score: float, currentLoad: int}>
     */
    public function rankCandidates(int $schoolId, Semester $semester, Course $course): array
    {
        $candidates = $this->repositories
            ->teachers()
            ->findActiveCandidatesInSchool($schoolId, $course->department_id !== null ? (int) $course->department_id : null);

        if ($candidates->isEmpty()) {
            throw ValidationException::withMessages([
                'teacherId' => ['Không tìm thấy giảng viên đang hoạt động phù hợp với môn học này.'],
            ]);
        }

        $teacherIds = $candidates
            ->map(static fn (Teacher $teacher): int => (int) $teacher->id)
            ->values()
            ->all();

        $semesterLoads = $this->repositories
            ->classTeachers()
            ->getSemesterAssignedPeriodsByTeachers($schoolId, (int) $semester->id, $teacherIds);

        $taughtTeacherIds = $this->repositories
            ->courseClasses()
            ->getTeacherIdsWhoTaughtCourse($schoolId, (int) $course->id, $teacherIds);

        $courseTokens = $this->tokenize(implode(' ', array_filter([
            (string) $course->code,
            (string) $course->name,
            (string) ($course->description ?? ''),
        ])));

        $coursePeriods = max(0, (int) $course->total_periods);
        $ranked = [];

        foreach ($candidates as $teacher) {
            $teacherId = (int) $teacher->id;
            $currentLoad = $semesterLoads[$teacherId] ?? 0;

            if (($currentLoad + $coursePeriods) > self::MAX_SEMESTER_PERIODS) {
                continue;
            }

            $specMatch = $this->computeSpecializationMatch($teacher, $courseTokens);
            $historyMatch = in_array($teacherId, $taughtTeacherIds, true) ? 1.0 : 0.0;
            $loadRatio = min(1.0, max(0.0, $currentLoad / self::MAX_SEMESTER_PERIODS));

            $score = round(
                (0.5 * (1.0 - $loadRatio))
                + (0.3 * $specMatch)
                + (0.2 * $historyMatch),
                4
            );

            $ranked[] = [
                'teacher' => $teacher,
                'score' => $score,
                'currentLoad' => $currentLoad,
            ];
        }

        if ($ranked === []) {
            throw ValidationException::withMessages([
                'teacherId' => ['Tất cả giảng viên thuộc khoa đã vượt giới hạn 270 tiết trong học kỳ này.'],
            ]);
        }

        usort($ranked, static function (array $a, array $b): int {
            $scoreCmp = $b['score'] <=> $a['score'];
            if ($scoreCmp !== 0) {
                return $scoreCmp;
            }

            $loadCmp = $a['currentLoad'] <=> $b['currentLoad'];
            if ($loadCmp !== 0) {
                return $loadCmp;
            }

            return (int) $a['teacher']->id <=> (int) $b['teacher']->id;
        });

        return $ranked;
    }

    /**
     * @param  list<string>  $courseTokens
     */
    private function computeSpecializationMatch(Teacher $teacher, array $courseTokens): float
    {
        if ($courseTokens === []) {
            return 0.0;
        }

        $specialization = trim((string) ($teacher->specialization ?? ''));
        if ($specialization === '') {
            return 0.0;
        }

        $teacherTokens = $this->tokenize($specialization);
        if ($teacherTokens === []) {
            return 0.0;
        }

        return array_intersect($teacherTokens, $courseTokens) !== [] ? 1.0 : 0.0;
    }

    /**
     * @return list<string>
     */
    private function tokenize(string $text): array
    {
        $normalized = mb_strtolower(trim($text), 'UTF-8');
        if ($normalized === '') {
            return [];
        }

        $parts = preg_split('/[^\p{L}\p{N}]+/u', $normalized) ?: [];

        $tokens = array_values(array_filter(
            array_unique($parts),
            static fn (string $token): bool => mb_strlen($token, 'UTF-8') >= 2,
        ));

        return $tokens;
    }
}
