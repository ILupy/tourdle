<?php

namespace App\Models;

use App\Enums\Character;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CharacterPurchase extends Model
{
    protected $fillable = ['user_id', 'character', 'price'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'character' => Character::class,
            'price' => 'integer',
        ];
    }

    /**
     * Get the buyer.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
