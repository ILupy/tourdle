<?php

namespace App\Livewire;

use App\Actions\CloseScheduleGap;
use App\Actions\ReorderSchedule;
use App\Enums\ActivityEvent;
use App\Enums\Department;
use App\Enums\GameStatus;
use App\Enums\WordCategory;
use App\Models\ActivityLog;
use App\Models\GameLog;
use App\Models\PasswordResetCode;
use App\Models\User;
use App\Models\Word;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Öğretmen Paneli')]
class TeacherPanel extends Component
{
    use WithPagination;

    public const MIN_LENGTH = 3;

    public const MAX_LENGTH = 12;

    #[Url(except: 'calendar')]
    public string $tab = 'calendar';

    #[Url(except: false)]
    public bool $showPast = false;

    #[Locked]
    public ?int $editingWordId = null;

    #[Locked]
    public bool $editingPlayedWord = false;

    public string $word = '';

    public string $publishDate = '';

    public string $category = '';

    public string $hint = '';

    public string $translation = '';

    public string $example = '';

    public function mount(): void
    {
        Gate::authorize('manage-words');
    }

    public function updatedShowPast(): void
    {
        $this->resetPage();
    }

    /**
     * @return LengthAwarePaginator<int, Word>
     */
    #[Computed]
    public function calendar(): LengthAwarePaginator
    {
        return Word::query()
            ->withCount(['gameLogs as plays_count' => $this->finished(...), 'gameLogs'])
            ->when(
                $this->showPast,
                fn (Builder $query) => $query->whereDate('publish_date', '<', today())->orderByDesc('publish_date'),
                fn (Builder $query) => $query->whereDate('publish_date', '>=', today())->orderBy('publish_date'),
            )
            ->paginate(15);
    }

    /**
     * Days left in the word calendar before students have nothing to play.
     */
    public const CALENDAR_WARNING_DAYS = 14;

    /**
     * Count the days from today on that have a word, without a gap.
     *
     * @return array{hasToday: bool, daysLeft: int}
     */
    #[Computed]
    public function calendarStatus(): array
    {
        $scheduledDates = Word::whereDate('publish_date', '>=', today())
            ->pluck('publish_date')
            ->map(fn ($date) => $date->toDateString())
            ->flip();

        $daysLeft = 0;

        while (isset($scheduledDates[today()->addDays($daysLeft)->toDateString()])) {
            $daysLeft++;
        }

        return ['hasToday' => $daysLeft > 0, 'daysLeft' => $daysLeft];
    }

    /**
     * Students who have not played for this many days (today included) are at risk.
     */
    public const INACTIVE_DAYS = 3;

    public const INACTIVE_LIST_LIMIT = 8;

    /**
     * Students who stopped playing: registered for a while, but no game in
     * the last days. Those who never played or stopped longest come first.
     *
     * @return array{count: int, students: Collection<int, User>}
     */
    #[Computed]
    public function inactiveStudents(): array
    {
        $query = User::students()
            ->where('created_at', '<', today()->subDays(self::INACTIVE_DAYS))
            ->whereDoesntHave('gameLogs', fn (Builder $query) => $query->where('game_date', '>=', today()->subDays(self::INACTIVE_DAYS)->toDateString()));

        return [
            'count' => (clone $query)->count(),
            'students' => $query->withMax('gameLogs as last_played_on', 'game_date')
                ->orderByRaw('last_played_on IS NOT NULL')
                ->orderBy('last_played_on')
                ->orderBy('name_surname')
                ->limit(self::INACTIVE_LIST_LIMIT)
                ->get()
                ->toBase(),
        ];
    }

    /**
     * Get the number of forgotten password requests waiting for a code.
     */
    #[Computed]
    public function pendingPasswordRequests(): int
    {
        return PasswordResetCode::pending()->count();
    }

    /**
     * Get the words of today and the next six days.
     *
     * @return Collection<int, Word>
     */
    #[Computed]
    public function upcomingWeek(): Collection
    {
        return Word::whereBetween('publish_date', [today(), today()->addDays(6)->endOfDay()])
            ->orderBy('publish_date')
            ->get();
    }

    /**
     * @return array{students: int, activeToday: int, games: int, winRate: int, averageAttempts: float, sentenceRate: int}
     */
    #[Computed]
    public function overview(): array
    {
        $finishedGames = GameLog::where('status', '!=', GameStatus::InProgress);
        $games = (clone $finishedGames)->count();
        $answeredSentences = GameLog::whereNotNull('sentence_correct');

        return [
            'students' => User::students()->count(),
            'activeToday' => GameLog::whereDate('game_date', today())->distinct()->count('user_id'),
            'games' => $games,
            'winRate' => $games > 0 ? (int) round((clone $finishedGames)->where('status', GameStatus::Won)->count() / $games * 100) : 0,
            'averageAttempts' => round((float) (clone $finishedGames)->where('status', GameStatus::Won)->avg('attempts'), 1),
            'sentenceRate' => ($answered = (clone $answeredSentences)->count()) > 0
                ? (int) round((clone $answeredSentences)->where('sentence_correct', true)->count() / $answered * 100)
                : 0,
        ];
    }

    /**
     * Get the played words ordered from the hardest (lowest win rate) on.
     *
     * @return Collection<int, Word>
     */
    #[Computed]
    public function hardestWords(): Collection
    {
        return Word::query()
            ->withCount([
                'gameLogs as plays_count' => $this->finished(...),
                'gameLogs as wins_count' => fn (Builder $query) => $query->where('status', GameStatus::Won),
                'gameLogs as tordi_count' => fn (Builder $query) => $query->where('tordi_used', true),
            ])
            ->withAvg(['gameLogs as average_attempts' => fn (Builder $query) => $query->where('status', GameStatus::Won)], 'attempts')
            ->whereHas('gameLogs', fn (Builder $query) => $this->finished($query))
            ->get()
            ->each(fn (Word $word) => $word->win_rate = (int) round($word->wins_count / $word->plays_count * 100))
            ->sortBy([['win_rate', 'asc'], ['plays_count', 'desc']])
            ->take(15)
            ->values();
    }

    /**
     * @return Collection<int, array{department: string, students: int, shells: int, averageShells: int}>
     */
    #[Computed]
    public function departmentStats(): Collection
    {
        $totals = User::students()->selectRaw('department, COUNT(*) as students, SUM(total_points) as shells')
            ->groupBy('department')
            ->get()
            ->keyBy(fn (User $user): string => $user->department->value ?? '');

        return collect(Department::cases())->map(function (Department $department) use ($totals): array {
            $students = (int) ($totals[$department->value]->students ?? 0);
            $shells = (int) ($totals[$department->value]->shells ?? 0);

            return [
                'department' => $department->value,
                'students' => $students,
                'shells' => $shells,
                'averageShells' => $students > 0 ? (int) round($shells / $students) : 0,
            ];
        });
    }

    public function create(): void
    {
        $this->resetForm();
        $this->publishDate = $this->firstFreeDate();

        $this->modal('word-form')->show();
    }

    public function edit(int $wordId): void
    {
        $word = Word::withCount('gameLogs')->findOrFail($wordId);

        $this->resetForm();
        $this->editingWordId = $word->id;
        $this->editingPlayedWord = $word->game_logs_count > 0;
        $this->word = $word->word;
        $this->publishDate = $word->publish_date->toDateString();
        $this->category = $word->category->value ?? '';
        $this->hint = (string) $word->hint;
        $this->translation = (string) $word->translation;
        $this->example = (string) $word->example;

        $this->modal('word-form')->show();
    }

    public function save(CloseScheduleGap $closeScheduleGap): void
    {
        Gate::authorize('manage-words');

        $this->word = Word::normalize($this->word);

        $validated = $this->validate([
            'word' => ['required', 'regex:/^[A-Z]+$/', 'min:'.self::MIN_LENGTH, 'max:'.self::MAX_LENGTH],
            'publishDate' => ['required', 'date', function (string $attribute, mixed $value, \Closure $fail): void {
                if (Word::whereDate('publish_date', $value)->whereKeyNot($this->editingWordId)->exists()) {
                    $fail('Bu tarihte zaten bir kelime var.');
                }
            }],
            'category' => ['nullable', Rule::enum(WordCategory::class)],
            'hint' => ['required', 'string', 'max:120'],
            'translation' => ['required', 'string', 'max:100'],
            'example' => ['required', 'string', 'max:200'],
        ], [
            'word.regex' => 'Kelime sadece İngilizce harflerden (A-Z) oluşmalı.',
        ]);

        $word = $this->editingWordId ? Word::findOrFail($this->editingWordId) : new Word;
        $previousDate = $word->exists ? $word->publish_date : null;

        if ($this->editingPlayedWord) {
            $validated['word'] = $word->word;
            $validated['publishDate'] = $word->publish_date->toDateString();
        }

        $word->fill([
            'word' => $validated['word'],
            'publish_date' => $validated['publishDate'],
            'category' => $validated['category'] ?: null,
            'hint' => $validated['hint'],
            'translation' => $validated['translation'],
            'example' => $validated['example'],
        ]);

        if (! $word->exampleContainsWord()) {
            $this->addError('example', 'Örnek cümle kelimeyi içermeli (Cümle Tamamlama için gerekli).');

            return;
        }

        if (str_contains(Word::normalize($validated['hint']), $word->word)) {
            $this->addError('hint', 'İpucu cevabı içeriyor, başka bir ipucu yaz.');

            return;
        }

        $isNew = ! $word->exists;
        $changes = $word->isDirty() ? array_keys($word->getDirty()) : [];
        $word->save();

        $movedWords = $previousDate && ! $previousDate->isSameDay($word->publish_date)
            ? $closeScheduleGap->handle($previousDate, exceptWordId: $word->id)
            : 0;

        if ($isNew) {
            ActivityLog::record(ActivityEvent::WordCreated, "{$word->word} kelimesi {$word->publish_date->translatedFormat('j F Y')} gününe eklendi.", $word);
        } elseif ($changes !== []) {
            ActivityLog::record(
                ActivityEvent::WordUpdated,
                "{$word->word} kelimesi düzenlendi"
                    .($previousDate && ! $previousDate->isSameDay($word->publish_date) ? " ({$previousDate->translatedFormat('j F')} → {$word->publish_date->translatedFormat('j F')})" : '')
                    .'.'.($movedWords > 0 ? " Boşluğu kapatmak için {$movedWords} kelime öne alındı." : ''),
                $word,
                ['changed' => $changes],
            );
        }

        $this->modal('word-form')->close();
        $this->resetForm();
        unset($this->calendar, $this->upcomingWeek, $this->calendarStatus);

        Flux::toast(variant: 'success', text: "{$word->word} kaydedildi.".$this->shiftedMessage($movedWords));
    }

    public function delete(int $wordId, CloseScheduleGap $closeScheduleGap): void
    {
        Gate::authorize('manage-words');

        $word = Word::withCount('gameLogs')->findOrFail($wordId);

        if ($word->game_logs_count > 0) {
            Flux::toast(variant: 'danger', text: 'Oynanmış bir kelime silinemez.');

            return;
        }

        $word->delete();
        $movedWords = $closeScheduleGap->handle($word->publish_date);

        ActivityLog::record(
            ActivityEvent::WordDeleted,
            "{$word->word} kelimesi ({$word->publish_date->translatedFormat('j F Y')}) silindi.".($movedWords > 0 ? " Sonraki {$movedWords} kelime birer gün öne kaydı." : ''),
            properties: ['word' => $word->word, 'publish_date' => $word->publish_date->toDateString(), 'moved_words' => $movedWords],
        );
        unset($this->calendar, $this->upcomingWeek, $this->calendarStatus);

        Flux::toast(text: "{$word->word} silindi.".$this->shiftedMessage($movedWords));
    }

    /**
     * Drag-and-drop in the calendar: move a word of the coming days to a new
     * place among the movable words on the page; they swap their days.
     */
    public function sortWord(int $wordId, int $position, ReorderSchedule $reorderSchedule): void
    {
        Gate::authorize('manage-words');

        $orderedWordIds = $this->calendar->getCollection()
            ->filter(fn (Word $word): bool => $word->isMovable())
            ->modelKeys();

        if ($this->showPast || ! in_array($wordId, $orderedWordIds, true)) {
            Flux::toast(variant: 'danger', text: 'Bugünün, geçmişin ya da oynanmış bir kelimenin yeri değiştirilemez.');

            return;
        }

        $orderedWordIds = array_values(array_diff($orderedWordIds, [$wordId]));
        array_splice($orderedWordIds, max(0, min($position, count($orderedWordIds))), 0, [$wordId]);

        if (! $reorderSchedule->handle($orderedWordIds)) {
            Flux::toast(variant: 'danger', text: 'Sıralama kaydedilemedi, sayfayı yenileyip tekrar dene.');

            return;
        }

        $movedWord = Word::find($wordId);
        ActivityLog::record(ActivityEvent::WordsReordered, "{$movedWord->word} kelimesi sürüklenerek {$movedWord->publish_date->translatedFormat('j F Y')} gününe taşındı; aradaki kelimelerin günleri kaydı.", $movedWord, ['order' => $orderedWordIds]);

        unset($this->calendar, $this->upcomingWeek);

        Flux::toast(variant: 'success', text: 'Kelime sırası güncellendi.');
    }

    protected function shiftedMessage(int $movedWords): string
    {
        return $movedWords > 0 ? " Boşluk kapandı: sonraki {$movedWords} kelime birer gün öne alındı." : '';
    }

    protected function resetForm(): void
    {
        $this->reset('editingWordId', 'editingPlayedWord', 'word', 'publishDate', 'category', 'hint', 'translation', 'example');
        $this->resetErrorBag();
    }

    protected function firstFreeDate(): string
    {
        $date = today();

        while (Word::whereDate('publish_date', $date)->exists()) {
            $date = $date->addDay();
        }

        return $date->toDateString();
    }

    /**
     * @param  Builder<GameLog>  $query
     * @return Builder<GameLog>
     */
    protected function finished(Builder $query): Builder
    {
        return $query->where('status', '!=', GameStatus::InProgress);
    }

    public function render(): View
    {
        return view('livewire.teacher-panel');
    }
}
