<?php

namespace App\Livewire;

use App\Enums\GameStatus;
use App\Enums\WordCategory;
use App\Models\GameLog;
use App\Models\Word;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Kelime Defterim')]
class WordBook extends Component
{
    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $category = '';

    #[Url(except: '')]
    public string $result = '';

    /**
     * Get every word the player has met, newest first: the daily words they
     * finished and the review words they missed in the sentence completion.
     * Lost words and missed review words are marked to be reviewed.
     *
     * @return Collection<int, array{id: int, word: string, translation: ?string, hint: ?string, example: ?string, exampleHtml: ?string, category: ?WordCategory, source: string, won: bool, needsReview: bool, attempts: int, date: string}>
     */
    #[Computed]
    public function allEntries(): Collection
    {
        $gameLogs = GameLog::with(['word', 'sentenceWord'])
            ->where('user_id', Auth::id())
            ->where('status', '!=', GameStatus::InProgress)
            ->orderByDesc('game_date')
            ->get();

        $missedReviewWordIds = $gameLogs->where('sentence_correct', false)->pluck('sentence_word_id')->filter()->all();

        $dailyEntries = $gameLogs
            ->filter(fn (GameLog $gameLog): bool => $gameLog->word !== null)
            ->map(fn (GameLog $gameLog): array => $this->entry($gameLog->word, $gameLog, 'daily', [
                'won' => $gameLog->status === GameStatus::Won,
                'needsReview' => $gameLog->status !== GameStatus::Won || in_array($gameLog->word_id, $missedReviewWordIds, true),
            ]));

        $missedReviewEntries = $gameLogs
            ->filter(fn (GameLog $gameLog): bool => $gameLog->sentence_correct === false && $gameLog->sentenceWord !== null)
            ->map(fn (GameLog $gameLog): array => $this->entry($gameLog->sentenceWord, $gameLog, 'sentence', [
                'won' => false,
                'needsReview' => true,
            ]));

        return $dailyEntries->concat($missedReviewEntries)->unique('id')->values();
    }

    /**
     * @param  array{won: bool, needsReview: bool}  $result
     * @return array<string, mixed>
     */
    protected function entry(Word $word, GameLog $gameLog, string $source, array $result): array
    {
        return [
            'id' => $word->id,
            'word' => $word->word,
            'translation' => $word->translation,
            'hint' => $word->hint,
            'example' => $word->example,
            'exampleHtml' => $word->example ? preg_replace(
                $word->sentencePattern(allowSuffix: true),
                '<strong class="font-bold not-italic text-[#003366] dark:text-[#FFCC00]">$1$2</strong>',
                e($word->example),
            ) : null,
            'category' => $word->category,
            'source' => $source,
            'catchUp' => $source === 'daily' && $gameLog->is_catch_up,
            ...$result,
            'attempts' => $gameLog->attempts,
            'date' => $gameLog->game_date->translatedFormat('j F Y'),
        ];
    }

    /**
     * Get the entries matching the current filters.
     *
     * @return Collection<int, array<string, mixed>>
     */
    #[Computed]
    public function entries(): Collection
    {
        $search = mb_strtolower(trim($this->search));

        return $this->allEntries
            ->when($search !== '', fn (Collection $entries) => $entries->filter(
                fn (array $entry): bool => str_contains(mb_strtolower($entry['word']), $search)
                    || str_contains(mb_strtolower((string) $entry['translation']), $search),
            ))
            ->when($this->category !== '', fn (Collection $entries) => $entries->filter(
                fn (array $entry): bool => $entry['category']?->value === $this->category,
            ))
            ->when($this->result !== '', fn (Collection $entries) => $entries->filter(
                fn (array $entry): bool => $entry['needsReview'] === ($this->result === 'review'),
            ))
            ->values();
    }

    /**
     * Get the cards used by the flashcard review.
     *
     * @return list<array{word: string, translation: ?string, example: ?string, hint: ?string}>
     */
    #[Computed]
    public function flashcards(): array
    {
        return $this->entries
            ->map(fn (array $entry): array => [
                'word' => $entry['word'],
                'translation' => $entry['translation'],
                'example' => $entry['example'],
                'hint' => $entry['hint'],
            ])
            ->all();
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'category', 'result');
    }

    public function render()
    {
        return view('livewire.word-book');
    }
}
