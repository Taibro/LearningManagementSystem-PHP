<?php

namespace App\Services\Contracts;

use App\DTOs\Academic\GetWeeklyScheduleRequestDto;
use App\DTOs\Academic\WeeklyScheduleResponseDto;
use App\Models\User;

interface WeeklyScheduleServiceInterface
{
    public function getWeeklySchedule(
        User $actor,
        GetWeeklyScheduleRequestDto $dto,
    ): WeeklyScheduleResponseDto;
}
