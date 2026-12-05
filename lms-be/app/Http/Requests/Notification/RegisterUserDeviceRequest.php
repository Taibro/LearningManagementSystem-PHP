<?php

namespace App\Http\Requests\Notification;

use Illuminate\Foundation\Http\FormRequest;

class RegisterUserDeviceRequest extends FormRequest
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
            'deviceId' => ['required', 'string', 'max:128'],
            'platform' => ['required', 'string', 'in:ANDROID,IOS,WEB'],
            'pushToken' => ['required', 'string', 'max:255'],
        ];
    }
}
