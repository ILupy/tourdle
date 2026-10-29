<?php

namespace App\Actions;

use App\Models\Word;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class CloseScheduleGap
{
    /**
     * Close the gap left on the given day by moving the words that follow it
     * back by one day, keeping their order. Only the uninterrupted run of days
     * right after the gap is shifted; words that were already played (and the
     * optionally given word) keep their day and the others move around them.
     *
     * @return int The number of words that were moved.
     */
    public function handle(CarbonInterface $gapDate, ?int $exceptWordId = null): int
    {
        if ($gapDate->startOfDay()->lt(today())) {
            return 0;
        }

        return DB::transaction(function () use ($gapDate, $exceptWordId): int {
            $followingWords = Word::whereDate('publish_date', '>', $gapDate)
                ->withCount('gameLogs')
                ->orderBy('publish_date')
                ->lockForUpdate()
                ->get();

            $freeDate = $gapDate->startOfDay();
            $expectedDate = $freeDate->addDay();
            $moved = 0;

            foreach ($followingWords as $word) {
                if (! $word->publish_date->isSameDay($expectedDate)) {
                    break;
                }

                $expectedDate = $expectedDate->addDay();

                if ($word->game_logs_count > 0 || $word->id === $exceptWordId) {
                    continue;
                }

                $previousDate = $word->publish_date;
                $word->update(['publish_date' => $freeDate]);
                $freeDate = $previousDate;
                $moved++;
            }

            return $moved;
        });
    }
}
