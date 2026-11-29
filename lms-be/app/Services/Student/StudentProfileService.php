<?php

namespace App\Services\Student;

use App\DTOs\Storage\PresignedDownloadRequestDto;
use App\DTOs\Storage\PresignedDownloadResponseDto;
use App\DTOs\Student\GetStudentAvatarUploadUrlRequestDto;
use App\DTOs\Student\StudentAvatarUploadUrlResponseDto;
use App\DTOs\Student\StudentProfileResponseDto;
use App\DTOs\Student\UpdateStudentProfileRequestDto;
use App\Models\ImageUpload;
use App\Models\Student;
use App\Models\User;
use App\Repositories\Contracts\RepositoryWrapperInterface;
use App\Services\Contracts\FileStorageServiceInterface;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class StudentProfileService
{
    public function __construct(
        private readonly RepositoryWrapperInterface $repositories,
        private readonly FileStorageServiceInterface $fileStorageService,
    ) {}

    /**
     * Retrieve the authenticated student's profile within their tenant school.
     */
    public function getProfile(User $user): StudentProfileResponseDto
    {
        $schoolId = $this->resolveSchoolId($user);
        $student = $this->repositories->students()->findProfileByUserId((int) $user->id, $schoolId);

        if ($student === null) {
            throw new NotFoundHttpException('Không tìm thấy hồ sơ sinh viên.');
        }

        return $this->mapToResponseDto($student, $user);
    }

    /**
     * Atomically update only allowed personal contact fields for the authenticated student.
     */
    public function updateProfile(User $user, UpdateStudentProfileRequestDto $dto): StudentProfileResponseDto
    {
        $schoolId = $this->resolveSchoolId($user);
        $student = $this->repositories->students()->findProfileByUserId((int) $user->id, $schoolId);

        if ($student === null) {
            throw new NotFoundHttpException('Không tìm thấy hồ sơ sinh viên.');
        }

        if ($this->repositories->users()->existsByEmailInSchoolExceptUser($dto->email, $schoolId, (int) $user->id)) {
            throw ValidationException::withMessages([
                'email' => ['Email này đã được sử dụng bởi tài khoản khác trong cùng trường.'],
            ]);
        }

        return $this->repositories->transaction(function () use ($user, $student, $dto): StudentProfileResponseDto {
            $updatedUser = $this->repositories->users()->updateContact($user, [
                'email' => $dto->email,
                'phone' => $dto->phone,
                'updated_by' => (int) $user->id,
            ]);

            $studentData = [
                'address' => $dto->address,
                'updated_by' => (int) $user->id,
            ];

            if ($dto->gender !== null) {
                $studentData['gender'] = $dto->gender;
            }

            $updatedStudent = $this->repositories->students()->updateProfile($student, $studentData);

            return $this->mapToResponseDto($updatedStudent, $updatedUser);
        });
    }

    /**
     * Generate a presigned PUT URL for student avatar and link students.avatar_upload_id inside a transaction.
     */
    public function getAvatarUploadUrl(
        User $user,
        GetStudentAvatarUploadUrlRequestDto $dto
    ): StudentAvatarUploadUrlResponseDto {
        $schoolId = $this->resolveSchoolId($user);
        $student = $this->repositories->students()->findProfileByUserId((int) $user->id, $schoolId);

        if ($student === null) {
            throw new NotFoundHttpException('Không tìm thấy hồ sơ sinh viên.');
        }

        $school = $student->school ?? $this->repositories->schools()->findById($schoolId);
        if ($school === null || ! $school->is_active) {
            throw new NotFoundHttpException('Không tìm thấy thông tin trường học đang hoạt động.');
        }

        $keyPrefix = sprintf('schools/%d/students/%d/avatar', $schoolId, (int) $student->id);
        $defaultFileName = $dto->fileName ?? sprintf('student-%d-avatar', (int) $student->id);

        return $this->repositories->transaction(function () use ($user, $student, $schoolId, $keyPrefix, $defaultFileName, $dto): StudentAvatarUploadUrlResponseDto {
            $presigned = $this->fileStorageService->createPresignedUploadForResource(
                schoolId: $schoolId,
                userId: (int) $user->id,
                category: ImageUpload::CATEGORY_AVATAR,
                keyPrefix: $keyPrefix,
                originalName: $defaultFileName,
                mimeType: $dto->contentType,
                fileSize: $dto->fileSize,
                visibility: ImageUpload::VISIBILITY_PRIVATE,
            );

            $this->repositories->students()->updateProfile($student, [
                'avatar_upload_id' => $presigned->id,
                'updated_by' => (int) $user->id,
            ]);

            return new StudentAvatarUploadUrlResponseDto(
                id: $presigned->id,
                uploadId: $presigned->uploadId,
                presignedUrl: $presigned->uploadUrl,
                method: $presigned->method,
                objectKey: $presigned->objectKey,
                expiresAt: $presigned->expiresAt,
                requiredHeaders: $presigned->headers,
            );
        });
    }

    /**
     * Verify magic bytes via league/mime-type-detection if PENDING and return a presigned GET URL for student avatar.
     */
    public function getAvatarDownloadUrl(
        User $user,
        PresignedDownloadRequestDto $dto
    ): PresignedDownloadResponseDto {
        $schoolId = $this->resolveSchoolId($user);
        $student = $this->repositories->students()->findProfileByUserId((int) $user->id, $schoolId);

        if ($student === null) {
            throw new NotFoundHttpException('Không tìm thấy hồ sơ sinh viên.');
        }

        $avatarUpload = $student->avatarUpload;
        if ($student->avatar_upload_id === null || $avatarUpload === null) {
            throw new NotFoundHttpException('Sinh viên chưa cập nhật ảnh đại diện.');
        }

        return $this->fileStorageService->generateDownloadUrlForRecord(
            record: $avatarUpload,
            actorUserId: (int) $user->id,
            disposition: $dto->disposition,
        );
    }

    private function resolveSchoolId(User $user): int
    {
        return (int) ($user->getAttribute('jwt_school_id') ?: $user->school_id);
    }

    private function mapToResponseDto(Student $student, User $fallbackUser): StudentProfileResponseDto
    {
        $profileUser = $student->user ?? $fallbackUser;
        $avatarUrl = $student->avatarUpload !== null
            ? $this->fileStorageService->tryGenerateSingleDownloadUrl($student->avatarUpload)
            : null;

        return new StudentProfileResponseDto(
            id: (int) $student->id,
            studentCode: (string) $student->student_code,
            fullName: (string) $profileUser->full_name,
            gender: $student->gender,
            dateOfBirth: $student->date_of_birth?->format('Y-m-d'),
            citizenIdNumber: $student->citizen_id_number,
            email: (string) $profileUser->email,
            phone: $profileUser->phone,
            address: $student->address,
            avatarUrl: $avatarUrl,
            className: $student->administrativeclass,
            major: $student->major,
            degreeLevel: $student->degreelevel,
            trainingType: $student->trainingtype,
            departmentId: $student->department_id !== null ? (int) $student->department_id : null,
            departmentName: $student->department?->name,
            enrollmentYear: $student->enrollment_date?->year,
            enrollmentStatus: (string) $student->enrollment_status,
            schoolName: $student->school?->name,
        );
    }
}
