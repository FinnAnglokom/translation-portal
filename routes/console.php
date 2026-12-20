<?php

use Illuminate\Support\Facades\Schedule;

$timezone = config('portal.schedule_timezone');

Schedule::command('portal:due-reminders')->dailyAt('08:00')->timezone($timezone);
Schedule::command('portal:purge-files')->dailyAt('02:30')->timezone($timezone);
Schedule::command('auth:clear-resets')->daily()->timezone($timezone);
