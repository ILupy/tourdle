<?php

use App\Models\ActivityLog;
use App\Models\LoginActivity;
use App\Models\PasswordResetCode;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Password reset codes are deleted after 24 hours, login records after 180 days, log lines after a year.
// At :15 past the hour: away from the midnight rush, and still hit by a cron that runs every 15 minutes (shared hosting).
Schedule::command('model:prune', ['--model' => [PasswordResetCode::class, LoginActivity::class, ActivityLog::class]])->hourlyAt(15);

// Demo players play today's word at their own time of day (see SimulateDemoPlayer).
Schedule::command('tourdle:play-demo')->everyFiveMinutes()->withoutOverlapping();
