<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class StudentSemesterSummary
 * 
 * @property int $id
 * @property string $student_semester_summaries_id
 * @property int $school_id
 * @property int $student_id
 * @property int $semester_id
 * @property float|null $gpa_10
 * @property float|null $gpa_4
 * @property int $credits_earned
 * @property int|null $conduct_score
 * @property string|null $conduct_rank
 * @property string|null $academic_rank
 * @property bool $is_eligible_scholarship
 * @property string|null $scholarship_type
 * @property float $scholarship_amount
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * 
 * @property School $school
 * @property Student $student
 * @property Semester $semester
 *
 * @package App\Models
 */
class StudentSemesterSummary extends Model
{
	protected $table = 'student_semester_summaries';

	protected $casts = [
		'student_semester_summaries_id' => 'string',
		'school_id' => 'int',
		'student_id' => 'int',
		'semester_id' => 'int',
		'gpa_10' => 'float',
		'gpa_4' => 'float',
		'credits_earned' => 'int',
		'conduct_score' => 'int',
		'is_eligible_scholarship' => 'bool',
		'scholarship_amount' => 'float',
	];

	protected $fillable = [
		'student_semester_summaries_id',
		'school_id',
		'student_id',
		'semester_id',
		'gpa_10',
		'gpa_4',
		'credits_earned',
		'conduct_score',
		'conduct_rank',
		'academic_rank',
		'is_eligible_scholarship',
		'scholarship_type',
		'scholarship_amount',
	];

	/**
	 * @return BelongsTo<School, $this>
	 */
	public function school(): BelongsTo
	{
		return $this->belongsTo(School::class);
	}

	/**
	 * @return BelongsTo<Student, $this>
	 */
	public function student(): BelongsTo
	{
		return $this->belongsTo(Student::class);
	}

	/**
	 * @return BelongsTo<Semester, $this>
	 */
	public function semester(): BelongsTo
	{
		return $this->belongsTo(Semester::class);
	}
}
