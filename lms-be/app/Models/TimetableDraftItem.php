<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Draft timetable class/room/teacher/slot assignment awaiting School Admin review.
 *
 * @property int $id
 * @property int $job_id
 * @property int $school_id
 * @property int $course_id
 * @property string $class_code
 * @property string $class_name
 * @property int $max_students
 * @property int|null $teacher_id
 * @property int|null $room_id
 * @property int|null $day_of_week
 * @property int|null $start_period
 * @property int|null $end_period
 * @property string $session_type
 * @property Carbon $effective_from
 * @property Carbon $effective_to
 * @property string $status
 * @property string|null $conflict_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property TimetableJob $job
 * @property School $school
 * @property Course $course
 * @property Teacher|null $teacher
 * @property Room|null $room
 */
class TimetableDraftItem extends Model
{
    protected $table = 'timetable_draft_items';

    protected $fillable = [
        'job_id',
        'school_id',
        'course_id',
        'class_code',
        'class_name',
        'max_students',
        'teacher_id',
        'room_id',
        'day_of_week',
        'start_period',
        'end_period',
        'session_type',
        'effective_from',
        'effective_to',
        'status',
        'conflict_reason',
    ];

    protected $casts = [
        'job_id' => 'int',
        'max_students' => 'int',
        'day_of_week' => 'int',
        'start_period' => 'int',
        'end_period' => 'int',
        'effective_from' => 'date',
        'effective_to' => 'date',
    ];

    /**
     * @return BelongsTo<TimetableJob, $this>
     */
    public function job(): BelongsTo
    {
        return $this->belongsTo(TimetableJob::class, 'job_id');
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class, 'school_id');
    }

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    /**
     * @return BelongsTo<Teacher, $this>
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'teacher_id');
    }

    /**
     * @return BelongsTo<Room, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id');
    }
}

