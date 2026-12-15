<?php

namespace App\Console\Commands;

use App\Actions\ResetTodayGame as ResetTodayGameAction;
use App\Enums\ActivityEvent;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('tourdle:reset-today {student_no : Student number of the player}')]
#[Description('Reset a player\'s game for today (for testing) and take back the shells earned')]
class ResetTodayGame extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(ResetTodayGameAction $resetTodayGame): int
    {
        $user = User::firstWhere('student_no', $this->argument('student_no'));

        if (! $user) {
            $this->components->error("{$this->argument('student_no')} numaralı kullanıcı bulunamadı.");

            return self::FAILURE;
        }

        $gameLog = $resetTodayGame->handle($user);

        if (! $gameLog) {
            $this->components->info('Bugün için sıfırlanacak bir oyun yok, oynamaya hazır.');

            return self::SUCCESS;
        }

        ActivityLog::record(ActivityEvent::TodayGameReset, "{$user->name_surname} ({$user->student_no}) için bugünkü oyun komut satırından sıfırlandı; {$gameLog->totalShells()} Shells geri alındı.", $user);

        $this->components->info("{$user->name_surname} için bugünkü oyun sıfırlandı ({$gameLog->totalShells()} Shells geri alındı).");

        return self::SUCCESS;
    }
}
