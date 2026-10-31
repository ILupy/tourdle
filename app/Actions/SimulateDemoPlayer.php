<?php

namespace App\Actions;

use App\Enums\Character;
use App\Enums\GameStatus;
use App\Enums\LetterStatus;
use App\Livewire\TourdleGame;
use App\Models\GameLog;
use App\Models\User;
use App\Models\Word;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Plays today's game for a demo player like a person would: each player has
 * a skill, plays on most days at their own time of day, makes guesses that get
 * closer to the answer, sometimes asks Tordi, answers the sentence review,
 * opens the gift box and buys characters. Every decision is seeded by the
 * player and the day, so running it again on the same day changes nothing.
 */
class SimulateDemoPlayer
{
    /**
     * Demo players play between 08:00 and 23:00.
     */
    public const FIRST_MINUTE = 8 * 60;

    public const LAST_MINUTE = 23 * 60;

    public const SKILLS = ['Zorlanan', 'Orta', 'Usta'];

    /**
     * Chance (in percent) of finding the word on the given attempt per skill;
     * 'lost' is the chance of not finding it at all.
     *
     * @var array<int, array<int|string, int>>
     */
    public const ATTEMPT_CHANCES = [
        0 => [3 => 8, 4 => 22, 5 => 30, 6 => 22, 'lost' => 18],
        1 => [2 => 8, 3 => 25, 4 => 32, 5 => 20, 6 => 8, 'lost' => 7],
        2 => [2 => 25, 3 => 40, 4 => 25, 5 => 7, 6 => 2, 'lost' => 1],
    ];

    /**
     * Chance (in percent) of playing on a given day, and of answering the sentence review correctly.
     */
    public const PLAY_CHANCE = [0 => 70, 1 => 82, 2 => 92];

    public const SENTENCE_CHANCE = [0 => 50, 1 => 70, 2 => 88];

    public function __construct(
        protected EvaluateGuess $evaluateGuess,
        protected PickSentenceReview $pickSentenceReview,
        protected OpenGiftBox $openGiftBox,
        protected BuyCharacter $buyCharacter,
    ) {}

    public function skill(User $player): int
    {
        return crc32('skill'.$player->student_no) % count(self::SKILLS);
    }

    public function playsToday(User $player): bool
    {
        return $this->roll($player, 'plays') < self::PLAY_CHANCE[$this->skill($player)];
    }

    public function playTime(User $player): CarbonImmutable
    {
        $minute = self::FIRST_MINUTE + crc32('time'.$player->student_no.today()->toDateString()) % (self::LAST_MINUTE - self::FIRST_MINUTE);

        return today()->addMinutes($minute);
    }

    /**
     * Play today's word when it is the player's time (or right away with $force).
     *
     * @return GameLog|null The finished game, or null when nothing was played.
     */
    public function handle(User $player, bool $force = false): ?GameLog
    {
        $word = Word::whereDate('publish_date', today())->first();

        if (! $player->is_demo || $player->isDisabled() || ! $word) {
            return null;
        }

        if (GameLog::where('user_id', $player->id)->where('word_id', $word->id)->exists()) {
            return null;
        }

        if (! $force && (! $this->playsToday($player) || now()->lt($this->playTime($player)))) {
            return null;
        }

        $randomizer = new Randomizer(new Mt19937(crc32($player->student_no.'|'.$word->id)));
        $guesses = $this->guessesFor($word, $this->attemptsToWin($player, $randomizer), $randomizer);
        $won = end($guesses) === $word->word;
        $tordiUsed = count($guesses) >= 4 && $randomizer->getInt(1, 100) <= 30;

        $gameLog = DB::transaction(function () use ($player, $word, $guesses, $won, $tordiUsed): ?GameLog {
            $gameLog = GameLog::createOrFirst(
                ['user_id' => $player->id, 'word_id' => $word->id],
                ['game_date' => today(), 'is_catch_up' => false],
            );

            if ($gameLog->wasRecentlyCreated === false && $gameLog->isFinished()) {
                return null;
            }

            $gameLog->fill([
                'guesses' => $guesses,
                'attempts' => count($guesses),
                'status' => $won ? GameStatus::Won : GameStatus::Lost,
                'tordi_used' => $tordiUsed,
                'revealed_positions' => $tordiUsed ? [0 => Word::letters($word->word)[0]] : null,
                'shells_earned' => $won ? TourdleGame::shellsFor(count($guesses), $tordiUsed) : 0,
            ])->save();

            $player->earnShells($gameLog->shells_earned);

            return $gameLog;
        });

        if (! $gameLog) {
            return null;
        }

        $this->answerSentence($player, $gameLog, $randomizer);
        $this->openGiftBox->handle($player);
        $this->maybeBuyCharacter($player->refresh(), $randomizer);
        $player->forceFill(['last_login_at' => now()])->saveQuietly();

        return $gameLog;
    }

    /**
     * @return int|null The attempt the word is found on, or null when the player loses.
     */
    protected function attemptsToWin(User $player, Randomizer $randomizer): ?int
    {
        $roll = $randomizer->getInt(1, 100);
        $limit = 0;

        foreach (self::ATTEMPT_CHANCES[$this->skill($player)] as $attempt => $chance) {
            $limit += $chance;

            if ($roll <= $limit) {
                return $attempt === 'lost' ? null : $attempt;
            }
        }

        // Unreachable while every row of ATTEMPT_CHANCES adds up to 100 (tested).
        return null; // @codeCoverageIgnore
    }

    /**
     * Build the guesses: wrong guesses that share more and more letters with
     * the answer, then the answer itself (unless the player loses).
     *
     * @return list<string>
     */
    protected function guessesFor(Word $word, ?int $winningAttempt, Randomizer $randomizer): array
    {
        $wrongCount = $winningAttempt === null ? TourdleGame::MAX_ATTEMPTS : $winningAttempt - 1;
        $pool = Word::where('length', $word->length)
            ->where('word', '!=', $word->word)
            ->pluck('word')
            ->filter(fn (string $candidate): bool => Word::isAlphabetic($candidate))
            ->unique()
            ->values()
            ->all();

        $candidates = [];

        // A little noise per player so two players rarely make the very same guesses.
        foreach ($randomizer->shuffleArray($pool) as $candidate) {
            $candidates[$candidate] = $this->closeness($candidate, $word->word) + $randomizer->getInt(0, 3);
        }

        // Not enough real words of this length: invent look-alikes with fewer and fewer wrong letters.
        for ($index = 0; count($candidates) < $wrongCount + 2 && $index < 50; $index++) {
            $candidate = $this->mutate($word->word, max(1, $word->length - $index % $word->length), $randomizer);

            if ($candidate !== $word->word) {
                $candidates[$candidate] = $this->closeness($candidate, $word->word);
            }
        }

        asort($candidates);
        $ordered = array_keys($candidates);
        $guesses = [];

        // Spread the picks from far to close so the colours improve like a real game.
        for ($step = 0; $step < $wrongCount && $ordered !== []; $step++) {
            $position = (int) round(($step + 1) / ($wrongCount + 1) * (count($ordered) - 1));
            $guesses[] = $ordered[$position];
            array_splice($ordered, $position, 1);
        }

        if ($winningAttempt !== null) {
            $guesses[] = $word->word;
        }

        return $guesses;
    }

    protected function closeness(string $guess, string $answer): int
    {
        return array_sum(array_map(
            fn (LetterStatus $status): int => match ($status) {
                LetterStatus::Correct => 2,
                LetterStatus::Present => 1,
                LetterStatus::Absent => 0,
            },
            $this->evaluateGuess->handle($guess, $answer),
        ));
    }

    protected function mutate(string $answer, int $changes, Randomizer $randomizer): string
    {
        $letters = Word::letters($answer);
        $positions = $randomizer->pickArrayKeys($letters, min($changes, count($letters)));

        foreach ($positions as $position) {
            $letters[$position] = chr($randomizer->getInt(ord('A'), ord('Z')));
        }

        return implode('', $letters);
    }

    protected function answerSentence(User $player, GameLog $gameLog, Randomizer $randomizer): void
    {
        $reviewWord = $this->pickSentenceReview->handle($gameLog);

        if (! $reviewWord) {
            return;
        }

        $correct = $randomizer->getInt(1, 100) <= self::SENTENCE_CHANCE[$this->skill($player)];

        $gameLog->forceFill(['sentence_correct' => $correct])->save();

        if ($correct) {
            $player->earnShells(GameLog::SENTENCE_BONUS_SHELLS);
        }
    }

    /**
     * Now and then treat themselves to a better character they can afford
     * (only one worth more than the one they wear).
     */
    protected function maybeBuyCharacter(User $player, Randomizer $randomizer): void
    {
        if ($randomizer->getInt(1, 100) > 35) {
            return;
        }

        $upgrades = collect(Character::cases())
            ->filter(fn (Character $character): bool => $character->price() > $player->character()->price()
                && $character->price() <= $player->total_shells
                && ! $player->owns($character))
            ->values()
            ->all();

        // Everyone has their own taste: a random affordable upgrade, not always the priciest one.
        $upgrade = $upgrades === [] ? null : $upgrades[$randomizer->getInt(0, count($upgrades) - 1)];

        if ($upgrade) {
            $this->buyCharacter->handle($player, $upgrade);
        }
    }

    /**
     * A stable 1-100 roll for the player, the day and the purpose.
     */
    protected function roll(User $player, string $purpose): int
    {
        return crc32($purpose.$player->student_no.today()->toDateString()) % 100 + 1;
    }
}
