<?php

namespace App\Livewire;

use App\Actions\PickSentenceReview;
use App\Models\GameLog;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Review game shown after the daily game: fill the gap in the example
 * sentence of a previously played word.
 */
class SentenceChallenge extends Component
{
    #[Locked]
    public ?int $gameLogId = null;

    #[Locked]
    public ?string $sentence = null;

    #[Locked]
    public string $sentenceBefore = '';

    #[Locked]
    public string $sentenceAfter = '';

    #[Locked]
    public ?string $hint = null;

    /** @var list<string> */
    #[Locked]
    public array $options = [];

    #[Locked]
    public ?bool $answeredCorrectly = null;

    #[Locked]
    public ?string $chosenOption = null;

    /** @var array{word: string, match: string, translation: ?string, example: ?string}|null */
    #[Locked]
    public ?array $solution = null;

    public function mount(PickSentenceReview $pickSentenceReview): void
    {
        $gameLog = GameLog::where('user_id', Auth::id())
            ->whereHas('word', fn ($query) => $query->whereDate('publish_date', today()))
            ->first();

        if (! $gameLog?->isFinished()) {
            return;
        }

        $word = $pickSentenceReview->handle($gameLog);

        if (! $word) {
            return;
        }

        $text = $pickSentenceReview->sentenceText($gameLog, $word);

        $this->gameLogId = $gameLog->id;
        $this->sentence = preg_replace($word->sentencePattern(), '_____', $text, 1);
        [$this->sentenceBefore, , $this->sentenceAfter] = preg_split($word->sentencePattern(), $text, 2, PREG_SPLIT_DELIM_CAPTURE);
        $this->hint = $word->hint;
        $this->options = $pickSentenceReview->options($gameLog, $word);
        $this->answeredCorrectly = $gameLog->sentence_correct;

        if ($this->answeredCorrectly !== null) {
            $this->revealSolution($gameLog, $pickSentenceReview);
        }
    }

    public function answer(string $option, PickSentenceReview $pickSentenceReview): void
    {
        if (! $this->gameLogId || $this->answeredCorrectly !== null || ! in_array($option, $this->options, true)) {
            return;
        }

        $gameLog = DB::transaction(function () use ($option): GameLog {
            $gameLog = GameLog::whereKey($this->gameLogId)
                ->where('user_id', Auth::id())
                ->lockForUpdate()
                ->firstOrFail();

            if ($gameLog->sentence_correct !== null || ! $gameLog->sentenceWord) {
                return $gameLog;
            }

            $gameLog->sentence_correct = $option === $gameLog->sentenceWord->word;
            $gameLog->save();

            if ($gameLog->sentence_correct) {
                Auth::user()->earnShells(GameLog::SENTENCE_BONUS_SHELLS);
            }

            return $gameLog;
        });

        if (! $gameLog->sentenceWord) {
            $this->reset('sentence', 'options', 'gameLogId');

            return;
        }

        $this->chosenOption = $option;
        $this->answeredCorrectly = $gameLog->sentence_correct;
        $this->revealSolution($gameLog, $pickSentenceReview);

        if ($this->answeredCorrectly) {
            $this->dispatch('shells-updated');
        }

        // The game page scrolls on to the missed days (if there are any).
        $this->dispatch('sentence-answered');
    }

    protected function revealSolution(GameLog $gameLog, PickSentenceReview $pickSentenceReview): void
    {
        $word = $gameLog->sentenceWord;
        $text = $pickSentenceReview->sentenceText($gameLog, $word);

        preg_match($word->sentencePattern(), $text, $matches);

        $this->solution = [
            'word' => $word->word,
            'match' => $matches[0] ?? strtolower($word->word),
            'translation' => $word->translation,
            'example' => $text,
        ];
    }

    public function render(): View
    {
        return view('livewire.sentence-challenge');
    }
}
