<?php

namespace App\DTOs\Academic;

use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'GetWeeklyScheduleRequestDto',
    title: 'Get Weekly Schedule Request',
    description: 'Query parameters for projecting the authenticated user weekly schedule',
)]
final class GetWeeklyScheduleRequestDto
{
    public function __construct(
        #[OA\Property(description: 'Optional target date in Y-m-d format (defaults to today in Asia/Ho_Chi_Minh)', nullable: true)]
        public readonly ?string $date = null,

        #[OA\Property(description: 'Optional schedule perspective (STUDENT or LECTURER) when user holds multiple roles', nullable: true)]
        public readonly ?string $view = null,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'view' => ['nullable', 'string', 'in:STUDENT,LECTURER'],
        ]);

        $rawDate = isset($validated['date']) ? trim((string) $validated['date']) : '';
        $rawView = isset($validated['view']) ? strtoupper(trim((string) $validated['view'])) : '';

        return new self(
            date: $rawDate !== '' ? $rawDate : null,
            view: $rawView !== '' ? $rawView : null,
        );
    }
}
