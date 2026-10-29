<?php

namespace App\Models;

use App\Enums\GameStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'word_id', 'game_date', 'attempts', 'guesses', 'status', 'is_catch_up', 'tordi_used', 'revealed_positions', 'shells_earned', 'sentence_word_id', 'sentence_id', 'sentence_correct'])]
class GameLog extends Model
{
    use HasFactory;

    /**
     * Bonus shells for completing the review sentence correctly.
     */
    public const SENTENCE_BONUS_SHELLS = 10;

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'attempts' => 0,
        'status' => 'in_progress',
        'is_catch_up' => false,
        'tordi_used' => false,
        'shells_earned' => 0,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'game_date' => 'date',
            'status' => GameStatus::class,
            'guesses' => 'array',
            'is_catch_up' => 'boolean',
            'tordi_used' => 'boolean',
            'revealed_positions' => 'array',
            'sentence_correct' => 'boolean',
        ];
    }

    /**
     * Scope a query to the games played on their own day (not caught up later).
     *
     * @param  \Illuminate\Database\Eloquent\Builder<GameLog>  $query
     */
    public function scopeDaily(\Illuminate\Database\Eloquent\Builder $query): void
    {
        $query->where('is_catch_up', false);
    }

    /**
     * Determine if the game has been completed.
     */
    public function isFinished(): bool
    {
        return $this->status !== GameStatus::InProgress;
    }

    /**
     * Get all shells earned with this game, including the sentence bonus.
     */
    public function totalShells(): int
    {
        return $this->shells_earned + ($this->sentence_correct ? self::SENTENCE_BONUS_SHELLS : 0);
    }

    /**
     * Get the word asked in the sentence completion review.
     */
    public function sentenceWord(): BelongsTo
    {
        return $this->belongsTo(Word::class, 'sentence_word_id');
    }

    /**
     * Get the sentence asked in the review (null means the word's example).
     */
    public function sentence(): BelongsTo
    {
        return $this->belongsTo(Sentence::class);
    }

    /**
     * Get the user that owns the game log.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the word that was played in the game log.
     */
    public function word(): BelongsTo
    {
        return $this->belongsTo(Word::class);
    }
}
