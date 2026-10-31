<?php

namespace App\Console\Commands;

use App\Actions\CreateDemoPlayers;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('tourdle:demo-students {--remove : Delete the demo players again}')]
#[Description('Add (or remove) demo players that play the game by themselves')]
class DemoStudents extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(CreateDemoPlayers $createDemoPlayers): int
    {
        if ($this->option('remove')) {
            $removed = User::demo()->delete();
            $this->components->info("{$removed} demo oyuncu silindi.");

            return self::SUCCESS;
        }

        $created = $createDemoPlayers->handle();

        $this->components->info("{$created} demo oyuncu eklendi. Kendi kendilerine oynamaları için zamanlayıcının (schedule:work / cron) çalışması gerekir.");

        return self::SUCCESS;
    }
}
