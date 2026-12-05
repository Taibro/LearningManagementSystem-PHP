<?php

namespace App\Repositories\Eloquent;

use App\Models\TuitionInvoice;
use App\Repositories\Contracts\TuitionInvoiceRepositoryInterface;

/**
 * @extends BaseRepository<TuitionInvoice>
 */
class TuitionInvoiceRepository extends BaseRepository implements TuitionInvoiceRepositoryInterface
{
    public function __construct(TuitionInvoice $model)
    {
        parent::__construct($model);
    }

    public function findByStudentAndSemester(int $schoolId, int $studentId, int $semesterId): ?TuitionInvoice
    {
        return $this->query()
            ->where('school_id', $schoolId)
            ->where('student_id', $studentId)
            ->where('semester_id', $semesterId)
            ->first();
    }
}
