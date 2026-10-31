<?php

namespace App\Livewire;

use App\Enums\Department;
use App\Enums\GameStatus;
use App\Models\GameLog;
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

#[Title('Öğrenciler')]
class TeacherStudents extends Component
{
    use WithPagination;

    /**
     * The sort options of the list with their labels.
     *
     * @var array<string, string>
     */
    public const SORTS = [
        'last_login' => 'Son giriş',
        'points' => 'En çok puan',
        'shells' => 'En çok Shells',
        'games' => 'En çok oyun',
        'name' => 'İsim (A-Z)',
        'newest' => 'Yeni kayıt',
    ];

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $department = '';

    #[Url(except: 'last_login')]
    public string $sort = 'last_login';

    public function mount(): void
    {
        Gate::authorize('manage-words');
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'department', 'sort'], true)) {
            $this->resetPage();
        }
    }

    /**
     * @return LengthAwarePaginator<int, User>
     */
    #[Computed]
    public function students(): LengthAwarePaginator
    {
        $search = trim($this->search);

        return User::query()
            ->withCount([
                'gameLogs as games_count' => fn (Builder $query) => $query->where('status', '!=', GameStatus::InProgress),
                'gameLogs as wins_count' => fn (Builder $query) => $query->where('status', GameStatus::Won),
            ])
            ->withMax('gameLogs as last_played_at', 'updated_at')
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('name_surname', 'like', "%{$search}%")
                ->orWhere('student_no', 'like', "%{$search}%")))
            ->when(
                Department::tryFrom($this->department),
                fn (Builder $query, Department $department) => $query->where('department', $department->value),
            )
            ->tap(fn (Builder $query) => match ($this->sort) {
                'points' => $query->orderByDesc('total_points'),
                'shells' => $query->orderByDesc('total_shells'),
                'games' => $query->orderByDesc('games_count'),
                'name' => $query->orderBy('name_surname'),
                'newest' => $query->orderByDesc('created_at'),
                default => $query->orderByRaw('last_login_at IS NULL')->orderByDesc('last_login_at'),
            })
            ->orderBy('id')
            ->paginate(20);
    }

    /**
     * @return array{total: int, loggedInToday: int, playedThisWeek: int, neverLoggedIn: int}
     */
    #[Computed]
    public function summary(): array
    {
        return [
            'total' => User::count(),
            'loggedInToday' => User::where('last_login_at', '>=', today())->count(),
            'playedThisWeek' => GameLog::where('game_date', '>=', today()->subDays(6))->distinct()->count('user_id'),
            'neverLoggedIn' => User::whereNull('last_login_at')->count(),
        ];
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'department', 'sort');
        $this->resetPage();
    }

    public function render(): View
    {
        return view('livewire.teacher-students');
    }
}
