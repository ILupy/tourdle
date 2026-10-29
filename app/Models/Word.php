<?php

namespace App\Models;

use App\Enums\WordCategory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Word extends Model
{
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
     * Determine if the example sentence contains the word itself.
     */
    public function exampleContainsWord(): bool
    {
        return $this->example !== null && $this->appearsIn($this->example);
    }

    /**
     * Get the extra fill-in-the-blank sentences of the word.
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
     */
    public function gameLogs(): HasMany
    {
        return $this->hasMany(GameLog::class);
    }
}
