<?php

use Illuminate\Foundation\Inspiring;
use App\Models\LoginActivity;
use App\Models\PasswordResetCode;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Password reset codes are deleted after 24 hours, login records after 180 days.
Schedule::command('model:prune', ['--model' => [PasswordResetCode::class, LoginActivity::class]])->hourly();
