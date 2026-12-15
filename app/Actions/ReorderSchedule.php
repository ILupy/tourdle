<?php

namespace App\Actions;

use App\Models\Word;
use Illuminate\Support\Facades\DB;

class ReorderSchedule
{
    /**
     * Put the given words in a new order by sharing out their own days among
     * them: the first id gets the earliest of their days, and so on. Only
     * words of the coming days that nobody has played yet can move.
     *
     * @param  list<int>  $orderedWordIds
     * @return bool False when one of the words cannot move (nothing changes then).
     */
    public function handle(array $orderedWordIds): bool
    {
        return DB::transaction(function () use ($orderedWordIds): bool {
            $words = Word::whereKey($orderedWordIds)
                ->withCount('gameLogs')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $canMove = $words->count() === count($orderedWordIds)
                && $words->every(fn (Word $word): bool => $word->isMovable());

            if (! $canMove) {
                return false;
            }

            $dates = $words->pluck('publish_date')->sort()->values();

            // publish_date is unique: park the words on placeholder days first.
            foreach (array_values($orderedWordIds) as $index => $wordId) {
                $words[$wordId]->update(['publish_date' => today()->setDate(1900, 1, 1)->addDays($index)]);
            }

            foreach (array_values($orderedWordIds) as $index => $wordId) {
                $words[$wordId]->update(['publish_date' => $dates[$index]]);
            }

            return true;
        });
    }
}
