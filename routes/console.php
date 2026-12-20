<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('portal:due-reminders')->dailyAt('08:00');
Schedule::command('portal:purge-files')->dailyAt('02:30');
Schedule::command('auth:clear-resets')->daily();
