<?php

namespace App\Livewire;

use App\Enums\ActivityEvent;
use App\Models\ActivityLog;
use App\Models\Sentence;
use App\Models\Word;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Teacher tool to manage the fill-in-the-blank sentences of each word.
 */
class SentenceManager extends Component
{
    public const MAX_LENGTH = 200;

    public string $search = '';

    #[Locked]
    public ?int $selectedWordId = null;

    public string $newSentence = '';

    #[Locked]
    public ?int $editingSentenceId = null;

    public string $editingText = '';

    public function mount(): void
    {
        Gate::authorize('manage-words');

        $this->selectedWordId = Word::whereDate('publish_date', '>=', today())->orderBy('publish_date')->value('id');
    }

    /**
     * @return Collection<int, Word>
     */
    #[Computed]
    public function words(): Collection
    {
        $search = Word::normalize($this->search);

        return Word::query()
            ->withCount('sentences')
            ->when($search !== '', fn ($query) => $query->where('word', 'like', "%{$search}%"))
            ->orderBy('word')
            ->limit(60)
            ->get(['id', 'word', 'category', 'publish_date']);
    }

    #[Computed]
    public function selectedWord(): ?Word
    {
        return $this->selectedWordId ? Word::with(['sentences' => fn ($query) => $query->latest('id')])->find($this->selectedWordId) : null;
    }

    #[Computed]
    public function totalSentences(): int
    {
        return Sentence::count();
    }

    public function selectWord(int $wordId): void
    {
        $this->selectedWordId = Word::findOrFail($wordId)->id;
        $this->reset('newSentence', 'editingSentenceId', 'editingText');
        $this->resetErrorBag();
    }

    public function addSentence(): void
    {
        Gate::authorize('manage-words');

        $word = $this->selectedWord ?? abort(404);
        $text = $this->validateSentence('newSentence', $this->newSentence, $word);

        if ($text === null) {
            return;
        }

        $sentence = $word->sentences()->create(['text' => $text]);
        ActivityLog::record(ActivityEvent::SentenceCreated, "{$word->word} için cümle eklendi: {$text}", $sentence);

        $this->reset('newSentence');
        unset($this->selectedWord, $this->words, $this->totalSentences);

        Flux::toast(variant: 'success', text: 'Cümle eklendi.');
    }

    public function editSentence(int $sentenceId): void
    {
        $sentence = $this->sentenceOfSelectedWord($sentenceId);

        $this->editingSentenceId = $sentence->id;
        $this->editingText = $sentence->text;
        $this->resetErrorBag();
    }

    public function updateSentence(): void
    {
        Gate::authorize('manage-words');

        $sentence = $this->sentenceOfSelectedWord((int) $this->editingSentenceId);
        $text = $this->validateSentence('editingText', $this->editingText, $sentence->word, $sentence->id);

        if ($text === null) {
            return;
        }

        $sentence->update(['text' => $text]);
        ActivityLog::record(ActivityEvent::SentenceUpdated, "{$sentence->word->word} için cümle düzenlendi: {$text}", $sentence);

        $this->reset('editingSentenceId', 'editingText');
        unset($this->selectedWord);
    }

    public function cancelEditing(): void
    {
        $this->reset('editingSentenceId', 'editingText');
        $this->resetErrorBag();
    }

    public function deleteSentence(int $sentenceId): void
    {
        Gate::authorize('manage-words');

        $sentence = $this->sentenceOfSelectedWord($sentenceId);
        $sentence->delete();
        ActivityLog::record(ActivityEvent::SentenceDeleted, "{$sentence->word->word} için cümle silindi: {$sentence->text}");

        unset($this->selectedWord, $this->words, $this->totalSentences);
    }

    /**
     * Turn the sentence into the gap-fill preview shown to students.
     */
    public function blankPreview(Word $word, string $text): string
    {
        return preg_replace($word->sentencePattern(), '_____', $text, 1);
    }

    /**
     * Validate a sentence and return its trimmed text, or null when invalid.
     */
    protected function validateSentence(string $field, string $text, Word $word, ?int $ignoreSentenceId = null): ?string
    {
        $this->validate([$field => ['required', 'string', 'max:'.self::MAX_LENGTH]], [
            "{$field}.required" => 'Bir cümle yaz.',
            "{$field}.max" => 'Cümle en fazla '.self::MAX_LENGTH.' karakter olabilir.',
        ]);

        $text = trim($text);

        if (! $word->appearsIn($text)) {
            $this->addError($field, "Cümle \"{$word->word}\" kelimesini içermeli; boşluk bu kelimenin yerine gelir.");

            return null;
        }

        if ($word->sentences()->where('text', $text)->whereKeyNot($ignoreSentenceId)->exists() || $text === $word->example) {
            $this->addError($field, 'Bu cümle bu kelime için zaten var.');

            return null;
        }

        return $text;
    }

    protected function sentenceOfSelectedWord(int $sentenceId): Sentence
    {
        return Sentence::where('word_id', $this->selectedWordId)->findOrFail($sentenceId);
    }

    public function render(): View
    {
        return view('livewire.sentence-manager');
    }
}
