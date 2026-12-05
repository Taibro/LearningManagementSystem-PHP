<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\CurriculumCourse;
use App\Models\Enrollment;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentSemesterSummary;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

#[OA\Tag(name: 'Student Academic', description: 'API endpoints for student academic overview, grades, conduct, scholarships, achievements, and curriculum')]
final class StudentAcademicController extends Controller
{
    #[OA\Get(path: self::API_PREFIX . '/academic/overview', operationId: 'getStudentAcademicOverview', tags: ['Student Academic'], summary: 'Get student academic overview', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 200, description: 'Overview retrieved')])]
    public function overview(Request $request): JsonResponse
    {
        [$schoolId, $student] = $this->resolveStudent($request);

        $latestSummary = StudentSemesterSummary::query()
            ->where('school_id', $schoolId)
            ->where('student_id', $student->id)
            ->orderByDesc('semester_id')
            ->first();

        $latestSem = $latestSummary !== null
            ? Semester::query()->where('school_id', $schoolId)->find($latestSummary->semester_id)
            : null;

        $totalCreditsEarned = (int) StudentSemesterSummary::query()
            ->where('school_id', $schoolId)
            ->where('student_id', $student->id)
            ->sum('credits_earned');

        $activeEnrolledCount = Enrollment::query()
            ->where('school_id', $schoolId)
            ->where('student_id', $student->id)
            ->where('status', 'ENROLLED')
            ->count();

        return response()->json([
            'studentCode' => $student->student_code,
            'gpa10' => $latestSummary?->gpa_10,
            'gpa4' => $latestSummary?->gpa_4,
            'totalCreditsEarned' => $totalCreditsEarned,
            'activeEnrolledClasses' => $activeEnrolledCount,
            'conductScore' => $latestSummary?->conduct_score,
            'conductRank' => $latestSummary?->conduct_rank,
            'academicRank' => $latestSummary?->academic_rank,
            'latestSemester' => $latestSem !== null ? [
                'id' => $latestSem->semesters_id,
                'code' => $latestSem->code,
                'name' => $latestSem->name,
            ] : null,
        ]);
    }

    #[OA\Get(path: self::API_PREFIX . '/academic/grades', operationId: 'getStudentGrades', tags: ['Student Academic'], summary: 'Get student grades', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 200, description: 'Grades retrieved')])]
    public function grades(Request $request): JsonResponse
    {
        [$schoolId, $student] = $this->resolveStudent($request);

        $semId = null;
        if ($request->filled('semesterId')) {
            $semParam = (string) $request->query('semesterId');
            $semId = Semester::query()
                ->where('school_id', $schoolId)
                ->where(fn ($q) => ctype_digit($semParam) ? $q->where('id', (int) $semParam) : $q->where('semesters_id', $semParam))
                ->value('id');
        }

        $items = Enrollment::query()
            ->with(['class.course', 'class.semester'])
            ->where('school_id', $schoolId)
            ->where('student_id', $student->id)
            ->when($semId !== null, fn ($q) => $q->whereHas('class', fn ($cq) => $cq->where('semester_id', (int) $semId)))
            ->orderByDesc('id')
            ->get()
            ->map(fn (Enrollment $e): array => [
                'enrollmentId' => $e->enrollments_id,
                'classCode' => $e->class->code,
                'courseCode' => $e->class->course->code,
                'courseName' => $e->class->course->name,
                'credits' => $e->class->course->credits,
                'semesterCode' => $e->class->semester->code,
                'attendanceScore' => $e->attendance_score,
                'regularScore1' => $e->regular_score1,
                'regularScore2' => $e->regular_score2,
                'regularScore3' => $e->regular_score3,
                'midtermScore' => $e->midterm_score,
                'finalScore' => $e->final_score,
                'totalScore' => $e->total_score,
                'gradeLetter' => $e->grade_letter,
                'gradePoint4' => $e->grade_point_4,
                'isPassed' => $e->is_passed,
            ])
            ->all();

        $semestersById = Semester::query()->where('school_id', $schoolId)->get()->keyBy('id');

        $summaries = StudentSemesterSummary::query()
            ->where('school_id', $schoolId)
            ->where('student_id', $student->id)
            ->when($semId !== null, fn ($q) => $q->where('semester_id', (int) $semId))
            ->orderByDesc('semester_id')
            ->get()
            ->map(function (StudentSemesterSummary $s) use ($semestersById): array {
                $sem = $semestersById->get($s->semester_id);

                return [
                    'semesterCode' => $sem?->code,
                    'semesterName' => $sem?->name,
                    'gpa10' => $s->gpa_10,
                    'gpa4' => $s->gpa_4,
                    'creditsEarned' => $s->credits_earned,
                    'academicRank' => $s->academic_rank,
                ];
            })
            ->all();

        return response()->json([
            'items' => $items,
            'summaries' => $summaries,
        ]);
    }

    #[OA\Get(path: self::API_PREFIX . '/academic/conduct', operationId: 'getStudentConduct', tags: ['Student Academic'], summary: 'Get student conduct scores', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 200, description: 'Conduct scores retrieved')])]
    public function conduct(Request $request): JsonResponse
    {
        [$schoolId, $student] = $this->resolveStudent($request);
        $semestersById = Semester::query()->where('school_id', $schoolId)->get()->keyBy('id');

        $items = StudentSemesterSummary::query()
            ->where('school_id', $schoolId)
            ->where('student_id', $student->id)
            ->orderByDesc('semester_id')
            ->get()
            ->map(function (StudentSemesterSummary $s) use ($semestersById): array {
                $sem = $semestersById->get($s->semester_id);

                return [
                    'id' => $s->student_semester_summaries_id,
                    'semesterId' => $sem?->semesters_id,
                    'semesterCode' => $sem?->code,
                    'semesterName' => $sem?->name,
                    'conductScore' => $s->conduct_score,
                    'conductRank' => $s->conduct_rank,
                ];
            })
            ->all();

        return response()->json(['items' => $items]);
    }

    #[OA\Get(path: self::API_PREFIX . '/academic/scholarships', operationId: 'getStudentScholarships', tags: ['Student Academic'], summary: 'Get student scholarships', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 200, description: 'Scholarships retrieved')])]
    public function scholarships(Request $request): JsonResponse
    {
        [$schoolId, $student] = $this->resolveStudent($request);
        $semestersById = Semester::query()->where('school_id', $schoolId)->get()->keyBy('id');

        $items = StudentSemesterSummary::query()
            ->where('school_id', $schoolId)
            ->where('student_id', $student->id)
            ->where('is_eligible_scholarship', true)
            ->orderByDesc('semester_id')
            ->get()
            ->map(function (StudentSemesterSummary $s) use ($semestersById): array {
                $sem = $semestersById->get($s->semester_id);

                return [
                    'id' => $s->student_semester_summaries_id,
                    'semesterCode' => $sem?->code,
                    'semesterName' => $sem?->name,
                    'scholarshipType' => $s->scholarship_type,
                    'scholarshipAmount' => $s->scholarship_amount,
                    'gpa4' => $s->gpa_4,
                    'conductScore' => $s->conduct_score,
                ];
            })
            ->all();

        return response()->json(['items' => $items]);
    }

    #[OA\Get(path: self::API_PREFIX . '/academic/achievements', operationId: 'getStudentAchievements', tags: ['Student Academic'], summary: 'Get student achievements', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 200, description: 'Achievements retrieved')])]
    public function achievements(Request $request): JsonResponse
    {
        [$schoolId, $student] = $this->resolveStudent($request);
        $semestersById = Semester::query()->where('school_id', $schoolId)->get()->keyBy('id');

        $items = StudentSemesterSummary::query()
            ->where('school_id', $schoolId)
            ->where('student_id', $student->id)
            ->orderByDesc('semester_id')
            ->get()
            ->map(function (StudentSemesterSummary $s) use ($semestersById): array {
                $sem = $semestersById->get($s->semester_id);

                return [
                    'id' => $s->student_semester_summaries_id,
                    'semesterCode' => $sem?->code,
                    'semesterName' => $sem?->name,
                    'academicRank' => $s->academic_rank,
                    'conductRank' => $s->conduct_rank,
                    'gpa10' => $s->gpa_10,
                    'gpa4' => $s->gpa_4,
                    'creditsEarned' => $s->credits_earned,
                    'isEligibleScholarship' => $s->is_eligible_scholarship,
                    'scholarshipType' => $s->scholarship_type,
                ];
            })
            ->all();

        return response()->json(['items' => $items]);
    }

    #[OA\Get(path: self::API_PREFIX . '/academic/curriculum', operationId: 'getStudentCurriculum', tags: ['Student Academic'], summary: 'Get student curriculum', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 200, description: 'Curriculum retrieved')])]
    public function curriculum(Request $request): JsonResponse
    {
        [$schoolId, $student] = $this->resolveStudent($request);

        $enrollments = Enrollment::query()
            ->with('class')
            ->where('school_id', $schoolId)
            ->where('student_id', $student->id)
            ->get();

        $passedCourseIds = [];
        $inProgressCourseIds = [];
        foreach ($enrollments as $e) {
            if ($e->is_passed === true) {
                $passedCourseIds[(int) $e->class->course_id] = true;
            } elseif ($e->status === 'ENROLLED') {
                $inProgressCourseIds[(int) $e->class->course_id] = true;
            }
        }

        $query = CurriculumCourse::query()
            ->with('course')
            ->where('school_id', $schoolId)
            ->orderBy('semester_number')
            ->orderBy('id');

        if ($student->department_id !== null) {
            $query->where('department_id', $student->department_id);
        }

        $items = $query->get()->map(function (CurriculumCourse $cc) use ($passedCourseIds, $inProgressCourseIds): array {
            $status = 'NOT_STARTED';
            if (isset($passedCourseIds[$cc->course_id])) {
                $status = 'PASSED';
            } elseif (isset($inProgressCourseIds[$cc->course_id])) {
                $status = 'IN_PROGRESS';
            }

            return [
                'id' => $cc->curriculum_courses_id,
                'semesterNumber' => $cc->semester_number,
                'isMandatory' => $cc->is_mandatory,
                'electiveGroup' => $cc->elective_group,
                'course' => [
                    'id' => $cc->course->courses_id,
                    'code' => $cc->course->code,
                    'name' => $cc->course->name,
                    'credits' => $cc->course->credits,
                ],
                'completionStatus' => $status,
            ];
        })->all();

        return response()->json(['items' => $items]);
    }

    /**
     * @return array{0: int, 1: Student}
     */
    private function resolveStudent(Request $request): array
    {
        /** @var User $actor */
        $actor = $request->user();
        $schoolId = (int) ($actor->getAttribute('jwt_school_id') ?? $actor->school_id);
        $student = Student::query()->where('school_id', $schoolId)->where('user_id', $actor->id)->first();
        abort_if($student === null, 404, 'Không tìm thấy hồ sơ sinh viên.');

        return [$schoolId, $student];
    }
}
