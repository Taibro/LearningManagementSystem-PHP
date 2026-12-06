<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Class Teacher
 * 
 * @property int $id
 * @property string $teachers_id
 * @property int $school_id
 * @property int $user_id
 * @property int|null $department_id
 * @property string $teacher_code
 * @property string|null $specialization
 * @property string|null $qualification
 * @property Carbon|null $hire_date
 * @property string $status
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property int|null $created_by
 * @property int|null $updated_by
 * 
 * @property School $school
 * @property User|null $user
 * @property Department|null $department
 * @property Collection<int, CourseClass> $classes
 * @property Collection|ScheduleException[] $schedule_exceptions
 * @property Collection|TeacherDeclaration[] $teacher_declarations
 * @property Collection|TeacherSalarySheet[] $teacher_salary_sheets
 *
 * @package App\Models
 */
class Teacher extends Model
{
	protected $table = 'teachers';

	protected $casts = [
		'teachers_id' => 'string',
		'school_id' => 'int',
		'user_id' => 'int',
		'department_id' => 'int',
		'hire_date' => 'datetime',
		'created_by' => 'int',
		'updated_by' => 'int'
	];

	protected $fillable = [
		'teachers_id',
		'school_id',
		'user_id',
		'department_id',
		'teacher_code',
		'specialization',
		'qualification',
		'hire_date',
		'status',
		'created_by',
		'updated_by'
	];

	/**
	 * @return BelongsTo<School, $this>
	 */
	public function school(): BelongsTo
	{
		return $this->belongsTo(School::class);
	}

	/**
	 * @return BelongsTo<User, $this>
	 */
	public function user(): BelongsTo
	{
		return $this->belongsTo(User::class, 'user_id');
	}

	/**
	 * @return BelongsTo<Department, $this>
	 */
	public function department(): BelongsTo
	{
		return $this->belongsTo(Department::class);
	}

	/**
	 * @return BelongsToMany<CourseClass, $this>
	 */
	public function classes(): BelongsToMany
	{
		return $this->belongsToMany(CourseClass::class, 'class_teacher', 'teacher_id', 'class_id')
					->withPivot('id', 'class_teacher_id', 'school_id', 'role', 'assigned_periods', 'note', 'created_by', 'updated_by')
					->withTimestamps();
	}

	/**
	 * @return HasMany<ScheduleException, $this>
	 */
	public function schedule_exceptions(): HasMany
	{
		return $this->hasMany(ScheduleException::class, 'substitute_teacher_id');
	}

	public function teacher_declarations()
	{
		return $this->hasMany(TeacherDeclaration::class);
	}

	public function teacher_salary_sheets()
	{
		return $this->hasMany(TeacherSalarySheet::class);
	}
}
