<?php

namespace App\Models;

use App\Enums\Character;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property Character $character
 * @property int $price
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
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
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
