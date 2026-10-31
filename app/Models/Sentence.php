<?php

namespace App\Models;

use Database\Factories\SentenceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $word_id
 * @property string $text
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Sentence extends Model
{
    /** @use HasFactory<SentenceFactory> */
    use HasFactory;

    protected $fillable = ['word_id', 'text'];

    /**
     * Get the word the sentence practises.
     *
     * @return BelongsTo<Word, $this>
     */
    public function word(): BelongsTo
    {
        return $this->belongsTo(Word::class);
    }
}
