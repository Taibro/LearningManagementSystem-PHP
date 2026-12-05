<?php

namespace App\Services\Academic;

use App\DTOs\Academic\AttendanceCheckInRequestDto;
use App\DTOs\Academic\AttendanceCheckInResponseDto;
use App\DTOs\Academic\AttendanceQrTokenResponseDto;
use App\DTOs\Academic\GetAttendanceQrTokenRequestDto;
use App\DTOs\Academic\OpenAttendanceQrSessionRequestDto;
use App\Models\AttendanceRecord;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Repositories\Contracts\RepositoryWrapperInterface;
use App\Services\Academic\Actions\DynamicQrTokenAction;
use App\Services\Contracts\AttendanceQrServiceInterface;
use App\Services\Contracts\AttendanceQrStoreInterface;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class AttendanceQrService implements AttendanceQrServiceInterface
{
    public function __construct(
        private readonly RepositoryWrapperInterface $repositories,
        private readonly AttendanceQrStoreInterface $qrStore,
        private readonly DynamicQrTokenAction $dynamicQrTokenAction,
    ) {}

    public function openSession(
        User $actor,
        string $scheduleUuid,
        OpenAttendanceQrSessionRequestDto $dto,
        ?string $ipAddress = null,
    ): AttendanceQrTokenResponseDto {
        $normalizedScheduleUuid = $this->validateScheduleUuid($scheduleUuid);
        [$schoolId, $teacher] = $this->resolveLecturerContext($actor);

        $schedule = $this->repositories->schedules()->findByUuidInSchool($normalizedScheduleUuid, $schoolId);
        if ($schedule === null) {
            throw new NotFoundHttpException('Không tìm thấy buổi học trong trường hiện tại.');
        }

        $timezone = (string) config('academic.timezone', 'Asia/Ho_Chi_Minh');
        $now = CarbonImmutable::now($timezone);
        $attendanceDate = $dto->attendanceDate ?? $now->toDateString();

        $this->ensureLecturerAuthorizedForSchedule($schoolId, $schedule, $teacher, $attendanceDate);

        $secretNonce = bin2hex(random_bytes(32));
        $openedAtTimestamp = $now->getTimestamp();
        $ttlSeconds = $dto->sessionDurationMinutes * 60;
        $expiresAtTimestamp = $openedAtTimestamp + $ttlSeconds;

        $sessionData = [
            'schoolId' => $schoolId,
            'scheduleId' => (int) $schedule->id,
            'scheduleUuid' => (string) $schedule->schedules_id,
            'classId' => (int) $schedule->class_id,
            'classUuid' => (string) $schedule->class->classes_id,
            'classCode' => (string) $schedule->class->code,
            'teacherId' => (int) $teacher->id,
            'teacherUserId' => (int) $actor->id,
            'attendanceDate' => $attendanceDate,
            'secretNonce' => $secretNonce,
            'openedAt' => $openedAtTimestamp,
            'expiresAt' => $expiresAtTimestamp,
            'lateAfterMinutes' => $dto->lateAfterMinutes,
            'enforceGeofence' => $dto->enforceGeofence,
            'latitude' => $dto->latitude,
            'longitude' => $dto->longitude,
            'maxDistanceMeters' => $dto->enforceGeofence ? $dto->maxDistanceMeters : null,
        ];

        $this->qrStore->putSession($normalizedScheduleUuid, $attendanceDate, $sessionData, $ttlSeconds);

        $this->repositories->auditLogs()->create([
            'audit_logs_id' => Str::uuid()->toString(),
            'school_id' => $schoolId,
            'user_id' => (int) $actor->id,
            'action' => 'QR_SESSION_OPENED',
            'entity_name' => 'schedules',
            'entity_id' => (int) $schedule->id,
            'old_values' => null,
            'new_values' => [
                'scheduleUuid' => (string) $schedule->schedules_id,
                'classUuid' => (string) $schedule->class->classes_id,
                'attendanceDate' => $attendanceDate,
                'lateAfterMinutes' => $dto->lateAfterMinutes,
                'enforceGeofence' => $dto->enforceGeofence,
            ],
            'ip_address' => $ipAddress,
        ]);

        return $this->buildTokenResponse($sessionData, $now);
    }

    public function getCurrentToken(
        User $actor,
        string $scheduleUuid,
        GetAttendanceQrTokenRequestDto $dto,
    ): AttendanceQrTokenResponseDto {
        $normalizedScheduleUuid = $this->validateScheduleUuid($scheduleUuid);
        [$schoolId, $teacher] = $this->resolveLecturerContext($actor);

        $schedule = $this->repositories->schedules()->findByUuidInSchool($normalizedScheduleUuid, $schoolId);
        if ($schedule === null) {
            throw new NotFoundHttpException('Không tìm thấy buổi học trong trường hiện tại.');
        }

        $timezone = (string) config('academic.timezone', 'Asia/Ho_Chi_Minh');
        $now = CarbonImmutable::now($timezone);
        $attendanceDate = $dto->attendanceDate ?? $now->toDateString();

        $this->ensureLecturerAuthorizedForSchedule($schoolId, $schedule, $teacher, $attendanceDate);

        $sessionData = $this->qrStore->getSession($normalizedScheduleUuid, $attendanceDate);
        if ($sessionData === null || (int) ($sessionData['expiresAt'] ?? 0) < $now->getTimestamp()) {
            throw new NotFoundHttpException('Phiên điểm danh QR chưa được mở hoặc đã hết hạn cho ngày này.');
        }

        return $this->buildTokenResponse($sessionData, $now);
    }

    public function checkIn(
        User $actor,
        AttendanceCheckInRequestDto $dto,
        ?string $ipAddress = null,
    ): AttendanceCheckInResponseDto {
        [$schoolId, $student] = $this->resolveStudentContext($actor);
        $timezone = (string) config('academic.timezone', 'Asia/Ho_Chi_Minh');
        $now = CarbonImmutable::now($timezone);

        $parsed = $this->dynamicQrTokenAction->parseToken($dto->qrToken);
        if ($parsed === null) {
            throw ValidationException::withMessages([
                'qrToken' => ['Mã QR điểm danh không đúng định dạng.'],
            ]);
        }

        $session = $this->qrStore->getSession($parsed['scheduleUuid'], $parsed['attendanceDate']);
        if ($session === null || (int) ($session['expiresAt'] ?? 0) < $now->getTimestamp()) {
            throw ValidationException::withMessages([
                'qrToken' => ['Phiên điểm danh QR chưa được mở hoặc đã đóng.'],
            ]);
        }

        if ((int) ($session['schoolId'] ?? 0) !== $schoolId) {
            throw new AccessDeniedHttpException('Bạn không thuộc trường học của phiên điểm danh này.');
        }

        $rotationSeconds = (int) config('academic.qr_rotation_seconds', 15);
        $isValidSignature = $this->dynamicQrTokenAction->verifySignature(
            scheduleUuid: $parsed['scheduleUuid'],
            attendanceDate: $parsed['attendanceDate'],
            tokenStep: $parsed['timeStep'],
            providedSignature: $parsed['signature'],
            secretNonce: (string) ($session['secretNonce'] ?? ''),
            nowTimestamp: $now->getTimestamp(),
            rotationSeconds: $rotationSeconds,
        );

        if (! $isValidSignature) {
            throw ValidationException::withMessages([
                'qrToken' => ['Mã QR đã hết hiệu lực hoặc chữ ký không hợp lệ. Vui lòng quét lại mã QR mới nhất trên màn hình.'],
            ]);
        }

        $schedule = $this->repositories->schedules()->findByUuidInSchool($parsed['scheduleUuid'], $schoolId);
        if ($schedule === null) {
            throw new NotFoundHttpException('Không tìm thấy buổi học tương ứng.');
        }

        $enrollment = $this->repositories->enrollments()->findByClassAndStudent(
            $schoolId,
            (int) $schedule->class_id,
            (int) $student->id,
        );
        if ($enrollment === null || strtoupper((string) $enrollment->status) !== 'ENROLLED') {
            throw new AccessDeniedHttpException('Bạn chưa đăng ký lớp học phần này nên không thể điểm danh.');
        }

        $distanceMeters = null;
        if ((bool) ($session['enforceGeofence'] ?? false) === true) {
            if ($dto->latitude === null || $dto->longitude === null) {
                throw ValidationException::withMessages([
                    'latitude' => ['Phiên điểm danh yêu cầu chia sẻ tọa độ GPS (latitude, longitude) để xác thực vị trí phòng học.'],
                ]);
            }

            $distanceMeters = round(
                $this->dynamicQrTokenAction->calculateDistanceMeters(
                    lat1: (float) ($session['latitude'] ?? 0.0),
                    lng1: (float) ($session['longitude'] ?? 0.0),
                    lat2: $dto->latitude,
                    lng2: $dto->longitude,
                ),
                2
            );

            $maxDistance = (int) ($session['maxDistanceMeters'] ?? config('academic.qr_default_max_distance_meters', 100));
            if ($distanceMeters > $maxDistance) {
                throw ValidationException::withMessages([
                    'latitude' => [sprintf(
                        'Bạn đang cách lớp học %.1fm, vượt quá phạm vi cho phép (%dm).',
                        $distanceMeters,
                        $maxDistance,
                    )],
                ]);
            }
        }

        $deviceHash = hash('sha256', strtolower(trim($dto->deviceFingerprint)));
        $remainingTtl = max(60, (int) $session['expiresAt'] - $now->getTimestamp());

        $claimed = $this->qrStore->claimDeviceForStudent(
            scheduleUuid: $parsed['scheduleUuid'],
            attendanceDate: $parsed['attendanceDate'],
            deviceHash: $deviceHash,
            studentUuid: (string) $student->students_id,
            ttlSeconds: $remainingTtl,
        );

        if (! $claimed) {
            throw new AccessDeniedHttpException('Thiết bị này đã được sử dụng để điểm danh cho sinh viên khác trong buổi học này.');
        }

        $openedAt = (int) ($session['openedAt'] ?? $now->getTimestamp());
        $lateAfterMinutes = (int) ($session['lateAfterMinutes'] ?? config('academic.qr_default_late_after_minutes', 15));
        $computedStatus = $now->getTimestamp() <= ($openedAt + ($lateAfterMinutes * 60)) ? 'PRESENT' : 'LATE';
        $recordedByUserId = isset($session['teacherUserId']) ? (int) $session['teacherUserId'] : null;

        /** @var array{record: AttendanceRecord, alreadyCheckedIn: bool} $persisted */
        $persisted = $this->repositories->transaction(function () use (
            $actor,
            $schoolId,
            $schedule,
            $student,
            $parsed,
            $computedStatus,
            $recordedByUserId,
            $distanceMeters,
            $ipAddress,
        ): array {
            $existing = $this->repositories->attendanceRecords()->findByScheduleStudentDate(
                $schoolId,
                (int) $schedule->id,
                (int) $student->id,
                $parsed['attendanceDate'],
            );

            if ($existing !== null) {
                return [
                    'record' => $existing,
                    'alreadyCheckedIn' => true,
                ];
            }

            $actorId = (int) $actor->id;
            $note = $distanceMeters !== null
                ? sprintf('QR Check-in (Khoảng cách %.1fm)', $distanceMeters)
                : 'QR Check-in';

            $record = $this->repositories->attendanceRecords()->create([
                'attendance_records_id' => Str::uuid()->toString(),
                'school_id' => $schoolId,
                'schedule_id' => (int) $schedule->id,
                'student_id' => (int) $student->id,
                'attendance_date' => $parsed['attendanceDate'],
                'status' => $computedStatus,
                'note' => $note,
                'recorded_by' => $recordedByUserId,
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ]);

            $this->repositories->auditLogs()->create([
                'audit_logs_id' => Str::uuid()->toString(),
                'school_id' => $schoolId,
                'user_id' => $actorId,
                'action' => 'ATTENDANCE_CHECKED_IN',
                'entity_name' => 'attendance_records',
                'entity_id' => (int) $record->id,
                'old_values' => null,
                'new_values' => [
                    'attendanceRecordUuid' => (string) $record->attendance_records_id,
                    'scheduleUuid' => (string) $schedule->schedules_id,
                    'studentUuid' => (string) $student->students_id,
                    'attendanceDate' => $parsed['attendanceDate'],
                    'status' => $computedStatus,
                    'distanceMeters' => $distanceMeters,
                ],
                'ip_address' => $ipAddress,
            ]);

            return [
                'record' => $record,
                'alreadyCheckedIn' => false,
            ];
        });

        $record = $persisted['record'];
        $alreadyCheckedIn = $persisted['alreadyCheckedIn'];
        $finalStatus = (string) $record->status;

        $message = $alreadyCheckedIn
            ? 'Bạn đã điểm danh buổi học này trước đó.'
            : ($finalStatus === 'LATE' ? 'Điểm danh thành công (Trạng thái: Đi trễ).' : 'Điểm danh thành công (Đúng giờ).');

        return new AttendanceCheckInResponseDto(
            attendanceRecordId: (string) $record->attendance_records_id,
            scheduleId: (string) $schedule->schedules_id,
            classId: (string) $schedule->class->classes_id,
            classCode: (string) $schedule->class->code,
            studentId: (string) $student->students_id,
            studentCode: (string) $student->student_code,
            attendanceDate: CarbonImmutable::parse($record->attendance_date)->format('Y-m-d'),
            status: $finalStatus,
            alreadyCheckedIn: $alreadyCheckedIn,
            distanceMeters: $distanceMeters,
            checkedInAt: ($record->created_at ?? $now)->toIso8601String(),
            message: $message,
        );
    }

    private function validateScheduleUuid(string $scheduleUuid): string
    {
        $normalized = strtolower(trim($scheduleUuid));
        if (! Str::isUuid($normalized)) {
            throw ValidationException::withMessages([
                'scheduleId' => ['Mã lịch học (scheduleId) phải là UUID hợp lệ.'],
            ]);
        }

        return $normalized;
    }

    /**
     * @return array{0: int, 1: Teacher}
     */
    private function resolveLecturerContext(User $actor): array
    {
        $schoolId = (int) ($actor->getAttribute('jwt_school_id') ?: $actor->school_id);
        if ($schoolId <= 0) {
            throw ValidationException::withMessages([
                'schoolId' => ['Không xác định được trường học (tenant) từ tài khoản hiện tại.'],
            ]);
        }

        $teacher = $this->repositories->teachers()->findByUserIdInSchool((int) $actor->id, $schoolId);
        if ($teacher === null) {
            throw new NotFoundHttpException('Không tìm thấy hồ sơ giảng viên.');
        }

        return [$schoolId, $teacher];
    }

    /**
     * @return array{0: int, 1: Student}
     */
    private function resolveStudentContext(User $actor): array
    {
        $schoolId = (int) ($actor->getAttribute('jwt_school_id') ?: $actor->school_id);
        if ($schoolId <= 0) {
            throw ValidationException::withMessages([
                'schoolId' => ['Không xác định được trường học (tenant) từ tài khoản hiện tại.'],
            ]);
        }

        $student = $this->repositories->students()->findProfileByUserId((int) $actor->id, $schoolId);
        if ($student === null) {
            throw new NotFoundHttpException('Không tìm thấy hồ sơ sinh viên.');
        }

        if (strtoupper((string) $student->enrollment_status) !== 'ENROLLED') {
            throw ValidationException::withMessages([
                'student' => ['Sinh viên hiện không ở trạng thái đang học (ENROLLED).'],
            ]);
        }

        return [$schoolId, $student];
    }

    private function ensureLecturerAuthorizedForSchedule(
        int $schoolId,
        Schedule $schedule,
        Teacher $teacher,
        string $attendanceDate,
    ): void {
        $teacherId = (int) $teacher->id;
        $courseClass = $schedule->class;

        if ((int) $courseClass->teacher_id === $teacherId) {
            return;
        }

        /** @var Collection<int, Teacher> $coTeachers */
        $coTeachers = $courseClass->teachers;
        foreach ($coTeachers as $coTeacher) {
            if ((int) $coTeacher->id === $teacherId) {
                return;
            }
        }

        $isSubstitute = $this->repositories
            ->scheduleExceptions()
            ->isTeacherApprovedSubstituteForScheduleOnDate($schoolId, (int) $schedule->id, $teacherId, $attendanceDate);

        if (! $isSubstitute) {
            throw new AccessDeniedHttpException('Bạn không được phân công giảng dạy hoặc dạy thay buổi học này.');
        }
    }

    /**
     * @param  array<string, mixed>  $sessionData
     */
    private function buildTokenResponse(array $sessionData, CarbonImmutable $now): AttendanceQrTokenResponseDto
    {
        $timezone = (string) config('academic.timezone', 'Asia/Ho_Chi_Minh');
        $rotationSeconds = (int) config('academic.qr_rotation_seconds', 15);

        $tokenInfo = $this->dynamicQrTokenAction->generateToken(
            scheduleUuid: (string) $sessionData['scheduleUuid'],
            attendanceDate: (string) $sessionData['attendanceDate'],
            secretNonce: (string) $sessionData['secretNonce'],
            timestamp: $now->getTimestamp(),
            rotationSeconds: $rotationSeconds,
        );

        return new AttendanceQrTokenResponseDto(
            scheduleId: (string) $sessionData['scheduleUuid'],
            classId: (string) $sessionData['classUuid'],
            classCode: (string) $sessionData['classCode'],
            attendanceDate: (string) $sessionData['attendanceDate'],
            qrToken: $tokenInfo['token'],
            rotationSeconds: $rotationSeconds,
            expiresInSeconds: $tokenInfo['expiresInSeconds'],
            validUntil: CarbonImmutable::createFromTimestamp($tokenInfo['validUntilTimestamp'], $timezone)->toIso8601String(),
            sessionOpenedAt: CarbonImmutable::createFromTimestamp((int) $sessionData['openedAt'], $timezone)->toIso8601String(),
            sessionExpiresAt: CarbonImmutable::createFromTimestamp((int) $sessionData['expiresAt'], $timezone)->toIso8601String(),
            lateAfterMinutes: (int) $sessionData['lateAfterMinutes'],
            enforceGeofence: (bool) $sessionData['enforceGeofence'],
            maxDistanceMeters: isset($sessionData['maxDistanceMeters']) ? (int) $sessionData['maxDistanceMeters'] : null,
        );
    }
}
