<?php

namespace App\Actions;

use App\Models\Word;
use Illuminate\Support\Facades\DB;

class SwapTodayWord
{
    /**
     * Swap today's word with the given word, or with a random upcoming word
     * that has not been played yet.
     *
     * @return Word|null The new word of the day, or null when no word is available.
     */
    public function handle(?Word $chosen = null): ?Word
    {
        return DB::transaction(function () use ($chosen): ?Word {
            $replacement = $chosen
                ? Word::whereKey($chosen->getKey())->whereDate('publish_date', '!=', today())->lockForUpdate()->first()
                : Word::whereDate('publish_date', '>', today())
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
