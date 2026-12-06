<?php

use App\Http\Controllers\Academic\AcademicCatalogController;
use App\Http\Controllers\Academic\AttendanceController;
use App\Http\Controllers\Academic\AttendanceManagementController;
use App\Http\Controllers\Academic\ClassGradeController;
use App\Http\Controllers\Academic\ClassMaterialController;
use App\Http\Controllers\Academic\CourseClassController;
use App\Http\Controllers\Academic\CourseRegistrationController;
use App\Http\Controllers\Academic\EvaluationController;
use App\Http\Controllers\Academic\StudentAcademicController;
use App\Http\Controllers\Academic\WaitlistController;
use App\Http\Controllers\Academic\WeeklyScheduleController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Chat\ClassChatController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\Internal\TimetableWebhookController;
use App\Http\Controllers\Lecturer\LecturerAiChatbotController;
use App\Http\Controllers\Lecturer\LecturerPortalController;
use App\Http\Controllers\Notification\NotificationController;
use App\Http\Controllers\Notification\UserDeviceController;
use App\Http\Controllers\SchoolAdmin\BatchTimetableController;
use App\Http\Controllers\SchoolAdmin\SchoolAdminAiChatbotController;
use App\Http\Controllers\SchoolAdmin\SchoolAdminPortalController;
use App\Http\Controllers\Storage\FileUploadController;
use App\Http\Controllers\Student\AiChatbotController;
use App\Http\Controllers\Student\StudentProfileController;
use App\Http\Middleware\TenantReadCacheMiddleware;
use Illuminate\Broadcasting\BroadcastController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Versioned API Routes (e.g. /api/{version}/health, /api/{version}/auth/login)
|--------------------------------------------------------------------------
*/
Route::prefix('{version}')->where(['version' => 'v[0-9]+'])->middleware(['throttle:api', TenantReadCacheMiddleware::class])->group(function () {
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
            Route::post('/change-password', [AuthController::class, 'changePassword'])->name('version.auth.change-password');
        });
    });

    Route::middleware('auth:api')->group(function () {
        Route::get('/semesters', [AcademicCatalogController::class, 'semesters'])->name('version.semesters.index');
        Route::get('/courses', [AcademicCatalogController::class, 'courses'])->name('version.courses.index');
        Route::get('/branches', [AcademicCatalogController::class, 'branches'])->name('version.branches.index');
        Route::get('/rooms', [AcademicCatalogController::class, 'rooms'])->name('version.rooms.index');
        Route::get('/teachers', [AcademicCatalogController::class, 'teachers'])->middleware('role:SCHOOL_ADMIN')->name('version.teachers.index');
    });

    Route::prefix('student')
        ->middleware(['auth:api', 'role:STUDENT'])
        ->group(function () {
            Route::get('/overview', [StudentAcademicController::class, 'overview'])->name('version.student.overview');
            Route::get('/profile', [StudentProfileController::class, 'show'])->name('version.student.profile.show');
            Route::put('/profile', [StudentProfileController::class, 'update'])->name('version.student.profile.update');
            Route::post('/profile/avatar/upload-url', [StudentProfileController::class, 'getAvatarUploadUrl'])->name('version.student.profile.avatar.upload-url');
            Route::get('/profile/avatar/download-url', [StudentProfileController::class, 'getAvatarDownloadUrl'])->name('version.student.profile.avatar.download-url');

            Route::prefix('ai-chat')->group(function () {
                Route::get('/history', [AiChatbotController::class, 'history'])->name('version.student.ai-chat.history');
                Route::post('/', [AiChatbotController::class, 'ask'])->middleware('throttle:ai-chat')->name('version.student.ai-chat.ask');
                Route::delete('/history', [AiChatbotController::class, 'clearHistory'])->name('version.student.ai-chat.clear');
            });
        });

    Route::prefix('academic')
        ->middleware(['auth:api', 'role:STUDENT'])
        ->group(function () {
            Route::get('/grades', [StudentAcademicController::class, 'grades'])->name('version.academic.grades');
            Route::get('/conduct', [StudentAcademicController::class, 'conduct'])->name('version.academic.conduct');
            Route::get('/scholarships', [StudentAcademicController::class, 'scholarships'])->name('version.academic.scholarships');
            Route::get('/achievements', [StudentAcademicController::class, 'achievements'])->name('version.academic.achievements');
            Route::get('/curriculum', [StudentAcademicController::class, 'curriculum'])->name('version.academic.curriculum');
        });

    Route::prefix('evaluations')
        ->middleware(['auth:api', 'role:STUDENT'])
        ->group(function () {
            Route::get('/', [EvaluationController::class, 'index'])->name('version.evaluations.index');
            Route::post('/', [EvaluationController::class, 'store'])->name('version.evaluations.store');
        });

    Route::prefix('classes')
        ->middleware('auth:api')
        ->group(function () {
            Route::get('/', [AcademicCatalogController::class, 'classes'])->name('version.classes.index');
            Route::middleware('role:SCHOOL_ADMIN')->group(function () {
                Route::post('/', [CourseClassController::class, 'store'])->name('version.classes.store');
                Route::post('/{classId}/cancel', [AcademicCatalogController::class, 'cancelClass'])->name('version.classes.cancel');
            });

            Route::get('/{classId}/grades', [ClassGradeController::class, 'index'])->middleware('role:LECTURER,SCHOOL_ADMIN')->name('version.classes.grades.index');
            Route::put('/{classId}/grades', [ClassGradeController::class, 'bulkUpdate'])->middleware('role:LECTURER')->name('version.classes.grades.update');
            Route::post('/{classId}/grades/lock', [ClassGradeController::class, 'lock'])->middleware('role:LECTURER')->name('version.classes.grades.lock');

            Route::get('/{classId}/materials', [ClassMaterialController::class, 'index'])->middleware('role:STUDENT,LECTURER,SCHOOL_ADMIN')->name('version.classes.materials.index');
            Route::post('/{classId}/materials', [ClassMaterialController::class, 'store'])->middleware('role:LECTURER')->name('version.classes.materials.store');
            Route::delete('/{classId}/materials/{materialId}', [ClassMaterialController::class, 'destroy'])->middleware('role:LECTURER')->name('version.classes.materials.destroy');
        });

    Route::prefix('course-registrations')
        ->middleware(['auth:api', 'role:STUDENT'])
        ->group(function () {
            Route::get('/', [CourseRegistrationController::class, 'index'])->name('version.course-registrations.index');
            Route::get('/enrolled', [AcademicCatalogController::class, 'enrolledRegistrations'])->name('version.course-registrations.enrolled');
            Route::post('/waitlist', [WaitlistController::class, 'store'])->name('version.course-registrations.waitlist.store');
            Route::delete('/waitlist/{classId}', [WaitlistController::class, 'destroy'])->name('version.course-registrations.waitlist.destroy');
            Route::middleware('throttle:course-registration')->group(function () {
                Route::post('/', [CourseRegistrationController::class, 'store'])->name('version.course-registrations.store');
                Route::delete('/{classId}', [CourseRegistrationController::class, 'destroy'])->name('version.course-registrations.destroy');
            });
        });

    Route::prefix('schedules')
        ->middleware(['auth:api', 'role:STUDENT,LECTURER'])
        ->group(function () {
            Route::get('/weekly', [WeeklyScheduleController::class, 'weekly'])->name('version.schedules.weekly');
            Route::get('/progress', [AcademicCatalogController::class, 'scheduleProgress'])->name('version.schedules.progress');
            Route::get('/next-class', [AcademicCatalogController::class, 'nextClass'])->middleware('role:STUDENT')->name('version.schedules.next-class');
        });

    Route::prefix('attendance')
        ->middleware('auth:api')
        ->group(function () {
            Route::get('/schedules/{scheduleId}/records', [AttendanceManagementController::class, 'records'])
                ->middleware('role:LECTURER,SCHOOL_ADMIN')
                ->name('version.attendance.records.index');
            Route::put('/schedules/{scheduleId}/records/bulk', [AttendanceManagementController::class, 'bulkUpsert'])
                ->middleware('role:LECTURER')
                ->name('version.attendance.records.bulk');
            Route::get('/summary', [AttendanceManagementController::class, 'summary'])
                ->middleware('role:STUDENT,LECTURER')
                ->name('version.attendance.summary');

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

    Route::prefix('lecturer')
        ->middleware(['auth:api', 'role:LECTURER'])
        ->group(function () {
            Route::get('/profile', [LecturerPortalController::class, 'profile'])->name('version.lecturer.profile.show');
            Route::put('/profile', [LecturerPortalController::class, 'updateProfile'])->name('version.lecturer.profile.update');
            Route::get('/dashboard/stats', [LecturerPortalController::class, 'dashboardStats'])->name('version.lecturer.dashboard.stats');
            Route::get('/declarations', [LecturerPortalController::class, 'declarations'])->name('version.lecturer.declarations.index');
            Route::post('/declarations', [LecturerPortalController::class, 'storeDeclaration'])->name('version.lecturer.declarations.store');
            Route::get('/salaries', [LecturerPortalController::class, 'salaries'])->name('version.lecturer.salaries.index');
            Route::get('/evaluations/dashboard', [EvaluationController::class, 'lecturerDashboard'])->name('version.lecturer.evaluations.dashboard');

            Route::prefix('ai-chat')->group(function () {
                Route::get('/history', [LecturerAiChatbotController::class, 'history'])->name('version.lecturer.ai-chat.history');
                Route::post('/', [LecturerAiChatbotController::class, 'ask'])->middleware('throttle:ai-chat')->name('version.lecturer.ai-chat.ask');
                Route::delete('/history', [LecturerAiChatbotController::class, 'clearHistory'])->name('version.lecturer.ai-chat.clear');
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
            Route::get('/dashboard/stats', [SchoolAdminPortalController::class, 'dashboardStats'])->name('version.school-admin.dashboard.stats');

            Route::get('/departments', [SchoolAdminPortalController::class, 'departments']);
            Route::post('/departments', [SchoolAdminPortalController::class, 'storeDepartment']);
            Route::put('/departments/{id}', [SchoolAdminPortalController::class, 'updateDepartment']);
            Route::delete('/departments/{id}', [SchoolAdminPortalController::class, 'destroyDepartment']);

            Route::get('/school-branches', [SchoolAdminPortalController::class, 'branches']);
            Route::post('/school-branches', [SchoolAdminPortalController::class, 'storeBranch']);
            Route::put('/school-branches/{id}', [SchoolAdminPortalController::class, 'updateBranch']);
            Route::delete('/school-branches/{id}', [SchoolAdminPortalController::class, 'destroyBranch']);

            Route::get('/rooms', [SchoolAdminPortalController::class, 'rooms']);
            Route::post('/rooms', [SchoolAdminPortalController::class, 'storeRoom']);
            Route::put('/rooms/{id}', [SchoolAdminPortalController::class, 'updateRoom']);
            Route::delete('/rooms/{id}', [SchoolAdminPortalController::class, 'destroyRoom']);

            Route::get('/academic-years', [SchoolAdminPortalController::class, 'academicYears']);
            Route::post('/academic-years', [SchoolAdminPortalController::class, 'storeAcademicYear']);
            Route::put('/academic-years/{id}', [SchoolAdminPortalController::class, 'updateAcademicYear']);
            Route::delete('/academic-years/{id}', [SchoolAdminPortalController::class, 'destroyAcademicYear']);

            Route::get('/semesters', [SchoolAdminPortalController::class, 'semesters']);
            Route::post('/semesters', [SchoolAdminPortalController::class, 'storeSemester']);
            Route::put('/semesters/{id}', [SchoolAdminPortalController::class, 'updateSemester']);
            Route::delete('/semesters/{id}', [SchoolAdminPortalController::class, 'destroySemester']);

            Route::get('/courses', [SchoolAdminPortalController::class, 'courses']);
            Route::post('/courses', [SchoolAdminPortalController::class, 'storeCourse']);
            Route::put('/courses/{id}', [SchoolAdminPortalController::class, 'updateCourse']);
            Route::delete('/courses/{id}', [SchoolAdminPortalController::class, 'destroyCourse']);

            Route::get('/roles', [SchoolAdminPortalController::class, 'roles']);
            Route::get('/users', [SchoolAdminPortalController::class, 'users']);
            Route::post('/users', [SchoolAdminPortalController::class, 'storeUser']);
            Route::put('/users/{id}', [SchoolAdminPortalController::class, 'updateUser']);
            Route::post('/users/{id}/reset-password', [SchoolAdminPortalController::class, 'resetUserPassword']);
            Route::patch('/users/{id}/status', [SchoolAdminPortalController::class, 'updateUserStatus']);
            Route::delete('/users/{id}', [SchoolAdminPortalController::class, 'destroyUser']);

            Route::get('/students', [SchoolAdminPortalController::class, 'students']);
            Route::get('/students/{id}/detail', [SchoolAdminPortalController::class, 'studentDetail']);
            Route::post('/students', [SchoolAdminPortalController::class, 'storeStudent']);
            Route::put('/students/{id}', [SchoolAdminPortalController::class, 'updateStudent']);
            Route::post('/students/{id}/reset-password', [SchoolAdminPortalController::class, 'resetStudentPassword']);
            Route::delete('/students/{id}', [SchoolAdminPortalController::class, 'destroyStudent']);

            Route::get('/teachers', [SchoolAdminPortalController::class, 'teachers']);
            Route::post('/teachers', [SchoolAdminPortalController::class, 'storeTeacher']);
            Route::put('/teachers/{id}', [SchoolAdminPortalController::class, 'updateTeacher']);
            Route::delete('/teachers/{id}', [SchoolAdminPortalController::class, 'destroyTeacher']);

            Route::put('/classes/{id}', [SchoolAdminPortalController::class, 'updateClass']);
            Route::delete('/classes/{id}', [SchoolAdminPortalController::class, 'destroyClass']);

            Route::get('/schedules', [SchoolAdminPortalController::class, 'schedules']);
            Route::post('/schedules', [SchoolAdminPortalController::class, 'storeSchedule']);
            Route::put('/schedules/{id}', [SchoolAdminPortalController::class, 'updateSchedule']);
            Route::delete('/schedules/{id}', [SchoolAdminPortalController::class, 'destroySchedule']);

            Route::get('/enrollments', [SchoolAdminPortalController::class, 'enrollments']);
            Route::post('/enrollments', [SchoolAdminPortalController::class, 'storeEnrollment']);
            Route::put('/enrollments/{id}', [SchoolAdminPortalController::class, 'updateEnrollment']);
            Route::delete('/enrollments/{id}', [SchoolAdminPortalController::class, 'destroyEnrollment']);

            Route::post('/attendance', [SchoolAdminPortalController::class, 'storeAttendance']);
            Route::put('/attendance/{id}', [SchoolAdminPortalController::class, 'updateAttendance']);
            Route::delete('/attendance/{id}', [SchoolAdminPortalController::class, 'destroyAttendance']);

            Route::get('/grades', [SchoolAdminPortalController::class, 'gradeSummaries']);
            Route::post('/grades/recalculate', [SchoolAdminPortalController::class, 'recalculateGrades']);
            Route::put('/grades/{id}', [SchoolAdminPortalController::class, 'updateGradeSummary']);

            Route::get('/notifications', [SchoolAdminPortalController::class, 'adminNotifications']);
            Route::post('/notifications/broadcast', [SchoolAdminPortalController::class, 'broadcastNotification']);
            Route::delete('/notifications/{id}', [SchoolAdminPortalController::class, 'destroyNotification']);

            Route::get('/settings', [SchoolAdminPortalController::class, 'schoolSettings']);
            Route::put('/settings', [SchoolAdminPortalController::class, 'updateSchoolSettings']);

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

            Route::prefix('ai-chat')->group(function () {
                Route::get('/history', [SchoolAdminAiChatbotController::class, 'history'])->name('version.school-admin.ai-chat.history');
                Route::post('/', [SchoolAdminAiChatbotController::class, 'ask'])->middleware('throttle:ai-chat')->name('version.school-admin.ai-chat.ask');
                Route::delete('/history', [SchoolAdminAiChatbotController::class, 'clearHistory'])->name('version.school-admin.ai-chat.clear');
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
