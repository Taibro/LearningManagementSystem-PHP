<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Tracks asynchronous CP-SAT batch timetable generation jobs per tenant and semester.
 *
 * @property int $id
 * @property string $timetable_jobs_id
 * @property int $school_id
 * @property int $semester_id
 * @property string $status
 * @property array<string, mixed> $input_payload
 * @property array<string, mixed>|null $stats
 * @property string|null $error_message
 * @property int|null $created_by
 * @property int|null $published_by
 * @property Carbon|null $started_at
 * @property Carbon|null $finished_at
 * @property Carbon|null $published_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property School $school
 * @property Semester $semester
 * @property User|null $creator
 * @property User|null $publisher
 * @property Collection<int, TimetableDraftItem> $draftItems
 */
class TimetableJob extends Model
{
    protected $table = 'timetable_jobs';

    protected $fillable = [
        'timetable_jobs_id',
        'school_id',
        'semester_id',
        'status',
        'input_payload',
        'stats',
        'error_message',
        'created_by',
        'published_by',
        'started_at',
        'finished_at',
        'published_at',
    ];

    protected $casts = [
        'input_payload' => 'array',
        'stats' => 'array',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
        'published_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $job): void {
            if (empty($job->timetable_jobs_id)) {
                $job->timetable_jobs_id = (string) Str::uuid();
            }
        });
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class, 'school_id');
    }

    /**
     * @return BelongsTo<Semester, $this>
     */
    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class, 'semester_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    /**
     * @return HasMany<TimetableDraftItem, $this>
     */
    public function draftItems(): HasMany
    {
        return $this->hasMany(TimetableDraftItem::class, 'job_id');
    }
}

