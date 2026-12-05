<?php

namespace App\Services\Contracts;

use App\DTOs\Academic\AvailableCourseRegistrationsResponseDto;
use App\DTOs\Academic\CancelCourseRegistrationResponseDto;
use App\DTOs\Academic\CourseRegistrationResultDto;
use App\DTOs\Academic\ListAvailableClassesRequestDto;
use App\DTOs\Academic\RegisterCourseClassRequestDto;
use App\Models\User;

interface CourseRegistrationServiceInterface
{
    public function listAvailableClasses(
        User $actor,
        ListAvailableClassesRequestDto $dto,
    ): AvailableCourseRegistrationsResponseDto;

    public function registerClass(
        User $actor,
        RegisterCourseClassRequestDto $dto,
        ?string $ipAddress = null,
    ): CourseRegistrationResultDto;

    public function cancelRegistration(
        User $actor,
        string $classUuid,
        ?string $ipAddress = null,
    ): CancelCourseRegistrationResponseDto;
}
