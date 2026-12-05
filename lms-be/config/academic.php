<?php

return [
    'max_semester_teacher_periods' => (int) env('LMS_MAX_TEACHER_PERIODS', 270),
    'max_student_credits_per_semester' => (int) env('LMS_MAX_STUDENT_CREDITS', 25),
    'student_lock_ttl_seconds' => (int) env('LMS_ENROLL_LOCK_TTL', 10),
    'weekly_schedule_cache_ttl_seconds' => (int) env('LMS_WEEKLY_SCHEDULE_CACHE_TTL', 900),
    'timezone' => env('LMS_ACADEMIC_TIMEZONE', 'Asia/Ho_Chi_Minh'),
    'slot_store_driver' => env('LMS_SLOT_STORE_DRIVER', 'redis'),
    'redis_connection' => env('LMS_SLOT_REDIS_CONNECTION', 'default'),
];
