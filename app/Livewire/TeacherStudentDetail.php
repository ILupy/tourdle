<?php

namespace App\Livewire;

use App\Concerns\FiltersDateRange;
use App\Enums\GameStatus;
use App\Enums\WordProgress;
use App\Models\GameLog;
use App\Models\LoginActivity;
use App\Models\PasswordResetCode;
use App\Models\User;
use App\Models\Word;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

class TeacherStudentDetail extends Component
{
    use FiltersDateRange;

    #[Locked]
    public User $student;

    #[Locked]
    public ?string $issuedCode = null;

    public function mount(User $user): void
    {
        Gate::authorize('manage-words');

        $this->student = $user;
    }

    /**
     * @return array{played: int, wins: int, winRate: int, averageAttempts: float, tordi: int, sentences: int, sentenceRate: int, streak: int}
     */
    #[Computed]
    public function stats(): array
    {
        $finished = $this->student->gameLogs()->daily()->where('status', '!=', GameStatus::InProgress)->orderByDesc('game_date')->get();
        $wins = $finished->where('status', GameStatus::Won);
        $answered = $finished->whereNotNull('sentence_correct');

        $streak = 0;
        $expectedDate = $finished->first()?->game_date->isToday() ? today() : today()->subDay();

        foreach ($finished as $gameLog) {
            if ($gameLog->status !== GameStatus::Won || ! $gameLog->game_date->isSameDay($expectedDate)) {
                break;
            }

            $streak++;
            $expectedDate = $expectedDate->subDay();
        }

        return [
            'played' => $finished->count(),
            'wins' => $wins->count(),
            'winRate' => $finished->isNotEmpty() ? (int) round($wins->count() / $finished->count() * 100) : 0,
            'averageAttempts' => round((float) $wins->avg('attempts'), 1),
            'tordi' => $finished->where('tordi_used', true)->count(),
            'sentences' => $answered->count(),
            'sentenceRate' => $answered->isNotEmpty() ? (int) round($answered->where('sentence_correct', true)->count() / $answered->count() * 100) : 0,
            'streak' => $streak,
        ];
    }

    /**
     * @return Collection<int, GameLog>
     */
    #[Computed]
    public function games(): Collection
    {
        return $this->student->gameLogs()->with(['word', 'sentenceWord'])->orderByDesc('game_date')->limit(30)->get();
    }

    /**
     * Every word of the picked days with what the student did with it:
     * found, not found, left unfinished or skipped.
     *
     * @return array{rows: Collection<int, array{word: Word, progress: WordProgress, gameLog: GameLog|null}>, counts: array<string, int>}
     */
    #[Computed]
    public function wordTracking(): array
    {
        [$from, $to] = $this->dateRange();

        $words = Word::whereBetween('publish_date', [$from, $to->endOfDay()])->orderByDesc('publish_date')->get();
        $gameLogs = $this->student->gameLogs()->whereIn('word_id', $words->modelKeys())->get()->keyBy('word_id');

        $rows = $words->map(fn (Word $word): array => [
            'word' => $word,
            'progress' => WordProgress::of($word, $gameLogs[$word->id] ?? null, $this->student->created_at),
            'gameLog' => $gameLogs[$word->id] ?? null,
        ]);

        return [
            'rows' => $rows->toBase(),
            'counts' => collect(WordProgress::cases())
                ->mapWithKeys(fn (WordProgress $progress): array => [$progress->value => $rows->where('progress', $progress)->count()])
                ->all(),
        ];
    }

    protected function defaultRangeDays(): int
    {
        return 30;
    }

    protected function maxRangeDays(): int
    {
        return 366;
    }

    /**
     * @return Collection<int, LoginActivity>
     */
    #[Computed]
    public function logins(): Collection
    {
        return $this->student->loginActivities()->latest('logged_in_at')->limit(20)->get();
    }

    /**
     * Count the logins per day of the last two weeks for the activity strip.
     *
     * @return array<string, int>
     */
    #[Computed]
    public function activity(): array
    {
        $played = $this->student->gameLogs()->where('game_date', '>=', today()->subDays(13))->pluck('game_date')
            ->map(fn ($date) => $date->toDateString())
            ->flip();

        return collect(range(13, 0))
            ->mapWithKeys(fn (int $daysAgo): array => [today()->subDays($daysAgo)->toDateString() => isset($played[today()->subDays($daysAgo)->toDateString()]) ? 1 : 0])
            ->all();
    }

    public function issuePasswordCode(): void
    {
        Gate::authorize('manage-words');

        $this->issuedCode = PasswordResetCode::issueFor($this->student, Auth::user());
    }

    public function render(): View
    {
        return view('livewire.teacher-student-detail')->title($this->student->name_surname);
    }
}
