<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sentence extends Model
{
    use HasFactory;

    protected $fillable = ['word_id', 'text'];

    /**
     * Get the word the sentence practises.
     */
    public function word(): BelongsTo
    {
        return $this->belongsTo(Word::class);
    }
}
