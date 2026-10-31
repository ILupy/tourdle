<?php

namespace App\Livewire;

use App\Actions\BuyCharacter;
use App\Enums\Character;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Market')]
class Market extends Component
{
    /**
     * Get the characters the user owns, keyed by their value.
     *
     * @return array<string, bool>
     */
    #[Computed]
    public function ownedCharacters(): array
    {
        return collect(Character::cases())
            ->filter(fn (Character $character): bool => $character->price() === 0)
            ->map(fn (Character $character): string => $character->value)
            ->merge(Auth::user()->characterPurchases()->pluck('character')->map(fn (Character $character): string => $character->value))
            ->flip()
            ->map(fn (): bool => true)
            ->all();
    }

    public function buy(string $character, BuyCharacter $buyCharacter): void
    {
        $character = Character::from($character);

        $buyCharacter->handle(Auth::user(), $character);

        unset($this->ownedCharacters);
        $this->dispatch('character-changed');

        Flux::toast(variant: 'success', text: "{$character->label()} artık senin!");
    }

    public function wear(string $character): void
    {
        $character = Character::from($character);

        abort_unless(Auth::user()->owns($character), 403);

        Auth::user()->forceFill(['selected_character' => $character])->save();
        $this->dispatch('character-changed');

        Flux::toast(text: "{$character->label()} kuşanıldı.");
    }

    public function render(): View
    {
        return view('livewire.market');
    }
}
