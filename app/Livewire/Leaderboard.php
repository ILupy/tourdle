<?php

namespace App\Livewire;

use App\Enums\Department;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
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
     * Load fresh standings each time the leaderboard opens.
     */
    public function open(): void
    {
        $this->isOpen = true;
        unset($this->topUsers, $this->currentUserRank, $this->departmentStandings);
    }

    /**
     * @return Collection<int, User>
     */
    #[Computed]
    public function topUsers(): Collection
    {
        return User::students()->orderByDesc('total_points')
            ->orderBy('id')
            ->limit(self::LIMIT)
            ->get(['id', 'name_surname', 'department', 'total_points', 'selected_character']);
    }

    /**
     * Get the current user's position in the overall ranking.
     */
    #[Computed]
    public function currentUserRank(): ?int
    {
        $user = Auth::user();

        if (! $user->isRanked()) {
            return null;
        }

        return User::students()
            ->where(fn ($query) => $query
                ->where('total_points', '>', $user->total_points)
                ->orWhere(fn ($query) => $query->where('total_points', $user->total_points)->where('id', '<', $user->id)))
            ->count() + 1;
    }

    /**
     * Get the total points collected by each department.
     *
     * @return array<string, int>
     */
    #[Computed]
    public function departmentStandings(): array
    {
        $totals = User::students()->selectRaw('department, SUM(total_points) as shells')
            ->groupBy('department')
            ->pluck('shells', 'department');

        return collect(Department::values())
            ->mapWithKeys(fn (string $department): array => [$department => (int) ($totals[$department] ?? 0)])
            ->sortDesc()
            ->all();
    }

    public function render(): View
    {
        return view('livewire.leaderboard');
    }
}
