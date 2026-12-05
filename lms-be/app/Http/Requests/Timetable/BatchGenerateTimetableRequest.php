<?php

namespace App\Http\Requests\Timetable;

use Illuminate\Foundation\Http\FormRequest;

class BatchGenerateTimetableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'effectiveFrom' => ['required', 'date'],
            'timeLimitSeconds' => ['nullable', 'integer', 'min:10', 'max:120'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.courseId' => ['required'],
            'items.*.classCount' => ['required', 'integer', 'min:1', 'max:50'],
            'items.*.maxStudents' => ['required', 'integer', 'min:10', 'max:300'],
            'items.*.periodsPerSession' => ['nullable', 'integer', 'min:1', 'max:5'],
        ];
    }
}
