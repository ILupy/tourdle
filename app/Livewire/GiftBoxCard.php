<?php

namespace App\Livewire;

use App\Actions\OpenGiftBox;
use App\Models\GiftBox;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Renderless;
use Livewire\Component;

/**
 * Tordi's daily gift box on the game page. The opening animation runs in the
 * browser, so opening the box does not re-render the component.
 */
class GiftBoxCard extends Component
{
    #[Computed]
    public function todayBox(): ?GiftBox
    {
        return GiftBox::where('user_id', Auth::id())->whereDate('opened_on', today())->first();
    }

    /**
     * Get the streak the next box continues from (today's box included).
     */
    #[Computed]
    public function streak(): int
    {
        $lastBox = GiftBox::where('user_id', Auth::id())
            ->whereDate('opened_on', '>=', today()->subDay())
            ->latest('opened_on')
            ->first();

        return $lastBox?->streak ?? 0;
    }

    /**
     * Determine if the box waiting today is a golden one.
     */
    #[Computed]
    public function nextIsGolden(): bool
    {
        return ! $this->todayBox && GiftBox::isGoldenStreak($this->streak + 1);
    }

    /**
     * @return array{shells: int, golden: bool, streak: int}
     */
    #[Renderless]
    public function open(OpenGiftBox $openGiftBox): array
    {
        $box = $openGiftBox->handle(Auth::user());

        $this->dispatch('shells-updated');

        return ['shells' => $box->shells, 'golden' => $box->is_golden, 'streak' => $box->streak];
    }

    public function render()
    {
        return view('livewire.gift-box-card');
    }
}
