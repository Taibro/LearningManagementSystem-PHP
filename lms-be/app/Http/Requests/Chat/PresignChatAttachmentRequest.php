<?php

namespace App\Http\Requests\Chat;

use Illuminate\Foundation\Http\FormRequest;

class PresignChatAttachmentRequest extends FormRequest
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
        $maxUploadBytes = max(1, (int) config('filesystems.presigned.max_upload_size_mb', 20)) * 1024 * 1024;

        return [
            'fileName' => ['required', 'string', 'max:255'],
            'mimeType' => ['required', 'string', 'max:150'],
            'fileSize' => ['required', 'integer', 'min:1', 'max:'.$maxUploadBytes],
        ];
    }
}
