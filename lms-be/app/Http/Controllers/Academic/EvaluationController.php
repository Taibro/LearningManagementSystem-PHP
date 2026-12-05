<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\CourseClass;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeacherEvaluation;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use OpenApi\Attributes as OA;

#[OA\Tag(name: 'Evaluations', description: 'API endpoints for course and lecturer evaluations')]
final class EvaluationController extends Controller
{
    #[OA\Get(path: self::API_PREFIX . '/evaluations', operationId: 'listEvaluations', tags: ['Evaluations'], summary: 'List classes available for student evaluation', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 200, description: 'Evaluations retrieved')])]
    public function index(Request $request): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $schoolId = (int) ($actor->getAttribute('jwt_school_id') ?? $actor->school_id);
        $student = Student::query()->where('school_id', $schoolId)->where('user_id', $actor->id)->first();
        abort_if($student === null, 404, 'Không tìm thấy hồ sơ sinh viên.');

        $enrollments = Enrollment::query()
            ->with(['class.course', 'class.teacher.user'])
            ->where('school_id', $schoolId)
            ->where('student_id', $student->id)
            ->where('status', 'ENROLLED')
            ->get();

        $evaluatedClassIds = TeacherEvaluation::query()
            ->where('school_id', $schoolId)
            ->where('student_id', $student->id)
            ->pluck('class_id')
            ->flip()
            ->all();

        $items = $enrollments->map(fn (Enrollment $e): array => [
            'classId' => $e->class->classes_id,
            'classCode' => $e->class->code,
            'className' => $e->class->name,
            'courseName' => $e->class->course->name,
            'teacherName' => $e->class->teacher->user?->full_name,
            'hasEvaluated' => isset($evaluatedClassIds[$e->class_id]),
        ])->all();

        return response()->json(['items' => $items]);
    }

    #[OA\Post(path: self::API_PREFIX . '/evaluations', operationId: 'submitEvaluation', tags: ['Evaluations'], summary: 'Submit a course/lecturer evaluation', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 201, description: 'Evaluation submitted')])]
    public function store(Request $request): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $schoolId = (int) ($actor->getAttribute('jwt_school_id') ?? $actor->school_id);
        $student = Student::query()->where('school_id', $schoolId)->where('user_id', $actor->id)->first();
        abort_if($student === null, 404, 'Không tìm thấy hồ sơ sinh viên.');

        $validated = $request->validate([
            'classId' => ['required', 'string'],
            'criteria1' => ['required', 'integer', 'between:1,5'],
            'criteria2' => ['required', 'integer', 'between:1,5'],
            'criteria3' => ['required', 'integer', 'between:1,5'],
            'criteria4' => ['required', 'integer', 'between:1,5'],
            'criteria5' => ['required', 'integer', 'between:1,5'],
            'comments' => ['nullable', 'string', 'max:2000'],
        ]);

        $classParam = (string) $validated['classId'];
        $courseClass = CourseClass::query()
            ->where('school_id', $schoolId)
            ->where(fn ($q) => ctype_digit($classParam) ? $q->where('id', (int) $classParam) : $q->where('classes_id', $classParam))
            ->first();

        abort_if($courseClass === null, 404, 'Không tìm thấy lớp học phần.');

        $enrolled = Enrollment::query()
            ->where('school_id', $schoolId)
            ->where('class_id', $courseClass->id)
            ->where('student_id', $student->id)
            ->where('status', 'ENROLLED')
            ->exists();

        abort_if(! $enrolled, 403, 'Bạn chỉ có thể đánh giá các lớp học phần mình đã đăng ký.');

        $exists = TeacherEvaluation::query()
            ->where('school_id', $schoolId)
            ->where('class_id', $courseClass->id)
            ->where('student_id', $student->id)
            ->exists();

        abort_if($exists, 409, 'Bạn đã gửi đánh giá cho lớp học phần này rồi.');

        $avg = round((
            (int) $validated['criteria1']
            + (int) $validated['criteria2']
            + (int) $validated['criteria3']
            + (int) $validated['criteria4']
            + (int) $validated['criteria5']
        ) / 5, 2);

        $eval = TeacherEvaluation::query()->create([
            'teacher_evaluations_id' => (string) Str::uuid(),
            'school_id' => $schoolId,
            'class_id' => $courseClass->id,
            'student_id' => $student->id,
            'criteria_1' => (int) $validated['criteria1'],
            'criteria_2' => (int) $validated['criteria2'],
            'criteria_3' => (int) $validated['criteria3'],
            'criteria_4' => (int) $validated['criteria4'],
            'criteria_5' => (int) $validated['criteria5'],
            'average_rating' => $avg,
            'comments' => $validated['comments'] ?? null,
        ]);

        return response()->json([
            'id' => $eval->teacher_evaluations_id,
            'averageRating' => $eval->average_rating,
        ], 201);
    }

    #[OA\Get(path: self::API_PREFIX . '/lecturer/evaluations/dashboard', operationId: 'getLecturerEvaluationDashboard', tags: ['Evaluations'], summary: 'Get evaluation dashboard for lecturer', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 200, description: 'Evaluation dashboard retrieved')])]
    public function lecturerDashboard(Request $request): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $schoolId = (int) ($actor->getAttribute('jwt_school_id') ?? $actor->school_id);
        $teacher = Teacher::query()->where('school_id', $schoolId)->where('user_id', $actor->id)->first();
        abort_if($teacher === null, 404, 'Không tìm thấy hồ sơ giảng viên.');

        $classes = CourseClass::query()
            ->with('course')
            ->where('school_id', $schoolId)
            ->where('teacher_id', $teacher->id)
            ->get()
            ->keyBy('id');

        $evaluations = TeacherEvaluation::query()
            ->where('school_id', $schoolId)
            ->whereIn('class_id', $classes->keys()->all())
            ->get();

        $count = $evaluations->count();
        $overallAverage = $count > 0 ? round((float) $evaluations->avg('average_rating'), 2) : 0.0;

        $byClass = $evaluations->groupBy('class_id')->map(function ($group, $cid) use ($classes): array {
            $cls = $classes->get((int) $cid);

            return [
                'classId' => $cls?->classes_id,
                'classCode' => $cls?->code,
                'courseName' => $cls?->course?->name,
                'totalResponses' => $group->count(),
                'averageRating' => round((float) $group->avg('average_rating'), 2),
                'comments' => $group->pluck('comments')->filter()->values()->all(),
            ];
        })->values()->all();

        return response()->json([
            'totalResponses' => $count,
            'overallAverage' => $overallAverage,
            'classes' => $byClass,
        ]);
    }
}
