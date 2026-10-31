<?php

namespace App\Console\Commands;

use App\Actions\SimulateDemoPlayer;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('tourdle:play-demo {--now : Let every active demo player play right away}')]
#[Description('Let the active demo players play today\'s word when it is their time')]
class PlayDemo extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(SimulateDemoPlayer $simulateDemoPlayer): int
    {
        $played = User::demo()->whereNull('disabled_at')->get()
            ->filter(fn (User $player): bool => $simulateDemoPlayer->handle($player, force: (bool) $this->option('now')) !== null)
            ->count();

        $this->components->info("{$played} demo oyuncu bugünün kelimesini oynadı.");

        return self::SUCCESS;
    }
}
