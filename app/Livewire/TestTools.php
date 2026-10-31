<?php

namespace App\Livewire;

use App\Actions\ResetTodayGame;
use App\Actions\SwapTodayWord;
use App\Enums\Character;
use App\Models\GameLog;
use App\Models\GiftBox;
use App\Models\User;
use App\Models\Word;
use Flux\Flux;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Temporary admin panel for the test phase. Remove it by setting
 * TOURDLE_TEST_TOOLS=false or deleting this component and its tag
 * in the dashboard view.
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

    /**
     * Determine if the given user may use the test tools.
     */
    public static function isAvailableFor(?User $user): bool
    {
        return $user !== null
            && config('tourdle.test_tools.enabled')
            && in_array($user->student_no, config('tourdle.test_tools.testers'), true);
    }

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

        $this->redirectRoute('dashboard');
    }

    /**
     * Switch to another random word. A finished game stays in the history
     * (so the word book keeps it); an unfinished one is thrown away.
     */
    public function changeWord(ResetTodayGame $resetTodayGame, SwapTodayWord $swapTodayWord): void
    {
        $this->authorizeTester();

        $this->forgetUnfinishedTodayGame($resetTodayGame);

        if (! $swapTodayWord->handle()) {
            Flux::toast(variant: 'danger', text: 'Değiştirilecek başka kelime kalmadı.');

            return;
        }

        $this->redirectRoute('dashboard');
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

        $this->redirectRoute('dashboard');
    }

    // ----- Hediye kutusu -----

    public function resetGiftBox(): void
    {
        $this->authorizeTester();

        Auth::user()->giftBoxes()->whereDate('opened_on', today())->delete();

        $this->redirectRoute('dashboard');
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

        $this->redirectRoute('dashboard');
    }

    // ----- Shells -----

    public function addShells(int $amount): void
    {
        $this->authorizeTester();

        abort_unless(in_array($amount, self::SHELL_AMOUNTS, true), 422);

        Auth::user()->increment('total_shells', $amount);

        $this->redirectRoute('dashboard');
    }

    public function resetShells(): void
    {
        $this->authorizeTester();

        Auth::user()->forceFill(['total_shells' => 0])->save();

        $this->redirectRoute('dashboard');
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

        $this->redirectRoute('dashboard');
    }

    public function resetCharacters(): void
    {
        $this->authorizeTester();

        $user = Auth::user();
        $user->characterPurchases()->delete();
        $user->forceFill(['selected_character' => Character::Tordi])->save();

        $this->redirectRoute('dashboard');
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

    protected function authorizeTester(): void
    {
        abort_unless(static::isAvailableFor(Auth::user()), 403);
    }

    public function render()
    {
        return view('livewire.test-tools');
    }
}
