<?php

use App\Http\Controllers\Academic\AttendanceController;
use App\Http\Controllers\Academic\CourseClassController;
use App\Http\Controllers\Academic\CourseRegistrationController;
use App\Http\Controllers\Academic\WeeklyScheduleController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Chat\ClassChatController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\Internal\TimetableWebhookController;
use App\Http\Controllers\Notification\NotificationController;
use App\Http\Controllers\Notification\UserDeviceController;
use App\Http\Controllers\SchoolAdmin\BatchTimetableController;
use App\Http\Controllers\Storage\FileUploadController;
use App\Http\Controllers\Student\StudentProfileController;
use Illuminate\Broadcasting\BroadcastController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Versioned API Routes (e.g. /api/{version}/health, /api/{version}/auth/login)
|--------------------------------------------------------------------------
*/
Route::prefix('{version}')->where(['version' => 'v[0-9]+'])->middleware('throttle:api')->group(function () {
    Route::get('/health', HealthController::class)->name('version.health');
    Route::get('/schools/active', [AuthController::class, 'activeSchools'])->name('version.schools.active');

    Route::middleware('throttle:auth')->group(function () {
        Route::post('/login', [AuthController::class, 'login'])->name('version.login');
        Route::post('/register', [AuthController::class, 'register'])->name('version.register');
    });

    Route::post('/logout', [AuthController::class, 'logout'])->name('version.logout');

    Route::prefix('auth')->group(function () {
        Route::middleware('throttle:auth')->group(function () {
            Route::post('/login', [AuthController::class, 'login'])->name('version.auth.login');
            Route::post('/register', [AuthController::class, 'register'])->name('version.auth.register');
        });

        Route::post('/refresh', [AuthController::class, 'refresh'])->name('version.auth.refresh');
        Route::post('/logout', [AuthController::class, 'logout'])->name('version.auth.logout');
        Route::post('/2fa/setup', [AuthController::class, 'setup2fa'])->name('version.auth.2fa.setup');
        Route::post('/2fa/verify-setup', [AuthController::class, 'verifySetup2fa'])->name('version.auth.2fa.verify-setup');
        Route::post('/login/verify-2fa', [AuthController::class, 'verifyLogin2fa'])->name('version.auth.login.verify-2fa');

        Route::middleware('auth:api')->group(function () {
            Route::get('/me', [AuthController::class, 'me'])->name('version.auth.me');
        });
    });

    Route::prefix('student')
        ->middleware(['auth:api', 'role:STUDENT'])
        ->group(function () {
            Route::get('/profile', [StudentProfileController::class, 'show'])->name('version.student.profile.show');
            Route::put('/profile', [StudentProfileController::class, 'update'])->name('version.student.profile.update');
            Route::post('/profile/avatar/upload-url', [StudentProfileController::class, 'getAvatarUploadUrl'])->name('version.student.profile.avatar.upload-url');
            Route::get('/profile/avatar/download-url', [StudentProfileController::class, 'getAvatarDownloadUrl'])->name('version.student.profile.avatar.download-url');
        });

    Route::prefix('classes')
        ->middleware(['auth:api', 'role:SCHOOL_ADMIN'])
        ->group(function () {
            Route::post('/', [CourseClassController::class, 'store'])->name('version.classes.store');
        });

    Route::prefix('course-registrations')
        ->middleware(['auth:api', 'role:STUDENT'])
        ->group(function () {
            Route::get('/', [CourseRegistrationController::class, 'index'])->name('version.course-registrations.index');
            Route::middleware('throttle:course-registration')->group(function () {
                Route::post('/', [CourseRegistrationController::class, 'store'])->name('version.course-registrations.store');
                Route::delete('/{classId}', [CourseRegistrationController::class, 'destroy'])->name('version.course-registrations.destroy');
            });
        });

    Route::prefix('schedules')
        ->middleware(['auth:api', 'role:STUDENT,LECTURER'])
        ->group(function () {
            Route::get('/weekly', [WeeklyScheduleController::class, 'weekly'])->name('version.schedules.weekly');
        });

    Route::prefix('attendance')
        ->middleware('auth:api')
        ->group(function () {
            Route::middleware('role:LECTURER')->group(function () {
                Route::post('/schedules/{scheduleId}/qr-session', [AttendanceController::class, 'openQrSession'])
                    ->name('version.attendance.qr-session.open');
                Route::get('/schedules/{scheduleId}/qr-token', [AttendanceController::class, 'getQrToken'])
                    ->name('version.attendance.qr-token.show');
            });

            Route::middleware(['role:STUDENT', 'throttle:attendance-checkin'])->group(function () {
                Route::post('/check-in', [AttendanceController::class, 'checkIn'])
                    ->name('version.attendance.check-in');
            });
        });

    Route::prefix('uploads')
        ->middleware('auth:api')
        ->group(function () {
            Route::post('/presign', [FileUploadController::class, 'presignUpload'])->name('version.uploads.presign');
            Route::post('/{id}/confirm', [FileUploadController::class, 'confirm'])->whereNumber('id')->name('version.uploads.confirm');
            Route::get('/{id}/download-url', [FileUploadController::class, 'presignDownload'])->whereNumber('id')->name('version.uploads.download-url');
            Route::delete('/{id}', [FileUploadController::class, 'destroy'])->whereNumber('id')->name('version.uploads.destroy');
        });

    Route::post('/broadcasting/auth', [BroadcastController::class, 'authenticate'])
        ->middleware('auth:api')
        ->name('version.broadcasting.auth');

    Route::prefix('devices')
        ->middleware('auth:api')
        ->group(function () {
            Route::post('/register', [UserDeviceController::class, 'register'])->name('version.devices.register');
            Route::delete('/{deviceId}', [UserDeviceController::class, 'destroy'])->name('version.devices.destroy');
        });

    Route::prefix('notifications')
        ->middleware('auth:api')
        ->group(function () {
            Route::get('/', [NotificationController::class, 'index'])->name('version.notifications.index');
            Route::patch('/read-all', [NotificationController::class, 'markAllAsRead'])->name('version.notifications.read-all');
            Route::patch('/{notificationId}/read', [NotificationController::class, 'markAsRead'])->name('version.notifications.read');
        });

    Route::post('/internal/timetables/{jobId}/callback', [TimetableWebhookController::class, 'handleCallback'])
        ->whereNumber('jobId')
        ->name('version.internal.timetables.callback');

    Route::prefix('school-admin')
        ->middleware(['auth:api', 'role:SCHOOL_ADMIN'])
        ->group(function () {
            Route::post('/semesters/{semesterId}/batch-generate', [BatchTimetableController::class, 'generate'])
                ->name('version.school-admin.semesters.batch-generate');

            Route::prefix('timetable-jobs/{jobId}')->group(function () {
                Route::get('/', [BatchTimetableController::class, 'show'])->name('version.school-admin.timetable-jobs.show');
                Route::get('/drafts', [BatchTimetableController::class, 'drafts'])->name('version.school-admin.timetable-jobs.drafts');
                Route::put('/drafts/{itemId}', [BatchTimetableController::class, 'updateDraftItem'])
                    ->whereNumber('itemId')
                    ->name('version.school-admin.timetable-jobs.drafts.update');
                Route::post('/publish', [BatchTimetableController::class, 'publish'])->name('version.school-admin.timetable-jobs.publish');
                Route::delete('/', [BatchTimetableController::class, 'discard'])->name('version.school-admin.timetable-jobs.discard');
            });
        });

    Route::prefix('chat')
        ->middleware('auth:api')
        ->group(function () {
            Route::get('/conversations', [ClassChatController::class, 'conversations'])->name('version.chat.conversations.index');
            Route::get('/conversations/{conversationId}/messages', [ClassChatController::class, 'messages'])->name('version.chat.messages.index');
            Route::post('/conversations/{conversationId}/messages', [ClassChatController::class, 'sendMessage'])->name('version.chat.messages.store');
            Route::put('/conversations/{conversationId}/read', [ClassChatController::class, 'markAsRead'])->name('version.chat.read');
            Route::patch('/conversations/{conversationId}/mute', [ClassChatController::class, 'toggleMute'])->name('version.chat.mute');

            Route::post('/conversations/{conversationId}/attachments/presign', [ClassChatController::class, 'presignAttachment'])
                ->name('version.chat.attachments.presign');
            Route::post('/conversations/{conversationId}/attachments/{uploadId}/confirm', [ClassChatController::class, 'confirmAttachment'])
                ->whereNumber('uploadId')
                ->name('version.chat.attachments.confirm');
            Route::get('/conversations/{conversationId}/attachments/{uploadId}/download-url', [ClassChatController::class, 'downloadAttachment'])
                ->whereNumber('uploadId')
                ->name('version.chat.attachments.download-url');

            Route::delete('/messages/{messageId}', [ClassChatController::class, 'deleteMessage'])
                ->whereNumber('messageId')
                ->name('version.chat.messages.destroy');
        });

    Route::get('/user', function (Request $request) {
        return $request->user();
    })->middleware('auth:api')->name('version.user');
});
