<?php

namespace App\Repositories\Eloquent;

use App\Models\AttendanceRecord;
use App\Repositories\Contracts\AttendanceRecordRepositoryInterface;

/**
 * @extends BaseRepository<AttendanceRecord>
 */
class AttendanceRecordRepository extends BaseRepository implements AttendanceRecordRepositoryInterface
{
    public function __construct(AttendanceRecord $model)
    {
        parent::__construct($model);
    }

    public function findByScheduleStudentDate(
        int $schoolId,
        int $scheduleId,
        int $studentId,
        string $attendanceDate,
    ): ?AttendanceRecord {
        return $this->query()
            ->where('school_id', $schoolId)
            ->where('schedule_id', $scheduleId)
            ->where('student_id', $studentId)
            ->whereDate('attendance_date', $attendanceDate)
            ->first();
    }
}
