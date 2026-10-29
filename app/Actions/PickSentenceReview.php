<?php

namespace App\Actions;

use App\Enums\GameStatus;
use App\Models\GameLog;
use App\Models\Sentence;
use App\Models\Word;
use Illuminate\Support\Collection;
use Random\Engine\Mt19937;
use Random\Randomizer;

class PickSentenceReview
{
    public const OPTION_COUNT = 4;

    /**
     * Pick (once) the word to review in the sentence completion after a game.
     * Words the player has already played are preferred, then other words
     * that were published before today.
     */
    public function handle(GameLog $gameLog): ?Word
    {
        if ($gameLog->sentence_word_id) {
            return $gameLog->sentenceWord;
        }

        $candidates = $this->usableWords(
            Word::whereKeyNot($gameLog->word_id)->whereHas(
                'gameLogs',
                fn ($query) => $query->where('user_id', $gameLog->user_id)->where('status', '!=', GameStatus::InProgress),
            ),
        );

        if ($candidates->isEmpty()) {
            $candidates = $this->usableWords(
                Word::whereKeyNot($gameLog->word_id)->whereDate('publish_date', '<', today()),
            );
        }

        if ($candidates->isEmpty()) {
            return null;
        }

        $randomizer = $this->randomizer($gameLog);
        $word = $candidates->values()->get($randomizer->getInt(0, $candidates->count() - 1));

        $sentenceIds = [null, ...$word->sentences
            ->filter(fn (Sentence $sentence): bool => $word->appearsIn($sentence->text))
            ->pluck('id')
            ->all()];

        $gameLog->update([
            'sentence_word_id' => $word->id,
            'sentence_id' => $sentenceIds[$randomizer->getInt(0, count($sentenceIds) - 1)],
        ]);

        return $word;
    }

    /**
     * Get the sentence asked for the game: one of the word's extra sentences,
     * or its example sentence when none was picked (or it was deleted).
     */
    public function sentenceText(GameLog $gameLog, Word $word): string
    {
        $sentence = $gameLog->sentence;

        return $sentence && $word->appearsIn($sentence->text) ? $sentence->text : $word->example;
    }

    /**
     * Get the shuffled answer options: the answer and three other words,
     * preferably from the same category and already published. Today's
     * word is never used, it would be too obvious.
     *
     * @return list<string>
     */
    public function options(GameLog $gameLog, Word $answer): array
    {
        $randomizer = $this->randomizer($gameLog);

        $otherWords = Word::where('word', '!=', $answer->word)
            ->whereKeyNot($gameLog->word_id)
            ->orderByRaw('publish_date > ?', [today()->toDateString()])
            ->orderBy('id')
            ->get(['word', 'category', 'publish_date'])
            ->filter(fn (Word $word): bool => Word::isAlphabetic($word->word) && $word->word !== $answer->word)
            ->unique('word');

        [$sameCategory, $otherCategories] = $otherWords->partition(fn (Word $word): bool => $word->category === $answer->category);

        $distractors = collect([$sameCategory, $otherCategories])
            ->flatMap(fn (Collection $words): array => $randomizer->shuffleArray($words->pluck('word')->all()))
            ->take(self::OPTION_COUNT - 1)
            ->all();

        return $randomizer->shuffleArray([$answer->word, ...$distractors]);
    }

    /**
     * Get the words whose example sentence can be turned into a gap-fill.
     *
     * @param  \Illuminate\Database\Eloquent\Builder<Word>  $query
     * @return Collection<int, Word>
     */
    protected function usableWords($query): Collection
    {
        return $query->whereNotNull('example')
            ->with('sentences')
            ->orderBy('id')
            ->get()
            ->filter(fn (Word $word): bool => Word::isAlphabetic($word->word) && $word->exampleContainsWord());
    }

    /**
     * Get a randomizer that gives the same results for the same game.
     */
    protected function randomizer(GameLog $gameLog): Randomizer
    {
        return new Randomizer(new Mt19937($gameLog->id));
    }
}
