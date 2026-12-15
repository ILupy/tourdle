<?php

namespace App\Models;

use App\Enums\WordCategory;
use Database\Factories\WordFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $word
 * @property int $length
 * @property WordCategory|null $category
 * @property string|null $hint
 * @property string|null $translation
 * @property string|null $example
 * @property Carbon $publish_date
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read int|null $game_logs_count
 * @property int|null $plays_count Only with the teacher statistics (withCount).
 * @property int|null $wins_count Only with the teacher statistics (withCount).
 * @property int|null $tordi_count Only with the teacher statistics (withCount).
 * @property float|null $average_attempts Only with the teacher statistics (withAvg).
 * @property int|null $win_rate Only with the teacher statistics.
 */
class Word extends Model
{
    /** @use HasFactory<WordFactory> */
    use HasFactory;

    protected $fillable = ['word', 'length', 'category', 'hint', 'translation', 'example', 'publish_date'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'publish_date' => 'date',
            'category' => WordCategory::class,
        ];
    }

    /**
     * Keep the stored word normalized and its length in sync.
     */
    protected static function booted(): void
    {
        static::saving(function (Word $word): void {
            $word->word = static::normalize($word->word);
            $word->length = mb_strlen($word->word);
        });
    }

    /**
     * Determine if the word may still move to another day: it comes after
     * today and nobody has played it (needs the game_logs_count).
     */
    public function isMovable(): bool
    {
        return $this->publish_date->isAfter(today()) && $this->game_logs_count === 0;
    }

    /**
     * Uppercase an English word. Turkish keyboards produce "ı" / "İ" for the
     * I key, so both are mapped to the English "I".
     */
    public static function normalize(string $value): string
    {
        $value = str_replace(['ı', 'İ'], 'I', trim($value));

        return mb_strtoupper($value, 'UTF-8');
    }

    /**
     * Split a word into its (multibyte safe) letters.
     *
     * @return list<string>
     */
    public static function letters(string $value): array
    {
        return $value === '' ? [] : mb_str_split($value);
    }

    /**
     * Determine if the given value only contains English alphabet letters.
     */
    public static function isAlphabetic(string $value): bool
    {
        return preg_match('/^[A-Z]+$/', $value) === 1;
    }

    /**
     * Build a case-insensitive pattern that finds the word in a sentence,
     * also when it is written with a hyphen or space ("check-in" for CHECKIN).
     * With $allowSuffix, endings such as plural "s" are matched too.
     */
    public function sentencePattern(bool $allowSuffix = false): string
    {
        $letters = array_map(fn (string $letter): string => preg_quote($letter, '/'), static::letters($this->word));

        return '/\b('.implode('[- ]?', $letters).')'.($allowSuffix ? '(\w*)' : '\b').'/iu';
    }

    /**
     * Escape the sentence for HTML and wrap the word (and endings such as a
     * plural "s") in the given tag. The sentence is split before escaping, so
     * the highlight can never land inside an HTML entity.
     */
    public function highlightIn(string $sentence, string $tag, string $classes): string
    {
        $parts = preg_split($this->sentencePattern(allowSuffix: true), $sentence, -1, PREG_SPLIT_DELIM_CAPTURE);
        $html = '';

        // Captured groups follow every match: [text, word, ending, text, word, ending, ...].
        for ($index = 0; $index < count($parts); $index++) {
            if ($index % 3 === 0) {
                $html .= e($parts[$index]);

                continue;
            }

            $html .= "<{$tag} class=\"".e($classes).'">'.e($parts[$index].($parts[$index + 1] ?? ''))."</{$tag}>";
            $index++;
        }

        return $html;
    }

    /**
     * Determine if the example sentence contains the word itself.
     */
    public function exampleContainsWord(): bool
    {
        return $this->example !== null && $this->appearsIn($this->example);
    }

    /**
     * Get the extra fill-in-the-blank sentences of the word.
     *
     * @return HasMany<Sentence, $this>
     */
    public function sentences(): HasMany
    {
        return $this->hasMany(Sentence::class);
    }

    /**
     * Determine if the given sentence contains this word.
     */
    public function appearsIn(string $sentence): bool
    {
        return preg_match($this->sentencePattern(), $sentence) === 1;
    }

    /**
     * Get the game logs played for this word.
     *
     * @return HasMany<GameLog, $this>
     */
    public function gameLogs(): HasMany
    {
        return $this->hasMany(GameLog::class);
    }
}
