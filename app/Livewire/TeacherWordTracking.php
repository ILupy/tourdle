<?php

namespace App\Livewire;

use App\Concerns\FiltersDateRange;
use App\Enums\Department;
use App\Enums\GameStatus;
use App\Enums\WordProgress;
use App\Models\GameLog;
use App\Models\User;
use App\Models\Word;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Which student did which word on which day: one row per student, one column
 * per day of the picked range.
 *
 * @property-read Collection<int, Word> $words
 * @property-read LengthAwarePaginator<int, User> $students
 * @property-read array<int, array<int, WordProgress>> $progress
 * @property-read array<int, int> $doneByWord
 */
#[Title('Kelime Takibi')]
class TeacherWordTracking extends Component
{
    use FiltersDateRange;
    use WithPagination;

    public const PER_PAGE = 25;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $department = '';

    public function mount(): void
    {
        Gate::authorize('manage-words');
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'department', 'from', 'to'], true)) {
            $this->resetPage();
        }
    }

    /**
     * @return Collection<int, Word>
     */
    #[Computed]
    public function words(): Collection
    {
        [$from, $to] = $this->dateRange();

        return Word::whereBetween('publish_date', [$from, $to->endOfDay()])->orderBy('publish_date')->get();
    }

    /**
     * @return LengthAwarePaginator<int, User>
     */
    #[Computed]
    public function students(): LengthAwarePaginator
    {
        $search = trim($this->search);

        return User::students()
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('name_surname', 'like', "%{$search}%")
                ->orWhere('student_no', 'like', "%{$search}%")))
            ->when(
                Department::tryFrom($this->department),
                fn (Builder $query, Department $department) => $query->where('department', $department->value),
            )
            ->orderBy('name_surname')
            ->orderBy('id')
            ->paginate(self::PER_PAGE);
    }

    /**
     * The progress of every student on the page for every word of the range.
     *
     * @return array<int, array<int, WordProgress>> Keyed by user id, then word id.
     */
    #[Computed]
    public function progress(): array
    {
        $gameLogs = GameLog::whereIn('user_id', $this->students->getCollection()->modelKeys())
            ->whereIn('word_id', $this->words->modelKeys())
            ->get(['id', 'user_id', 'word_id', 'status'])
            ->groupBy('user_id')
            ->map(fn ($logs) => $logs->keyBy('word_id'));

        return $this->students->getCollection()
            ->mapWithKeys(fn (User $student): array => [$student->id => $this->words
                ->mapWithKeys(fn (Word $word): array => [$word->id => WordProgress::of($word, $gameLogs[$student->id][$word->id] ?? null, $student->created_at)])
                ->all()])
            ->all();
    }

    /**
     * How many students (of the whole class, not only this page) did each word.
     *
     * @return array<int, int>
     */
    #[Computed]
    public function doneByWord(): array
    {
        $done = GameLog::whereIn('word_id', $this->words->modelKeys())
            ->whereIn('status', [GameStatus::Won->value, GameStatus::Lost->value])
            ->whereHas('user', fn (Builder $query) => $query->students())
            ->selectRaw('word_id, COUNT(*) as done')
            ->groupBy('word_id')
            ->pluck('done', 'word_id');

        return $this->words->mapWithKeys(fn (Word $word): array => [$word->id => (int) ($done[$word->id] ?? 0)])->all();
    }

    protected function defaultRangeDays(): int
    {
        return 7;
    }

    protected function maxRangeDays(): int
    {
        return 31;
    }

    public function render(): View
    {
        return view('livewire.teacher-word-tracking');
    }
}
