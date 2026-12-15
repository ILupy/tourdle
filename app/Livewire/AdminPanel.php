<?php

namespace App\Livewire;

use App\Actions\CreateDemoPlayers;
use App\Actions\SimulateDemoPlayer;
use App\Enums\ActivityEvent;
use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\GameLog;
use App\Models\User;
use App\Models\Word;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Admin only: give users the teacher or demo role, control the self-playing
 * demo players and use the test tools.
 *
 * @property-read LengthAwarePaginator<int, User> $accounts
 * @property-read Collection<int, ActivityLog> $roleHistory
 * @property-read Collection<int, User> $demoPlayers
 * @property-read array<int, bool> $playedToday
 */
#[Title('Admin Paneli')]
class AdminPanel extends Component
{
    use WithPagination;

    public const ROLE_HISTORY_LIMIT = 25;

    public string $accountSearch = '';

    public function mount(): void
    {
        Gate::authorize('admin');
    }

    public function updatedAccountSearch(): void
    {
        $this->resetPage('accountsPage');
    }

    /**
     * Get the real accounts (no simulated demo players) the admin can give a role to.
     *
     * @return LengthAwarePaginator<int, User>
     */
    #[Computed]
    public function accounts(): LengthAwarePaginator
    {
        $search = trim($this->accountSearch);

        return User::query()
            ->where('is_demo', false)
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('name_surname', 'like', "%{$search}%")
                ->orWhere('student_no', 'like', "%{$search}%")))
            ->orderByDesc('is_admin')
            ->orderByDesc('is_teacher')
            ->orderByDesc('is_showcase')
            ->orderBy('name_surname')
            ->paginate(10, pageName: 'accountsPage');
    }

    /**
     * The latest role changes, newest first.
     *
     * @return Collection<int, ActivityLog>
     */
    #[Computed]
    public function roleHistory(): Collection
    {
        return ActivityLog::with('actor:id,name_surname')
            ->whereIn('event', ActivityEvent::inCategory('roles'))
            ->latest()
            ->latest('id')
            ->limit(self::ROLE_HISTORY_LIMIT)
            ->get();
    }

    /**
     * Give (or take back) the teacher role: access to the teacher panel, out of the rankings.
     */
    public function toggleTeacher(int $userId): void
    {
        Gate::authorize('admin');

        $user = $this->findAccount($userId);
        $user->changeRole(Role::Teacher, ! $user->is_teacher, auth()->user());
        unset($this->accounts, $this->roleHistory);
        $this->dispatch('shells-updated');

        Flux::toast(variant: 'success', text: $user->is_teacher
            ? "{$user->name_surname} artık öğretmen."
            : "{$user->name_surname} için öğretmen rolü kaldırıldı.");
    }

    /**
     * Give (or take back) the demo role: the account still plays, but stays
     * out of the rankings and the class statistics.
     */
    public function toggleShowcase(int $userId): void
    {
        Gate::authorize('admin');

        $user = $this->findAccount($userId);
        $user->changeRole(Role::Showcase, ! $user->is_showcase, auth()->user());
        unset($this->accounts, $this->roleHistory);
        $this->dispatch('shells-updated');

        Flux::toast(variant: 'success', text: $user->is_showcase
            ? "{$user->name_surname} artık demo hesap: sıralamada görünmez."
            : "{$user->name_surname} için demo rolü kaldırıldı.");
    }

    /**
     * Find a real account whose role may change: not an admin, not a simulated player.
     */
    protected function findAccount(int $userId): User
    {
        return User::where('is_demo', false)->where('is_admin', false)->findOrFail($userId);
    }

    /**
     * @return Collection<int, User>
     */
    #[Computed]
    public function demoPlayers(): Collection
    {
        return User::demo()->orderByDesc('total_points')->orderBy('id')->get();
    }

    /**
     * Get the ids of the demo players who already played today's word.
     *
     * @return array<int, bool>
     */
    #[Computed]
    public function playedToday(): array
    {
        $word = Word::whereDate('publish_date', today())->first();

        if (! $word) {
            return [];
        }

        return GameLog::where('word_id', $word->id)
            ->whereIn('user_id', $this->demoPlayers->modelKeys())
            ->pluck('user_id')
            ->flip()
            ->map(fn (): bool => true)
            ->all();
    }

    /**
     * Show (or hide) the admin's own account on the leaderboard.
     */
    public function toggleLeaderboard(): void
    {
        Gate::authorize('admin');

        $admin = auth()->user();
        $admin->forceFill(['admin_on_leaderboard' => ! $admin->admin_on_leaderboard])->save();
        $this->dispatch('shells-updated');

        Flux::toast(variant: 'success', text: $admin->admin_on_leaderboard ? 'Artık liderlik tablosunda görünüyorsun.' : 'Liderlik tablosundan çıkarıldın.');
    }

    public function createDemoPlayers(CreateDemoPlayers $createDemoPlayers): void
    {
        Gate::authorize('admin');

        $created = $createDemoPlayers->handle();
        unset($this->demoPlayers);

        if ($created > 0) {
            ActivityLog::record(ActivityEvent::DemoPlayersChanged, "{$created} demo oyuncu eklendi.");
        }

        Flux::toast(variant: 'success', text: $created > 0 ? "{$created} demo oyuncu eklendi." : 'Tüm demo oyuncular zaten var.');
    }

    public function playNow(SimulateDemoPlayer $simulateDemoPlayer): void
    {
        Gate::authorize('admin');

        $played = User::demo()->whereNull('disabled_at')->get()
            ->filter(fn (User $player): bool => $simulateDemoPlayer->handle($player, force: true) !== null)
            ->count();

        unset($this->demoPlayers, $this->playedToday);

        Flux::toast(variant: 'success', text: "{$played} demo oyuncu bugünün kelimesini oynadı.");
    }

    public function toggle(int $playerId): void
    {
        Gate::authorize('admin');

        $player = User::demo()->findOrFail($playerId);
        $player->forceFill(['disabled_at' => $player->isDisabled() ? null : now()])->save();
        ActivityLog::record(ActivityEvent::DemoPlayersChanged, "Demo oyuncu {$player->name_surname} ".($player->isDisabled() ? 'durduruldu.' : 'yeniden etkinleştirildi.'), $player);

        unset($this->demoPlayers);
        $this->dispatch('shells-updated');
    }

    public function disableAll(): void
    {
        Gate::authorize('admin');

        $count = User::demo()->whereNull('disabled_at')->update(['disabled_at' => now()]);
        ActivityLog::record(ActivityEvent::DemoPlayersChanged, "{$count} demo oyuncu durduruldu ve sıralamadan çıkarıldı.");
        unset($this->demoPlayers);

        Flux::toast(text: "{$count} demo oyuncu durduruldu ve sıralamadan çıkarıldı.");
    }

    public function enableAll(): void
    {
        Gate::authorize('admin');

        $count = User::demo()->whereNotNull('disabled_at')->update(['disabled_at' => null]);
        ActivityLog::record(ActivityEvent::DemoPlayersChanged, "{$count} demo oyuncu yeniden etkinleştirildi.");
        unset($this->demoPlayers);

        Flux::toast(variant: 'success', text: "{$count} demo oyuncu yeniden oynuyor.");
    }

    public function deleteAll(): void
    {
        Gate::authorize('admin');

        $count = User::demo()->delete();
        ActivityLog::record(ActivityEvent::DemoPlayersChanged, "{$count} demo oyuncu ve oyunları kalıcı olarak silindi.");
        unset($this->demoPlayers, $this->playedToday);

        Flux::toast(variant: 'danger', text: "{$count} demo oyuncu ve oyunları silindi.");
    }

    public function render(): View
    {
        return view('livewire.admin-panel');
    }
}
