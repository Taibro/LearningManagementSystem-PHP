<?php

namespace App\Services\Contracts;

use App\DTOs\Academic\CreateClassRequestDto;
use App\DTOs\Academic\CreatedClassResponseDto;
use App\Models\User;

interface AcademicClassServiceInterface
{
    public function createClass(
        User $actor,
        CreateClassRequestDto $dto,
        ?string $ipAddress = null,
    ): CreatedClassResponseDto;
}
