<?php

namespace App\Livewire;

use App\Concerns\FiltersDateRange;
use App\Enums\ActivityEvent;
use App\Models\ActivityLog;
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
 * Admin only: the general log of everything that changes the game or may
 * upset its daily flow.
 *
 * @property-read LengthAwarePaginator<int, ActivityLog> $logs
 * @property-read array{total: int, important: int, newAccounts: int, wordChanges: int} $summary
 */
#[Title('Log')]
class AdminLogs extends Component
{
    use FiltersDateRange;
    use WithPagination;

    public const PER_PAGE = 50;

    #[Url(except: '')]
    public string $category = '';

    #[Url(except: false)]
    public bool $onlyImportant = false;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public function mount(): void
    {
        Gate::authorize('admin');
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['category', 'onlyImportant', 'search', 'from', 'to'], true)) {
            $this->resetPage();
        }
    }

    /**
     * @return LengthAwarePaginator<int, ActivityLog>
     */
    #[Computed]
    public function logs(): LengthAwarePaginator
    {
        $search = trim($this->search);

        return $this->inRange()
            ->with('actor:id,name_surname')
            ->when(
                array_key_exists($this->category, ActivityEvent::categories()),
                fn (Builder $query) => $query->whereIn('event', ActivityEvent::inCategory($this->category)),
            )
            ->when($this->onlyImportant, fn (Builder $query) => $query->whereIn('event', ActivityEvent::withSeverity('warning', 'danger')))
            ->when($search !== '', fn (Builder $query) => $query->where('description', 'like', "%{$search}%"))
            ->latest()
            ->latest('id')
            ->paginate(self::PER_PAGE);
    }

    /**
     * @return array{total: int, important: int, newAccounts: int, wordChanges: int}
     */
    #[Computed]
    public function summary(): array
    {
        return [
            'total' => $this->inRange()->count(),
            'important' => $this->inRange()->whereIn('event', ActivityEvent::withSeverity('danger'))->count(),
            'newAccounts' => $this->inRange()->where('event', ActivityEvent::AccountRegistered)->count(),
            'wordChanges' => $this->inRange()->whereIn('event', ActivityEvent::inCategory('words'))->count(),
        ];
    }

    public function clearFilters(): void
    {
        $this->reset('category', 'onlyImportant', 'search', 'from', 'to');
        $this->resetPage();
    }

    /**
     * @return Builder<ActivityLog>
     */
    protected function inRange(): Builder
    {
        [$from, $to] = $this->dateRange();

        return ActivityLog::query()->whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()]);
    }

    protected function defaultRangeDays(): int
    {
        return 30;
    }

    protected function maxRangeDays(): int
    {
        return ActivityLog::KEEP_FOR_DAYS;
    }

    public function render(): View
    {
        return view('livewire.admin-logs');
    }
}
