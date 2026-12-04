<?php

namespace App\DTOs\Academic;

use JsonSerializable;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'TuitionInvoiceSummaryDto',
    title: 'Tuition Invoice Summary',
    description: 'Recalculated tuition invoice summary for the semester',
)]
final class TuitionInvoiceSummaryDto implements JsonSerializable
{
    public function __construct(
        #[OA\Property(description: 'Public UUID of the tuition invoice (tuition_invoices.tuition_invoices_id)')]
        public readonly string $id,

        #[OA\Property]
        public readonly string $invoiceCode,

        #[OA\Property]
        public readonly int $totalCredits,

        #[OA\Property]
        public readonly float $totalAmount,

        #[OA\Property]
        public readonly float $paidAmount,

        #[OA\Property]
        public readonly string $dueDate,

        #[OA\Property]
        public readonly string $status,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'invoiceCode' => $this->invoiceCode,
            'totalCredits' => $this->totalCredits,
            'totalAmount' => $this->totalAmount,
            'paidAmount' => $this->paidAmount,
            'dueDate' => $this->dueDate,
            'status' => $this->status,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
