<?php

use App\Models\LoginActivity;
use App\Models\PasswordResetCode;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Password reset codes are deleted after 24 hours, login records after 180 days.
// At :17 past the hour, so it never runs together with the midnight rush.
Schedule::command('model:prune', ['--model' => [PasswordResetCode::class, LoginActivity::class]])->hourlyAt(17);

// Demo players play today's word at their own time of day (see SimulateDemoPlayer).
Schedule::command('tourdle:play-demo')->everyFiveMinutes()->withoutOverlapping();
