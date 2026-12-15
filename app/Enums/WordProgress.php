<?php

namespace App\Enums;

use App\Models\GameLog;
use App\Models\Word;
use Carbon\CarbonInterface;

/**
 * What a student did with the word of a day, as the teacher follows it up.
 */
enum WordProgress: string
{
    case Won = 'won';
    case Lost = 'lost';
    case Unfinished = 'unfinished';
    case Skipped = 'skipped';
    case NotPlayedYet = 'not_played_yet';
    case NotRegistered = 'not_registered';

    /**
     * Work out the progress from the student's game of the word (if any).
     */
    public static function of(Word $word, ?GameLog $gameLog, CarbonInterface $registeredAt): self
    {
        return match (true) {
            $gameLog?->status === GameStatus::Won => self::Won,
            $gameLog?->status === GameStatus::Lost => self::Lost,
            $gameLog !== null => self::Unfinished,
            $word->publish_date->lt($registeredAt->copy()->startOfDay()) => self::NotRegistered,
            $word->publish_date->isToday() => self::NotPlayedYet,
            default => self::Skipped,
        };
    }

    /**
     * Determine if the student did the word (found it or used up the attempts).
     */
    public function isDone(): bool
    {
        return $this === self::Won || $this === self::Lost;
    }

    public function label(): string
    {
        return match ($this) {
            self::Won => 'Buldu',
            self::Lost => 'Bulamadı',
            self::Unfinished => 'Yarım bıraktı',
            self::Skipped => 'Atladı',
            self::NotPlayedYet => 'Henüz oynamadı',
            self::NotRegistered => 'Kayıt öncesi',
        };
    }

    /**
     * Get the pixel art icon (resources/pixel/icons) of the progress.
     */
    public function icon(): string
    {
        return match ($this) {
            self::Won => 'check',
            self::Lost => 'cross',
            self::Unfinished => 'hourglass',
            self::Skipped => 'moon',
            self::NotPlayedYet => 'clock',
            self::NotRegistered => 'lock',
        };
    }

    /**
     * Get the cell classes used to show the progress.
     */
    public function cellClasses(): string
    {
        return match ($this) {
            self::Won => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300',
            self::Lost => 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-300',
            self::Unfinished => 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300',
            self::Skipped => 'bg-zinc-100 text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400',
            self::NotPlayedYet => 'bg-blue-50 text-blue-700 dark:bg-blue-950 dark:text-blue-300',
            self::NotRegistered => 'bg-transparent text-zinc-300 dark:text-zinc-600',
        };
    }
}
