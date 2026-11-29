<?php

namespace App\DTOs\Student;

use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'GetStudentAvatarUploadUrlRequestDto',
    title: 'Get Student Avatar Upload URL Request',
    description: 'Payload to generate a Cloudflare R2 presigned PUT URL for student avatar upload',
    required: ['contentType', 'fileSize'],
)]
final class GetStudentAvatarUploadUrlRequestDto
{
    public function __construct(
        #[OA\Property(description: 'Image MIME type: image/jpeg | image/png | image/webp')]
        public readonly string $contentType,

        #[OA\Property(description: 'File size in bytes (max 5 MB)')]
        public readonly int $fileSize,

        #[OA\Property(nullable: true, description: 'Optional original file name')]
        public readonly ?string $fileName = null,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $validated = $request->validate([
            'contentType' => ['required', 'string', 'max:100'],
            'fileSize' => ['required', 'integer', 'min:1'],
            'fileName' => ['nullable', 'string', 'max:255'],
        ]);

        $rawFileName = isset($validated['fileName']) ? trim((string) $validated['fileName']) : '';

        return new self(
            contentType: strtolower(trim((string) $validated['contentType'])),
            fileSize: (int) $validated['fileSize'],
            fileName: $rawFileName !== '' ? $rawFileName : null,
        );
    }
}
