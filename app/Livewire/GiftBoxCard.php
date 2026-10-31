<?php

namespace App\Livewire;

use App\Actions\OpenGiftBox;
use App\Models\GiftBox;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Renderless;
use Livewire\Component;

/**
 * Tordi's daily gift box on the game page. The opening animation runs in the
 * browser, so opening the box does not re-render the component.
 *
 * @property-read GiftBox|null $todayBox
 * @property-read int $streak
 * @property-read string $tier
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

        return $lastBox->streak ?? 0;
    }

    /**
     * Get the tier of today's box (the opened one or the one waiting).
     */
    #[Computed]
    public function tier(): string
    {
        return $this->todayBox->tier ?? GiftBox::tierForStreak($this->streak + 1);
    }

    /**
     * Get the seconds until the next box can be opened (midnight).
     */
    #[Computed]
    public function secondsUntilNextBox(): int
    {
        return (int) now()->diffInSeconds(today()->addDay());
    }

    /**
     * @return array{shells: int, golden: bool, tier: string, streak: int}
     */
    #[Renderless]
    public function open(OpenGiftBox $openGiftBox): array
    {
        $box = $openGiftBox->handle(Auth::user());

        $this->dispatch('shells-updated');

        return ['shells' => $box->shells, 'golden' => $box->is_golden, 'tier' => $box->tier, 'streak' => $box->streak];
    }

    public function render(): View
    {
        return view('livewire.gift-box-card');
    }
}
