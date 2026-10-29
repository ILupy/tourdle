<?php

namespace App\Listeners;

use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Http\Request;

class RecordLogin
{
    public function __construct(public Request $request) {}

    /**
     * Keep a login history so teachers can see when students use the app.
     */
    public function handle(Login $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        $event->user->loginActivities()->create([
            'ip_address' => $this->request->ip(),
            'user_agent' => mb_substr((string) $this->request->userAgent(), 0, 512),
            'remembered' => $event->remember,
            'logged_in_at' => now(),
        ]);

        $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
    }
}
