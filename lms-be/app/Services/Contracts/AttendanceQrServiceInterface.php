<?php

namespace App\Services\Contracts;

use App\DTOs\Academic\AttendanceCheckInRequestDto;
use App\DTOs\Academic\AttendanceCheckInResponseDto;
use App\DTOs\Academic\AttendanceQrTokenResponseDto;
use App\DTOs\Academic\GetAttendanceQrTokenRequestDto;
use App\DTOs\Academic\OpenAttendanceQrSessionRequestDto;
use App\Models\User;

interface AttendanceQrServiceInterface
{
    public function openSession(
        User $actor,
        string $scheduleUuid,
        OpenAttendanceQrSessionRequestDto $dto,
        ?string $ipAddress = null,
    ): AttendanceQrTokenResponseDto;

    public function getCurrentToken(
        User $actor,
        string $scheduleUuid,
        GetAttendanceQrTokenRequestDto $dto,
    ): AttendanceQrTokenResponseDto;

    public function checkIn(
        User $actor,
        AttendanceCheckInRequestDto $dto,
        ?string $ipAddress = null,
    ): AttendanceCheckInResponseDto;
}
