<?php

namespace App\Actions;

use App\Models\GameLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ResetTodayGame
{
    /**
     * Delete the user's game for today's word and take back the shells earned.
     *
     * @return GameLog|null The deleted game log, or null when there was nothing to reset.
     */
    public function handle(User $user): ?GameLog
    {
        return DB::transaction(function () use ($user): ?GameLog {
            $gameLog = GameLog::whereBelongsTo($user)
                ->whereHas('word', fn ($query) => $query->whereDate('publish_date', today()))
                ->lockForUpdate()
                ->first();

            if (! $gameLog) {
                return null;
            }

            $user->takeBackShells($gameLog->totalShells());

            $gameLog->delete();

            return $gameLog;
        });
    }
}
