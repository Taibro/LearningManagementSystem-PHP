<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('lms:recover-stale-timetable-jobs')->everyFiveMinutes();
Schedule::command('lms:finalize-daily-attendance')->dailyAt('23:00');
