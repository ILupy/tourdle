<?php

use App\Actions\EvaluateGuess;
use App\Enums\LetterStatus;

function evaluate(string $guess, string $target): array
{
    return array_map(fn (LetterStatus $status) => $status->value, (new EvaluateGuess)->handle($guess, $target));
}

it('marks letters in place, present and absent', function () {
    expect(evaluate('KALEM', 'KELAM'))->toBe(['correct', 'present', 'correct', 'present', 'correct']);
});

it('handles turkish multibyte letters', function () {
    expect(evaluate('ŞİŞLİ', 'ŞİŞLİ'))->toBe(array_fill(0, 5, 'correct'))
        ->and(evaluate('ÇÖĞÜŞ', 'ŞÜĞÖÇ'))->toBe(['present', 'present', 'correct', 'present', 'present']);
});

it('does not over report repeated letters', function () {
    expect(evaluate('AAABB', 'ABCDE'))->toBe(['correct', 'absent', 'absent', 'present', 'absent'])
        ->and(evaluate('BAAAA', 'AABBB'))->toBe(['present', 'correct', 'present', 'absent', 'absent']);
});
