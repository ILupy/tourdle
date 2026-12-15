<?php

namespace App\Livewire;

use App\Enums\Department;
use App\Enums\GameStatus;
use App\Enums\LeaderboardPeriod;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * The whole leaderboard in one wide table (the students only see the top ten).
 *
 * @property-read LengthAwarePaginator<int, User> $players
 * @property-read array<int, int> $ranks
 */
#[Title('Liderlik Tablosu')]
class TeacherLeaderboard extends Component
{
    use WithPagination;

    public const PER_PAGE = 50;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $department = '';

    #[Url(except: 'all')]
    public string $period = 'all';

    public function mount(): void
    {
        Gate::authorize('manage-words');
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'department', 'period'], true)) {
            $this->resetPage();
        }
    }

    /**
     * Get the overall place of every ranked player, so a filtered list still
     * shows the real rank.
     *
     * @return array<int, int>
     */
    #[Computed]
    public function ranks(): array
    {
        return User::students()->select('id')->withRankingPoints($this->rankingPeriod())->orderByDesc('ranking_points')->orderBy('id')->pluck('id')
            ->values()
            ->flip()
            ->map(fn (int $index): int => $index + 1)
            ->all();
    }

    /**
     * @return LengthAwarePaginator<int, User>
     */
    #[Computed]
    public function players(): LengthAwarePaginator
    {
        $search = trim($this->search);

        return User::students()
            ->withRankingPoints($this->rankingPeriod())
            ->withCount([
                'gameLogs as games_count' => fn (Builder $query) => $query->where('status', '!=', GameStatus::InProgress),
                'gameLogs as wins_count' => fn (Builder $query) => $query->where('status', GameStatus::Won),
            ])
            ->withMax('gameLogs as last_played_on', 'game_date')
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('name_surname', 'like', "%{$search}%")
                ->orWhere('student_no', 'like', "%{$search}%")))
            ->when(
                Department::tryFrom($this->department),
                fn (Builder $query, Department $department) => $query->where('department', $department->value),
            )
            ->orderByDesc('ranking_points')
            ->orderBy('id')
            ->paginate(self::PER_PAGE);
    }

    public function rankingPeriod(): LeaderboardPeriod
    {
        return LeaderboardPeriod::tryFrom($this->period) ?? LeaderboardPeriod::AllTime;
    }

    public function render(): View
    {
        return view('livewire.teacher-leaderboard');
    }
}
