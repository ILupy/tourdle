<?php

namespace App\Models;

use Database\Factories\GiftBoxFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * The daily gift box Tordi brings. Boxes come in three tiers along the 7 day
 * streak: a silver box on the 3rd day and a golden one (with points) on the 7th.
 *
 * @property int $id
 * @property int $user_id
 * @property Carbon $opened_on
 * @property int $shells
 * @property bool $is_golden
 * @property string $tier
 * @property int $streak
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class GiftBox extends Model
{
    /** @use HasFactory<GiftBoxFactory> */
    use HasFactory;

    /**
     * Every n-th day in a row the box is golden.
     */
    public const GOLDEN_EVERY = 7;

    /**
     * The day of every 7 day streak that brings a silver box.
     */
    public const SILVER_DAY = 3;

    public const TIERS = ['normal', 'silver', 'gold'];

    /**
     * Possible rewards of a normal box with their chance in percent.
     *
     * @var array<int, int>
     */
    public const REWARDS = [10 => 35, 15 => 25, 20 => 20, 30 => 12, 50 => 6, 100 => 2];

    /**
     * Possible rewards of a golden box with their chance in percent.
     *
     * @var array<int, int>
     */
    public const GOLDEN_REWARDS = [60 => 40, 80 => 35, 100 => 20, 150 => 5];

    /**
     * Possible rewards of a silver box with their chance in percent.
     *
     * @var array<int, int>
     */
    public const SILVER_REWARDS = [25 => 40, 30 => 30, 40 => 20, 60 => 10];

    protected $fillable = ['user_id', 'opened_on', 'shells', 'is_golden', 'tier', 'streak'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'opened_on' => 'date',
            'shells' => 'integer',
            'is_golden' => 'boolean',
            'streak' => 'integer',
        ];
    }

    /**
     * Pick the reward of a box tier for a roll between 1 and 100.
     */
    public static function rewardFor(int $roll, string $tier = 'normal'): int
    {
        $rewards = match ($tier) {
            'gold' => self::GOLDEN_REWARDS,
            'silver' => self::SILVER_REWARDS,
            default => self::REWARDS,
        };

        $limit = 0;

        foreach ($rewards as $shells => $chance) {
            $limit += $chance;

            if ($roll <= $limit) {
                return $shells;
            }
        }

        // Unreachable while every reward table adds up to 100 (tested).
        return array_key_first($rewards); // @codeCoverageIgnore
    }

    /**
     * Get the tier of the box opened on the given day of the streak.
     */
    public static function tierForStreak(int $streak): string
    {
        return match ((($streak - 1) % self::GOLDEN_EVERY) + 1) {
            self::GOLDEN_EVERY => 'gold',
            self::SILVER_DAY => 'silver',
            default => 'normal',
        };
    }

    public static function isGoldenStreak(int $streak): bool
    {
        return self::tierForStreak($streak) === 'gold';
    }

    /**
     * Get the player.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
