<?php

namespace App\Repositories\Eloquent;

use App\Models\Teacher;
use App\Repositories\Contracts\TeacherRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepository<Teacher>
 */
class TeacherRepository extends BaseRepository implements TeacherRepositoryInterface
{
    public function __construct(Teacher $model)
    {
        parent::__construct($model);
    }

    public function existsByCode(string $teacherCode): bool
    {
        return $this->query()
            ->whereRaw('UPPER(teacher_code) = ?', [strtoupper(trim($teacherCode))])
            ->exists();
    }

    public function findByCodeInSchool(string $teacherCode, int $schoolId): ?Teacher
    {
        return $this->query()
            ->with('user')
            ->where('school_id', $schoolId)
            ->whereRaw('UPPER(teacher_code) = ?', [strtoupper(trim($teacherCode))])
            ->first();
    }

    public function firstOrCreateForUser(int $schoolId, int $userId, string $teacherCode): Teacher
    {
        return $this->query()->firstOrCreate(
            [
                'school_id' => $schoolId,
                'user_id' => $userId,
            ],
            [
                'teacher_code' => strtoupper(trim($teacherCode)),
                'hire_date' => now()->toDateString(),
                'status' => 'ACTIVE',
            ]
        );
    }

    public function findByUuidInSchool(string $uuid, int $schoolId): ?Teacher
    {
        return $this->query()
            ->with(['user', 'department'])
            ->where('school_id', $schoolId)
            ->where('teachers_id', strtolower(trim($uuid)))
            ->first();
    }

    public function findByUserIdInSchool(int $userId, int $schoolId): ?Teacher
    {
        return $this->query()
            ->with(['user', 'department'])
            ->where('school_id', $schoolId)
            ->where('user_id', $userId)
            ->first();
    }

    public function findActiveCandidatesInSchool(int $schoolId, ?int $departmentId): Collection
    {
        $query = $this->query()
            ->with(['user', 'department'])
            ->where('school_id', $schoolId)
            ->where('status', 'ACTIVE');

        if ($departmentId !== null) {
            $query->where('department_id', $departmentId);
        }

        return $query->orderBy('id')->get();
    }
}
