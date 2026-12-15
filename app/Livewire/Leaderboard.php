<?php

namespace App\Livewire;

use App\Enums\Department;
use App\Enums\LeaderboardPeriod;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Leaderboard extends Component
{
    public const LIMIT = 10;

    /**
     * The standings are only built once the leaderboard is opened: every
     * game page view used to render (and query) a table nobody looked at.
     */
    public bool $isOpen = false;

    /**
     * The ranking shown: all time, this month or this week (see LeaderboardPeriod).
     */
    public string $period = 'all';

    /**
     * Load fresh standings each time the leaderboard opens.
     */
    public function open(): void
    {
        $this->isOpen = true;
        unset($this->topUsers, $this->currentUserPoints, $this->currentUserRank, $this->departmentStandings);
    }

    /**
     * @return Collection<int, User>
     */
    #[Computed]
    public function topUsers(): Collection
    {
        return User::students()
            ->select(['id', 'name_surname', 'department', 'total_points', 'selected_character'])
            ->withRankingPoints($this->rankingPeriod())
            ->orderByDesc('ranking_points')
            ->orderBy('id')
            ->limit(self::LIMIT)
            ->get()
            // In a week or a month only the players who earned points are ranked.
            ->when($this->rankingPeriod() !== LeaderboardPeriod::AllTime, fn (Collection $users) => $users->filter(fn (User $user): bool => $user->ranking_points > 0)->values());
    }

    /**
     * Get the current user's points in the picked period.
     */
    #[Computed]
    public function currentUserPoints(): int
    {
        return (int) User::whereKey(Auth::id())->withRankingPoints($this->rankingPeriod())->value('ranking_points');
    }

    /**
     * Get the current user's position in the ranking of the picked period.
     */
    #[Computed]
    public function currentUserRank(): ?int
    {
        $user = Auth::user();

        if (! $user->isRanked()) {
            return null;
        }

        $points = $this->currentUserPoints;

        return DB::query()
            ->fromSub(User::students()->select('id')->withRankingPoints($this->rankingPeriod()), 'ranked')
            ->where(fn ($query) => $query
                ->where('ranking_points', '>', $points)
                ->orWhere(fn ($query) => $query->where('ranking_points', $points)->where('id', '<', $user->id)))
            ->count() + 1;
    }

    /**
     * Get the points collected by each department in the picked period.
     *
     * @return array<string, int>
     */
    #[Computed]
    public function departmentStandings(): array
    {
        $totals = DB::query()
            ->fromSub(User::students()->select(['id', 'department'])->withRankingPoints($this->rankingPeriod()), 'ranked')
            ->selectRaw('department, SUM(ranking_points) as shells')
            ->groupBy('department')
            ->pluck('shells', 'department');

        return collect(Department::values())
            ->mapWithKeys(fn (string $department): array => [$department => (int) ($totals[$department] ?? 0)])
            ->sortDesc()
            ->all();
    }

    public function updatedPeriod(): void
    {
        unset($this->topUsers, $this->currentUserPoints, $this->currentUserRank, $this->departmentStandings);
    }

    public function rankingPeriod(): LeaderboardPeriod
    {
        return LeaderboardPeriod::tryFrom($this->period) ?? LeaderboardPeriod::AllTime;
    }

    public function render(): View
    {
        return view('livewire.leaderboard');
    }
}
