<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('lms:recover-stale-timetable-jobs')->everyFiveMinutes();
