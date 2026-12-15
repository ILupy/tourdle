<?php

namespace App\Enums;

use Carbon\CarbonImmutable;

/**
 * The span a ranking covers: all time (the total points), this week
 * (from Monday on) or this month.
 */
enum LeaderboardPeriod: string
{
    case AllTime = 'all';
    case Month = 'month';
    case Week = 'week';

    public function label(): string
    {
        return match ($this) {
            self::AllTime => 'Tüm zamanlar',
            self::Month => 'Bu ay',
            self::Week => 'Bu hafta',
        };
    }

    /**
     * Get the first and last day of the period (null for all time).
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}|null
     */
    public function range(): ?array
    {
        return match ($this) {
            self::AllTime => null,
            self::Month => [today()->startOfMonth(), today()],
            self::Week => [today()->startOfWeek(CarbonImmutable::MONDAY), today()],
        };
    }
}
