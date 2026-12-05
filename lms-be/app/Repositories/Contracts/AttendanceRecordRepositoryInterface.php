<?php

namespace App\Repositories\Contracts;

use App\Models\AttendanceRecord;

/**
 * @extends BaseRepositoryInterface<AttendanceRecord>
 */
interface AttendanceRecordRepositoryInterface extends BaseRepositoryInterface
{
    public function findByScheduleStudentDate(
        int $schoolId,
        int $scheduleId,
        int $studentId,
        string $attendanceDate,
    ): ?AttendanceRecord;
}
