<?php

namespace App\Actions;

use App\Enums\LetterStatus;
use App\Models\Word;

class EvaluateGuess
{
    /**
     * Evaluate a guess against the target word using Wordle rules.
     *
     * Exact matches are resolved first, then remaining letters are marked as
     * present only as many times as they are still unused in the target, so
     * repeated letters are never over-reported.
     *
     * @return list<LetterStatus>
     */
    public function handle(string $guess, string $target): array
    {
        $guessLetters = Word::letters($guess);
        $targetLetters = Word::letters($target);

        $statuses = array_fill(0, count($guessLetters), LetterStatus::Absent);
        $remainingLetterCounts = [];

        foreach ($guessLetters as $index => $letter) {
            if (($targetLetters[$index] ?? null) === $letter) {
                $statuses[$index] = LetterStatus::Correct;
            } elseif (isset($targetLetters[$index])) {
                $remainingLetterCounts[$targetLetters[$index]] = ($remainingLetterCounts[$targetLetters[$index]] ?? 0) + 1;
            }
        }

        foreach ($guessLetters as $index => $letter) {
            if ($statuses[$index] === LetterStatus::Correct) {
                continue;
            }

            if (($remainingLetterCounts[$letter] ?? 0) > 0) {
                $statuses[$index] = LetterStatus::Present;
                $remainingLetterCounts[$letter]--;
            }
        }

        return $statuses;
    }
}
