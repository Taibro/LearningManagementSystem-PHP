<?php

namespace App\DTOs\Student;

use JsonSerializable;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'StudentAvatarUploadUrlResponseDto',
    title: 'Student Avatar Upload URL Response',
    description: 'Presigned PUT URL and metadata linked to students.avatar_upload_id',
)]
final class StudentAvatarUploadUrlResponseDto implements JsonSerializable
{
    /**
     * @param  array<string, array<int, string>|string>  $requiredHeaders
     */
    public function __construct(
        #[OA\Property]
        public readonly int $id,

        #[OA\Property(description: 'Public UUID of the image_uploads record')]
        public readonly string $uploadId,

        #[OA\Property]
        public readonly string $presignedUrl,

        #[OA\Property]
        public readonly string $method,

        #[OA\Property]
        public readonly string $objectKey,

        #[OA\Property]
        public readonly string $expiresAt,

        #[OA\Property(type: 'object', additionalProperties: true)]
        public readonly array $requiredHeaders,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'uploadId' => $this->uploadId,
            'presignedUrl' => $this->presignedUrl,
            'method' => $this->method,
            'objectKey' => $this->objectKey,
            'expiresAt' => $this->expiresAt,
            'requiredHeaders' => $this->requiredHeaders,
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
