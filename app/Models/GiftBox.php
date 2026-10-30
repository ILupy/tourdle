<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The daily gift box Tordi brings: a few shells, more on every 7th day in a row.
 */
class GiftBox extends Model
{
    use HasFactory;

    /**
     * Every n-th day in a row the box is golden.
     */
    public const GOLDEN_EVERY = 7;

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

    protected $fillable = ['user_id', 'opened_on', 'shells', 'is_golden', 'streak'];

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
     * Pick the reward for a roll between 1 and 100.
     */
    public static function rewardFor(int $roll, bool $golden = false): int
    {
        $limit = 0;

        foreach ($golden ? self::GOLDEN_REWARDS : self::REWARDS as $shells => $chance) {
            $limit += $chance;

            if ($roll <= $limit) {
                return $shells;
            }
        }

        return array_key_first($golden ? self::GOLDEN_REWARDS : self::REWARDS);
    }

    public static function isGoldenStreak(int $streak): bool
    {
        return $streak % self::GOLDEN_EVERY === 0;
    }

    /**
     * Get the player.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
