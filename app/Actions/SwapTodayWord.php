<?php

namespace App\Actions;

use App\Models\Word;
use Illuminate\Support\Facades\DB;

class SwapTodayWord
{
    /**
     * Swap today's word with a random upcoming word that has not been played yet.
     *
     * @return Word|null The new word of the day, or null when no upcoming word is available.
     */
    public function handle(): ?Word
    {
        return DB::transaction(function (): ?Word {
            $replacement = Word::whereDate('publish_date', '>', today())
                ->whereDoesntHave('gameLogs')
                ->inRandomOrder()
                ->lockForUpdate()
                ->first();

            if (! $replacement) {
                return null;
            }

            $currentWord = Word::whereDate('publish_date', today())->lockForUpdate()->first();
            $replacementDate = $replacement->publish_date;

            // publish_date is unique, so park the current word on a placeholder date first.
            $currentWord?->update(['publish_date' => '1900-01-01']);
            $replacement->update(['publish_date' => today()]);
            $currentWord?->update(['publish_date' => $replacementDate]);

            return $replacement;
        });
    }
}
