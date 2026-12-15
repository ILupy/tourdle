<?php

namespace App\Livewire;

use App\Actions\ResetTodayGame;
use App\Actions\SwapTodayWord;
use App\Enums\ActivityEvent;
use App\Enums\Character;
use App\Models\ActivityLog;
use App\Models\GameLog;
use App\Models\GiftBox;
use App\Models\Word;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Test tools on the admin panel (admin only): reset the own game, move a
 * word to today, open gift boxes, add shells and unlock characters.
 */
class TestTools extends Component
{
    /**
     * Shells a tester may add with one click.
     *
     * @var list<int>
     */
    public const SHELL_AMOUNTS = [100, 500, 1000];

    public ?int $chosenWordId = null;

    public function mount(): void
    {
        $this->authorizeTester();
    }

    #[Computed]
    public function todayWord(): ?Word
    {
        return Word::whereDate('publish_date', today())->first();
    }

    /**
     * Get the words that can be moved to today, nearest dates first.
     *
     * @return Collection<int, Word>
     */
    #[Computed]
    public function swappableWords(): Collection
    {
        return Word::whereDate('publish_date', '>', today())
            ->orderBy('publish_date')
            ->limit(60)
            ->get(['id', 'word', 'publish_date']);
    }

    #[Computed]
    public function todayGiftBox(): ?GiftBox
    {
        return Auth::user()->giftBoxes()->whereDate('opened_on', today())->first();
    }

    // ----- Günün kelimesi -----

    /**
     * Reset today's game so the same word can be played again.
     */
    public function resetGame(ResetTodayGame $resetTodayGame): void
    {
        $this->authorizeTester();

        $resetTodayGame->handle(Auth::user());

        $this->done('Bugünkü oyunun sıfırlandı.', ActivityEvent::TodayGameReset);
    }

    /**
     * Switch to another random word. A finished game stays in the history
     * (so the word book keeps it); an unfinished one is thrown away.
     */
    public function changeWord(ResetTodayGame $resetTodayGame, SwapTodayWord $swapTodayWord): void
    {
        $this->authorizeTester();

        $this->forgetUnfinishedTodayGame($resetTodayGame);

        if (! $newWord = $swapTodayWord->handle()) {
            Flux::toast(variant: 'danger', text: 'Değiştirilecek başka kelime kalmadı.');

            return;
        }

        $this->done('Günün kelimesi rastgele değiştirildi.', ActivityEvent::TodayWordSwapped, "Günün kelimesi test aracıyla rastgele {$newWord->word} yapıldı.");
    }

    /**
     * Move the chosen word to today.
     */
    public function setTodayWord(ResetTodayGame $resetTodayGame, SwapTodayWord $swapTodayWord): void
    {
        $this->authorizeTester();

        $word = Word::findOrFail($this->chosenWordId);

        $this->forgetUnfinishedTodayGame($resetTodayGame);
        $swapTodayWord->handle($word);

        $this->done('Seçilen kelime bugüne alındı.', ActivityEvent::TodayWordSwapped, "Günün kelimesi test aracıyla {$word->word} yapıldı.");
    }

    // ----- Hediye kutusu -----

    public function resetGiftBox(): void
    {
        $this->authorizeTester();

        Auth::user()->giftBoxes()->whereDate('opened_on', today())->delete();

        $this->done('Bugünkü hediye kutusu sıfırlandı.');
    }

    /**
     * Prepare yesterday's streak so today's box has the chosen tier.
     */
    public function setNextGiftTier(string $tier): void
    {
        $this->authorizeTester();

        abort_unless(in_array($tier, GiftBox::TIERS, true), 422);

        $user = Auth::user();
        $user->giftBoxes()->whereDate('opened_on', '>=', today()->subDay())->delete();

        $previousStreak = match ($tier) {
            'gold' => GiftBox::GOLDEN_EVERY - 1,
            'silver' => GiftBox::SILVER_DAY - 1,
            default => 0,
        };

        if ($previousStreak > 0) {
            $user->giftBoxes()->create([
                'opened_on' => today()->subDay(),
                'shells' => 0,
                'streak' => $previousStreak,
            ]);
        }

        $this->done('Sıradaki kutu hazırlandı.');
    }

    // ----- Shells -----

    public function addShells(int $amount): void
    {
        $this->authorizeTester();

        abort_unless(in_array($amount, self::SHELL_AMOUNTS, true), 422);

        Auth::user()->increment('total_shells', $amount);

        $this->done('Shells eklendi.');
    }

    public function resetShells(): void
    {
        $this->authorizeTester();

        Auth::user()->forceFill(['total_shells' => 0])->save();

        $this->done('Shells sıfırlandı.');
    }

    // ----- Karakterler -----

    public function unlockAllCharacters(): void
    {
        $this->authorizeTester();

        $user = Auth::user();

        foreach (Character::cases() as $character) {
            if ($character->price() > 0) {
                $user->characterPurchases()->firstOrCreate(['character' => $character->value], ['price' => 0]);
            }
        }

        $this->done('Bütün karakterler açıldı.');
    }

    public function resetCharacters(): void
    {
        $this->authorizeTester();

        $user = Auth::user();
        $user->characterPurchases()->delete();
        $user->forceFill(['selected_character' => Character::Tordi])->save();

        $this->done("Karakterler sıfırlandı, Tordi'ye dönüldü.");
    }

    protected function forgetUnfinishedTodayGame(ResetTodayGame $resetTodayGame): void
    {
        $todayGameLog = GameLog::whereBelongsTo(Auth::user())
            ->whereHas('word', fn ($query) => $query->whereDate('publish_date', today()))
            ->first();

        if ($todayGameLog && ! $todayGameLog->isFinished()) {
            $resetTodayGame->handle(Auth::user());
        }
    }

    /**
     * Stay on the admin panel: refresh the panel, write the change to the
     * log and confirm with a toast.
     */
    protected function done(string $message, ActivityEvent $event = ActivityEvent::TestToolUsed, ?string $logDescription = null): void
    {
        ActivityLog::record($event, $logDescription ?? 'Test aracı: '.$message);

        unset($this->todayWord, $this->swappableWords, $this->todayGiftBox);
        $this->reset('chosenWordId');
        $this->dispatch('shells-updated');

        Flux::toast(variant: 'success', text: $message);
    }

    protected function authorizeTester(): void
    {
        Gate::authorize('admin');
    }

    public function render(): View
    {
        return view('livewire.test-tools');
    }
}
