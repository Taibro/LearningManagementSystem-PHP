<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\CourseClass;
use App\Models\Enrollment;
use App\Models\Schedule;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use OpenApi\Attributes as OA;

final class AttendanceManagementController extends Controller
{
    #[OA\Get(path: self::API_PREFIX . '/attendance/schedules/{scheduleId}/records', operationId: 'getAttendanceRecords', tags: ['Attendance'], summary: 'Get attendance records for a schedule session', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')), new OA\Parameter(name: 'scheduleId', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Attendance records retrieved')])]
    public function records(Request $request, string $version, string $scheduleId): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $schoolId = (int) ($actor->getAttribute('jwt_school_id') ?? $actor->school_id);
        $date = $request->filled('date')
            ? Carbon::parse((string) $request->query('date'))->toDateString()
            : Carbon::now()->toDateString();

        $schedule = $this->resolveAuthorizedSchedule($scheduleId, $schoolId, $actor);

        $enrollments = Enrollment::query()
            ->with('student.user')
            ->where('school_id', $schoolId)
            ->where('class_id', $schedule->class_id)
            ->where('status', 'ENROLLED')
            ->get();

        $recordsByStudent = AttendanceRecord::query()
            ->where('school_id', $schoolId)
            ->where('schedule_id', $schedule->id)
            ->whereDate('attendance_date', $date)
            ->get()
            ->keyBy('student_id');

        $items = $enrollments->map(function (Enrollment $e) use ($recordsByStudent): array {
            $rec = $recordsByStudent->get($e->student_id);

            return [
                'studentId' => $e->student->students_id,
                'numericStudentId' => $e->student->id,
                'studentCode' => $e->student->student_code,
                'fullName' => $e->student->user?->full_name,
                'status' => $rec !== null ? $rec->status : 'UNRECORDED',
                'note' => $rec?->note,
            ];
        })->all();

        return response()->json([
            'scheduleId' => $schedule->schedules_id,
            'date' => $date,
            'items' => $items,
        ]);
    }

    #[OA\Put(path: self::API_PREFIX . '/attendance/schedules/{scheduleId}/records/bulk', operationId: 'bulkUpsertAttendanceRecords', tags: ['Attendance'], summary: 'Bulk update attendance records for a schedule session', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1')), new OA\Parameter(name: 'scheduleId', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Attendance records updated')])]
    public function bulkUpsert(Request $request, string $version, string $scheduleId): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $schoolId = (int) ($actor->getAttribute('jwt_school_id') ?? $actor->school_id);

        $validated = $request->validate([
            'attendanceDate' => ['required', 'date'],
            'records' => ['required', 'array', 'min:1'],
            'records.*.studentId' => ['required'],
            'records.*.status' => ['required', 'string', 'in:PRESENT,LATE,ABSENT,EXCUSED'],
            'records.*.note' => ['nullable', 'string', 'max:255'],
        ]);

        $schedule = $this->resolveAuthorizedSchedule($scheduleId, $schoolId, $actor);
        $date = Carbon::parse((string) $validated['attendanceDate'])->toDateString();

        $enrolledStudents = Student::query()
            ->where('school_id', $schoolId)
            ->whereIn('id', Enrollment::query()
                ->where('school_id', $schoolId)
                ->where('class_id', $schedule->class_id)
                ->where('status', 'ENROLLED')
                ->pluck('student_id'))
            ->get(['id', 'students_id']);

        $studentIdMap = [];
        foreach ($enrolledStudents as $st) {
            $studentIdMap[(string) $st->id] = $st->id;
            $studentIdMap[$st->students_id] = $st->id;
        }

        $updatedCount = 0;

        DB::transaction(function () use ($validated, $studentIdMap, $schoolId, $schedule, $date, $actor, &$updatedCount): void {
            foreach ($validated['records'] as $row) {
                $key = (string) $row['studentId'];
                $studentId = $studentIdMap[$key] ?? null;
                if ($studentId === null) {
                    continue;
                }

                $existing = AttendanceRecord::query()
                    ->where('school_id', $schoolId)
                    ->where('schedule_id', $schedule->id)
                    ->where('student_id', $studentId)
                    ->whereDate('attendance_date', $date)
                    ->first();

                if ($existing !== null) {
                    $existing->update([
                        'status' => $row['status'],
                        'note' => $row['note'] ?? null,
                        'recorded_by' => $actor->id,
                        'updated_by' => $actor->id,
                    ]);
                } else {
                    AttendanceRecord::query()->create([
                        'attendance_records_id' => (string) Str::uuid(),
                        'school_id' => $schoolId,
                        'schedule_id' => $schedule->id,
                        'student_id' => $studentId,
                        'attendance_date' => $date,
                        'status' => $row['status'],
                        'note' => $row['note'] ?? null,
                        'recorded_by' => $actor->id,
                        'created_by' => $actor->id,
                        'updated_by' => $actor->id,
                    ]);
                }

                $updatedCount++;
            }
        });

        return response()->json([
            'scheduleId' => $schedule->schedules_id,
            'date' => $date,
            'updatedCount' => $updatedCount,
        ]);
    }

    #[OA\Get(path: self::API_PREFIX . '/attendance/summary', operationId: 'getAttendanceSummary', tags: ['Attendance'], summary: 'Get student attendance summary', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'version', in: 'path', required: true, schema: new OA\Schema(type: 'string', default: 'v1'))], responses: [new OA\Response(response: 200, description: 'Attendance summary retrieved')])]
    public function summary(Request $request): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $schoolId = (int) ($actor->getAttribute('jwt_school_id') ?? $actor->school_id);
        $role = strtoupper((string) ($actor->getAttribute('jwt_role') ?: 'STUDENT'));

        $semId = null;
        if ($request->filled('semesterId')) {
            $semParam = (string) $request->query('semesterId');
            $semId = Semester::query()
                ->where('school_id', $schoolId)
                ->where(fn ($q) => ctype_digit($semParam) ? $q->where('id', (int) $semParam) : $q->where('semesters_id', $semParam))
                ->value('id');
        }

        if ($role === 'STUDENT') {
            $student = Student::query()->where('school_id', $schoolId)->where('user_id', $actor->id)->first();
            abort_if($student === null, 404, 'Không tìm thấy hồ sơ sinh viên.');

            $enrollments = Enrollment::query()
                ->with('class.course')
                ->where('school_id', $schoolId)
                ->where('student_id', $student->id)
                ->where('status', 'ENROLLED')
                ->when($semId !== null, fn ($q) => $q->whereHas('class', fn ($cq) => $cq->where('semester_id', (int) $semId)))
                ->get();

            $classIds = $enrollments->pluck('class_id')->all();
            $scheduleToClass = Schedule::query()
                ->where('school_id', $schoolId)
                ->whereIn('class_id', $classIds)
                ->pluck('class_id', 'id')
                ->all();

            $records = AttendanceRecord::query()
                ->where('school_id', $schoolId)
                ->where('student_id', $student->id)
                ->whereIn('schedule_id', array_keys($scheduleToClass))
                ->get();

            $statsByClass = [];
            foreach ($records as $r) {
                $cid = (int) ($scheduleToClass[$r->schedule_id] ?? 0);
                if (! isset($statsByClass[$cid])) {
                    $statsByClass[$cid] = ['PRESENT' => 0, 'LATE' => 0, 'EXCUSED' => 0, 'ABSENT' => 0];
                }
                $st = strtoupper($r->status);
                $statsByClass[$cid][$st] = ($statsByClass[$cid][$st] ?? 0) + 1;
            }

            $items = $enrollments->map(function (Enrollment $e) use ($statsByClass): array {
                $counts = $statsByClass[$e->class_id] ?? ['PRESENT' => 0, 'LATE' => 0, 'EXCUSED' => 0, 'ABSENT' => 0];
                $total = array_sum($counts);
                $absenceRate = $total > 0 ? round(($counts['ABSENT'] / $total) * 100, 1) : 0.0;

                return [
                    'classId' => $e->class->classes_id,
                    'classCode' => $e->class->code,
                    'className' => $e->class->name,
                    'courseName' => $e->class->course->name,
                    'present' => $counts['PRESENT'],
                    'late' => $counts['LATE'],
                    'excused' => $counts['EXCUSED'],
                    'absent' => $counts['ABSENT'],
                    'totalRecorded' => $total,
                    'absenceRate' => $absenceRate,
                    'examBanWarning' => $absenceRate > 20.0,
                ];
            })->all();

            return response()->json(['items' => $items]);
        }

        $teacherId = Teacher::query()->where('school_id', $schoolId)->where('user_id', $actor->id)->value('id');
        if ($teacherId === null) {
            return response()->json(['items' => []]);
        }

        $classes = CourseClass::query()
            ->with('course')
            ->where('school_id', $schoolId)
            ->where('teacher_id', (int) $teacherId)
            ->when($semId !== null, fn ($q) => $q->where('semester_id', (int) $semId))
            ->get();

        $scheduleToClass = Schedule::query()
            ->where('school_id', $schoolId)
            ->whereIn('class_id', $classes->pluck('id')->all())
            ->pluck('class_id', 'id')
            ->all();

        $records = AttendanceRecord::query()
            ->where('school_id', $schoolId)
            ->whereIn('schedule_id', array_keys($scheduleToClass))
            ->get();

        $statsByClass = [];
        foreach ($records as $r) {
            $cid = (int) ($scheduleToClass[$r->schedule_id] ?? 0);
            if (! isset($statsByClass[$cid])) {
                $statsByClass[$cid] = ['PRESENT' => 0, 'LATE' => 0, 'EXCUSED' => 0, 'ABSENT' => 0];
            }
            $st = strtoupper($r->status);
            $statsByClass[$cid][$st] = ($statsByClass[$cid][$st] ?? 0) + 1;
        }

        $items = $classes->map(function (CourseClass $c) use ($statsByClass): array {
            $counts = $statsByClass[$c->id] ?? ['PRESENT' => 0, 'LATE' => 0, 'EXCUSED' => 0, 'ABSENT' => 0];
            $total = array_sum($counts);

            return [
                'classId' => $c->classes_id,
                'classCode' => $c->code,
                'className' => $c->name,
                'courseName' => $c->course->name,
                'present' => $counts['PRESENT'],
                'late' => $counts['LATE'],
                'excused' => $counts['EXCUSED'],
                'absent' => $counts['ABSENT'],
                'totalRecorded' => $total,
            ];
        })->all();

        return response()->json(['items' => $items]);
    }

    private function resolveAuthorizedSchedule(string $scheduleParam, int $schoolId, User $actor): Schedule
    {
        $query = Schedule::query()->with('class')->where('school_id', $schoolId);
        if (ctype_digit($scheduleParam)) {
            $query->where('id', (int) $scheduleParam);
        } elseif (Str::isUuid($scheduleParam)) {
            $query->where('schedules_id', $scheduleParam);
        } else {
            abort(404, 'Không tìm thấy lịch học.');
        }

        $schedule = $query->first();
        abort_if($schedule === null, 404, 'Không tìm thấy lịch học.');

        $role = strtoupper((string) ($actor->getAttribute('jwt_role') ?: ''));
        if ($role === 'LECTURER') {
            $teacherId = Teacher::query()->where('school_id', $schoolId)->where('user_id', $actor->id)->value('id');
            abort_if($teacherId === null || (int) $schedule->class->teacher_id !== (int) $teacherId, 403, 'Bạn không giảng dạy lớp học phần này.');
        }

        return $schedule;
    }
}
