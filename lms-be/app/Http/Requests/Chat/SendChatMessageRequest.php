<?php

namespace App\Http\Requests\Chat;

use Illuminate\Foundation\Http\FormRequest;

class SendChatMessageRequest extends FormRequest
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
            'clientMessageId' => ['required', 'uuid'],
            'messageType' => ['nullable', 'string', 'in:text,image,file,system'],
            'content' => ['nullable', 'string', 'max:5000'],
            'replyToMessageId' => ['nullable', 'integer', 'min:1'],
            'attachmentUploadIds' => ['nullable', 'array', 'max:10'],
            'attachmentUploadIds.*' => ['integer', 'min:1'],
        ];
    }
}
