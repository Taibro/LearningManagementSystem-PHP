<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Jobs\SendNotificationJob;
use App\Models\CourseClass;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use OpenApi\Attributes as OA;

#[OA\Tag(name: 'Class Grades', description: 'API endpoints for class gradebook management')]
final class ClassGradeController extends Controller
{
    #[OA\Get(path: self::API_PREFIX . '/classes/{classId}/grades', operationId: 'listClassGrades', tags: ['Class Grades'], summary: 'Get grades for a class', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')), new OA\Parameter(name: 'classId', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Class grades retrieved')])]
    public function index(Request $request, string $version, string $classId): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $schoolId = (int) ($actor->getAttribute('jwt_school_id') ?? $actor->school_id);

        $courseClass = $this->resolveAuthorizedClass($classId, $schoolId, $actor, allowAdmin: true);

        $items = Enrollment::query()
            ->with('student.user')
            ->where('school_id', $schoolId)
            ->where('class_id', $courseClass->id)
            ->where('status', 'ENROLLED')
            ->get()
            ->map(fn (Enrollment $e): array => [
                'enrollmentId' => $e->enrollments_id,
                'studentId' => $e->student->students_id,
                'numericStudentId' => $e->student->id,
                'studentCode' => $e->student->student_code,
                'fullName' => $e->student->user?->full_name,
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

        return response()->json([
            'classId' => $courseClass->classes_id,
            'classStatus' => $courseClass->status,
            'items' => $items,
        ]);
    }

    #[OA\Put(path: self::API_PREFIX . '/classes/{classId}/grades', operationId: 'bulkUpdateClassGrades', tags: ['Class Grades'], summary: 'Bulk update grades for a class', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')), new OA\Parameter(name: 'classId', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Class grades updated')])]
    public function bulkUpdate(Request $request, string $version, string $classId): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $schoolId = (int) ($actor->getAttribute('jwt_school_id') ?? $actor->school_id);

        $courseClass = $this->resolveAuthorizedClass($classId, $schoolId, $actor, allowAdmin: false);
        abort_if($courseClass->status === 'COMPLETED', 409, 'Bảng điểm lớp này đã được khóa.');

        $validated = $request->validate([
            'grades' => ['required', 'array', 'min:1'],
            'grades.*.studentId' => ['required'],
            'grades.*.attendanceScore' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'grades.*.regularScore1' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'grades.*.regularScore2' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'grades.*.regularScore3' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'grades.*.midtermScore' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'grades.*.finalScore' => ['nullable', 'numeric', 'min:0', 'max:10'],
        ]);

        $enrollments = Enrollment::query()
            ->with('student')
            ->where('school_id', $schoolId)
            ->where('class_id', $courseClass->id)
            ->where('status', 'ENROLLED')
            ->get();

        $byStudentKey = [];
        foreach ($enrollments as $e) {
            $byStudentKey[(string) $e->student->id] = $e;
            $byStudentKey[$e->student->students_id] = $e;
        }

        $updatedCount = 0;

        DB::transaction(function () use ($validated, $byStudentKey, $actor, &$updatedCount): void {
            foreach ($validated['grades'] as $row) {
                $enrollment = $byStudentKey[(string) $row['studentId']] ?? null;
                if ($enrollment === null) {
                    continue;
                }

                $att = array_key_exists('attendanceScore', $row) ? $row['attendanceScore'] : $enrollment->attendance_score;
                $reg1 = array_key_exists('regularScore1', $row) ? $row['regularScore1'] : $enrollment->regular_score1;
                $reg2 = array_key_exists('regularScore2', $row) ? $row['regularScore2'] : $enrollment->regular_score2;
                $reg3 = array_key_exists('regularScore3', $row) ? $row['regularScore3'] : $enrollment->regular_score3;
                $mid = array_key_exists('midtermScore', $row) ? $row['midtermScore'] : $enrollment->midterm_score;
                $fin = array_key_exists('finalScore', $row) ? $row['finalScore'] : $enrollment->final_score;

                $regValues = array_values(array_filter([$reg1, $reg2, $reg3], fn ($v): bool => $v !== null));
                $regAvg = $regValues !== [] ? array_sum($regValues) / count($regValues) : 0.0;

                $total = null;
                $letter = null;
                $gpa4 = null;
                $passed = null;

                if ($fin !== null) {
                    $total = round(
                        0.1 * (float) ($att ?? 0)
                        + 0.2 * $regAvg
                        + 0.2 * (float) ($mid ?? 0)
                        + 0.5 * (float) $fin,
                        2
                    );
                    [$letter, $gpa4, $passed] = $this->mapGradeScale($total);
                }

                $enrollment->update([
                    'attendance_score' => $att,
                    'regular_score1' => $reg1,
                    'regular_score2' => $reg2,
                    'regular_score3' => $reg3,
                    'midterm_score' => $mid,
                    'final_score' => $fin,
                    'total_score' => $total,
                    'grade_letter' => $letter,
                    'grade_point_4' => $gpa4,
                    'is_passed' => $passed,
                    'updated_by' => $actor->id,
                ]);
                $updatedCount++;
            }
        });

        return response()->json([
            'classId' => $courseClass->classes_id,
            'updatedCount' => $updatedCount,
        ]);
    }

    #[OA\Post(path: self::API_PREFIX . '/classes/{classId}/grades/lock', operationId: 'lockClassGrades', tags: ['Class Grades'], summary: 'Lock grades for a class', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')), new OA\Parameter(name: 'classId', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Class grades locked')])]
    public function lock(Request $request, string $version, string $classId): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $schoolId = (int) ($actor->getAttribute('jwt_school_id') ?? $actor->school_id);

        $courseClass = $this->resolveAuthorizedClass($classId, $schoolId, $actor, allowAdmin: false);
        abort_if($courseClass->status === 'COMPLETED', 409, 'Bảng điểm lớp này đã được khóa trước đó.');

        $courseClass->update([
            'status' => 'COMPLETED',
            'updated_by' => $actor->id,
        ]);

        $studentIds = Enrollment::query()
            ->where('school_id', $schoolId)
            ->where('class_id', $courseClass->id)
            ->where('status', 'ENROLLED')
            ->pluck('student_id')
            ->all();

        $userIds = Student::query()
            ->where('school_id', $schoolId)
            ->whereIn('id', $studentIds)
            ->pluck('user_id')
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->values()
            ->all();

        if ($userIds !== []) {
            SendNotificationJob::dispatch(
                schoolId: $schoolId,
                recipientUserIds: $userIds,
                title: "Đã công bố điểm lớp {$courseClass->code}",
                message: "Giảng viên đã hoàn tất và khóa bảng điểm lớp {$courseClass->code}. Bạn có thể xem kết quả học tập ngay.",
                type: 'GENERAL',
                referenceType: 'CLASS_GRADES',
                referenceId: $courseClass->id,
            );
        }

        return response()->json([
            'classId' => $courseClass->classes_id,
            'status' => 'COMPLETED',
        ]);
    }

    private function resolveAuthorizedClass(string $classParam, int $schoolId, User $actor, bool $allowAdmin): CourseClass
    {
        $courseClass = CourseClass::query()
            ->where('school_id', $schoolId)
            ->where(fn ($q) => ctype_digit($classParam) ? $q->where('id', (int) $classParam) : $q->where('classes_id', $classParam))
            ->first();

        abort_if($courseClass === null, 404, 'Không tìm thấy lớp học phần.');

        $role = strtoupper((string) ($actor->getAttribute('jwt_role') ?: ''));
        if ($role === 'SCHOOL_ADMIN' && $allowAdmin) {
            return $courseClass;
        }

        $teacherId = Teacher::query()->where('school_id', $schoolId)->where('user_id', $actor->id)->value('id');
        abort_if($teacherId === null || (int) $courseClass->teacher_id !== (int) $teacherId, 403, 'Bạn không giảng dạy lớp học phần này.');

        return $courseClass;
    }

    /**
     * @return array{0: string, 1: float, 2: bool}
     */
    private function mapGradeScale(float $total): array
    {
        return match (true) {
            $total >= 8.5 => ['A', 4.0, true],
            $total >= 8.0 => ['B+', 3.5, true],
            $total >= 7.0 => ['B', 3.0, true],
            $total >= 6.5 => ['C+', 2.5, true],
            $total >= 5.5 => ['C', 2.0, true],
            $total >= 5.0 => ['D+', 1.5, true],
            $total >= 4.0 => ['D', 1.0, true],
            default => ['F', 0.0, false],
        };
    }
}
