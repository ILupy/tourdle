<?php

namespace App\Livewire;

use App\Actions\ResetTodayGame;
use App\Actions\SwapTodayWord;
use App\Models\GameLog;
use App\Models\User;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Temporary helper panel for the test phase. Remove it by setting
 * TOURDLE_TEST_TOOLS=false or deleting this component and its tag
 * in the dashboard view.
 */
class TestTools extends Component
{
    /**
     * Determine if the given user may use the test tools.
     */
    public static function isAvailableFor(?User $user): bool
    {
        return $user !== null
            && config('tourdle.test_tools.enabled')
            && in_array($user->student_no, config('tourdle.test_tools.testers'), true);
    }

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

        $todayGameLog = GameLog::whereBelongsTo(Auth::user())
            ->whereHas('word', fn ($query) => $query->whereDate('publish_date', today()))
            ->first();

        if ($todayGameLog && ! $todayGameLog->isFinished()) {
            $resetTodayGame->handle(Auth::user());
        }

        if (! $swapTodayWord->handle()) {
            Flux::toast(variant: 'danger', text: 'Değiştirilecek başka kelime kalmadı.');

            return;
        }

        $this->redirectRoute('dashboard');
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
