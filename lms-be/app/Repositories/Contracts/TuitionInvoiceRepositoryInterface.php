<?php

namespace App\Repositories\Contracts;

use App\Models\TuitionInvoice;

/**
 * @extends BaseRepositoryInterface<TuitionInvoice>
 */
interface TuitionInvoiceRepositoryInterface extends BaseRepositoryInterface
{
    public function findByStudentAndSemester(int $schoolId, int $studentId, int $semesterId): ?TuitionInvoice;
}
