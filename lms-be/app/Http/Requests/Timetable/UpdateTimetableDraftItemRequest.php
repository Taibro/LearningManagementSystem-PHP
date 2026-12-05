<?php

namespace App\Http\Requests\Timetable;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTimetableDraftItemRequest extends FormRequest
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
            'teacherId' => ['required'],
            'roomId' => ['required'],
            'dayOfWeek' => ['required', 'integer', 'between:2,8'],
            'startPeriod' => ['required', 'integer', 'min:1', 'max:15'],
            'endPeriod' => ['required', 'integer', 'gte:startPeriod', 'max:15'],
        ];
    }
}
