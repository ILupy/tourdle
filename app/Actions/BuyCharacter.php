<?php

namespace App\Actions;

use App\Enums\Character;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BuyCharacter
{
    /**
     * Buy a character with shells and wear it right away.
     *
     * @throws ValidationException When the character is already owned or the balance is too low.
     */
    public function handle(User $user, Character $character): void
    {
        DB::transaction(function () use ($user, $character): void {
            $buyer = User::whereKey($user->getKey())->lockForUpdate()->firstOrFail();

            if ($buyer->owns($character)) {
                throw ValidationException::withMessages(['character' => "{$character->label()} zaten senin."]);
            }

            if ($buyer->total_shells < $character->price()) {
                throw ValidationException::withMessages(['character' => ($character->price() - $buyer->total_shells).' Shells daha toplaman gerekiyor.']);
            }

            $buyer->decrement('total_shells', $character->price());
            $buyer->characterPurchases()->create(['character' => $character, 'price' => $character->price()]);
            $buyer->forceFill(['selected_character' => $character])->save();
        });

        $user->refresh();
    }
}
