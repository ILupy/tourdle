<?php

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;

it('keeps students signed in for a week so they do not all log in at midnight', function () {
    // The default (without SESSION_LIFETIME in .env) and the example .env both say a week.
    expect(file_get_contents(config_path('session.php')))->toContain("env('SESSION_LIFETIME', 10080)")
        ->and(file_get_contents(base_path('.env.example')))->toContain("SESSION_LIFETIME=10080\n")
        ->and(config('session.expire_on_close'))->toBeFalse();
});

it('runs no scheduled job at midnight', function () {
    $midnight = today()->setTime(0, 0);
    $this->travelTo($midnight);

    $due = collect(app(Schedule::class)->events())
        ->filter(fn (Event $event): bool => $event->isDue(app()))
        ->map(fn (Event $event): string => $event->command)
        ->filter(fn (string $command): bool => ! str_contains($command, 'tourdle:play-demo'))
        ->values();

    expect($due->all())->toBe([]);
});

it('still prunes old reset codes and login records every hour', function () {
    $this->travelTo(today()->setTime(3, 15));

    $prune = collect(app(Schedule::class)->events())
        ->first(fn (Event $event): bool => str_contains($event->command, 'model:prune'));

    expect($prune->isDue(app()))->toBeTrue()
        ->and($prune->expression)->toBe('15 * * * *');
});
