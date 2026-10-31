<?php

namespace App\Livewire;

use App\Actions\EvaluateGuess;
use App\Enums\GameStatus;
use App\Enums\LetterStatus;
use App\Enums\WordCategory;
use App\Models\GameLog;
use App\Models\Word;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * @property-read list<list<array{letter: string, status: LetterStatus}>> $rows
 * @property-read string $resultGrid
 * @property-read array{played: int, wins: int, winRate: int, streak: int} $stats
 * @property-read array<string, mixed>|null $classResults
 * @property-read string $resultTitle
 */
class TourdleGame extends Component
{
    public const MAX_ATTEMPTS = 6;

    public const TORDI_UNLOCK_ATTEMPTS = 3;

    /**
     * Shells (and points) earned when the word is found on the given attempt.
     *
     * @var array<int, int>
     */
    public const SHELLS_BY_ATTEMPT = [1 => 100, 2 => 80, 3 => 60, 4 => 40, 5 => 20, 6 => 10];

    /**
     * Shells (and points) taken from the reward of a game where Tordi helped.
     */
    public const TORDI_COST = 10;

    /**
     * Missed words of this many past days can be played later (without shells).
     */
    public const CATCH_UP_DAYS = 3;

    /**
     * From this hour on, a player who has not played today is reminded that
     * their streak ends at midnight.
     */
    public const STREAK_WARNING_HOUR = 18;

    /**
     * Q keyboard layout (English letters only) used by the on-screen keyboard.
     *
     * @var list<list<string>>
     */
    public const KEYBOARD_ROWS = [
        ['Q', 'W', 'E', 'R', 'T', 'Y', 'U', 'I', 'O', 'P'],
        ['A', 'S', 'D', 'F', 'G', 'H', 'J', 'K', 'L'],
        ['Z', 'X', 'C', 'V', 'B', 'N', 'M'],
    ];

    #[Locked]
    public ?Word $wordOfTheDay = null;

    /** @var list<string> */
    #[Locked]
    public array $guesses = [];

    public string $currentGuess = '';

    #[Locked]
    public int $maxAttempts = self::MAX_ATTEMPTS;

    #[Locked]
    public bool $isFinished = false;

    #[Locked]
    public string $message = '';

    #[Locked]
    public string $status = 'in_progress';

    #[Locked]
    public bool $tordiUsed = false;

    #[Locked]
    public int $shellsEarned = 0;

    /**
     * True only in the request where the word was just guessed: the sentence
     * completion then appears after a short pause instead of immediately.
     */
    #[Locked]
    public bool $revealSentenceAfterWin = false;

    /**
     * The row that was just guessed: its tiles turn over one by one.
     */
    #[Locked]
    public ?int $revealRowIndex = null;

    /** @var array<int, string> Letter positions revealed by Tordi. */
    #[Locked]
    public array $revealedPositions = [];

    /**
     * True when a missed day is played later: no shells, no streak.
     */
    #[Locked]
    public bool $isCatchUp = false;

    public function mount(?Word $word = null): void
    {
        if ($word?->exists) {
            abort_unless($this->canCatchUp($word), 404);

            $this->isCatchUp = true;
        }

        $this->wordOfTheDay = $this->isCatchUp ? $word : Word::whereDate('publish_date', today())->first();

        if (! $this->wordOfTheDay) {
            $this->message = 'Bugünün kelimesi yolda, lütfen beklemede kal!';
            $this->isFinished = true;

            return;
        }

        $gameLog = GameLog::where('user_id', Auth::id())
            ->where('word_id', $this->wordOfTheDay->id)
            ->first();

        if ($gameLog) {
            $this->syncFromGameLog($gameLog);
        }
    }

    public function submitGuess(): void
    {
        if ($this->isFinished || ! $this->wordOfTheDay || $this->dayHasChanged()) {
            return;
        }

        $guess = Word::normalize($this->currentGuess);

        if (mb_strlen($guess) !== $this->wordOfTheDay->length) {
            $this->rejectGuess("Kelime {$this->wordOfTheDay->length} harfli olmalı!");

            return;
        }

        if (! Word::isAlphabetic($guess)) {
            $this->rejectGuess('Sadece İngilizce harfler (A-Z) kullanabilirsin!');

            return;
        }

        if (in_array($guess, $this->guesses, true)) {
            $this->rejectGuess('Bu kelimeyi zaten denedin!');

            return;
        }

        if ($this->isGuessingTooFast()) {
            return;
        }

        $gameLog = DB::transaction(function () use ($guess): GameLog {
            $gameLog = $this->lockGameLog();

            if ($gameLog->isFinished()) {
                return $gameLog;
            }

            $guesses = [...($gameLog->guesses ?? []), $guess];
            $gameLog->guesses = $guesses;
            $gameLog->attempts = count($guesses);

            if ($guess === $this->wordOfTheDay->word) {
                $gameLog->status = GameStatus::Won;
                $gameLog->shells_earned = $this->isCatchUp ? 0 : self::shellsFor(count($guesses), $gameLog->tordi_used);
                Auth::user()->earnShells($gameLog->shells_earned);
            } elseif (count($guesses) >= self::MAX_ATTEMPTS) {
                $gameLog->status = GameStatus::Lost;
            }

            $gameLog->save();

            return $gameLog;
        });

        $this->currentGuess = '';
        $this->resetErrorBag();
        $this->syncFromGameLog($gameLog);
        $this->revealRowIndex = count($this->guesses) - 1;

        if ($this->isFinished) {
            unset($this->stats, $this->missedDays);
            $this->revealSentenceAfterWin = ! $this->isCatchUp && $this->status === GameStatus::Won->value;
            $this->dispatch('game-finished');

            // A finished missed day: the page scrolls back to the remaining missed days.
            if ($this->isCatchUp) {
                $this->dispatch('catch-up-finished');
            }
        } else {
            // A new row opened: the page follows the keyboard down.
            $this->dispatch('guess-added');
        }
    }

    /**
     * Tordi (Hint) Sistemi: reveals one letter that has not been found yet.
     */
    public function useTordiHint(): void
    {
        if ($this->isFinished || ! $this->wordOfTheDay || ! $this->canUseTordi() || $this->dayHasChanged()) {
            return;
        }

        $revealedPosition = DB::transaction(function (): ?int {
            $gameLog = $this->lockGameLog();

            if ($gameLog->isFinished() || $gameLog->tordi_used || count($gameLog->guesses ?? []) < self::TORDI_UNLOCK_ATTEMPTS) {
                $this->syncFromGameLog($gameLog);

                return null;
            }

            $revealedPositions = $gameLog->revealed_positions ?? [];
            $unrevealedPositions = $this->unrevealedPositions($gameLog->guesses ?? [], $revealedPositions);

            if ($unrevealedPositions === []) {
                return null;
            }

            $position = $unrevealedPositions[array_rand($unrevealedPositions)];

            $revealedPositions[$position] = Word::letters($this->wordOfTheDay->word)[$position];

            $gameLog->tordi_used = true;
            $gameLog->revealed_positions = $revealedPositions;
            $gameLog->save();

            $this->syncFromGameLog($gameLog);

            return $position;
        });

        if ($revealedPosition === null) {
            Flux::toast(text: 'Tordi\'nin fısıldayacak yeni bir harfi yok, tüm harfleri zaten yerinde buldun!');

            return;
        }

        Flux::toast(variant: 'success', text: 'Tordi bir harfi fısıldadı!');
    }

    /**
     * Re-render the wallet after bonus shells were earned elsewhere.
     */
    #[On('shells-updated')]
    public function refreshWallet(): void
    {
        $this->revealSentenceAfterWin = false;
    }

    public function canUseTordi(): bool
    {
        return ! $this->tordiUsed && count($this->guesses) >= self::TORDI_UNLOCK_ATTEMPTS;
    }

    /**
     * Get the evaluated rows for all submitted guesses.
     *
     * @return list<list<array{letter: string, status: LetterStatus}>>
     */
    #[Computed]
    public function rows(): array
    {
        if (! $this->wordOfTheDay) {
            return [];
        }

        $evaluator = new EvaluateGuess;

        return array_map(function (string $guess) use ($evaluator): array {
            $statuses = $evaluator->handle($guess, $this->wordOfTheDay->word);

            return array_map(
                fn (string $letter, LetterStatus $status): array => ['letter' => $letter, 'status' => $status],
                Word::letters($guess),
                $statuses,
            );
        }, $this->guesses);
    }

    /**
     * Get the vocabulary card (meaning and example) shown once the game is over.
     *
     * @return array{word: string, category: ?WordCategory, hint: ?string, translation: ?string, example: ?string, exampleHtml: ?string}|null
     */
    #[Computed]
    public function wordCard(): ?array
    {
        if (! $this->isFinished || ! $this->wordOfTheDay) {
            return null;
        }

        $example = $this->wordOfTheDay->example;

        return [
            'word' => $this->wordOfTheDay->word,
            'category' => $this->wordOfTheDay->category,
            'hint' => $this->wordOfTheDay->hint,
            'translation' => $this->wordOfTheDay->translation,
            'example' => $example,
            'exampleHtml' => $example ? $this->wordOfTheDay->highlightIn(
                $example,
                'mark',
                'bg-transparent font-bold text-[#003366] underline decoration-[#FFCC00] decoration-4 underline-offset-4 dark:text-[#FFCC00]',
            ) : null,
        ];
    }

    /**
     * Get the guesses as coloured squares, without the letters.
     */
    #[Computed]
    public function resultGrid(): string
    {
        $squares = [
            LetterStatus::Correct->value => '🟩',
            LetterStatus::Present->value => '🟨',
            LetterStatus::Absent->value => '⬜',
        ];

        return collect($this->rows)
            ->map(fn (array $row): string => implode('', array_map(fn (array $cell): string => $squares[$cell['status']->value], $row)))
            ->implode("\n");
    }

    /**
     * Get the spoiler free result players can share with their class.
     */
    #[Computed]
    public function shareText(): ?string
    {
        if (! $this->isFinished || ! $this->wordOfTheDay || $this->guesses === []) {
            return null;
        }

        $score = $this->status === GameStatus::Won->value ? count($this->guesses) : 'X';
        $tordi = $this->tordiUsed ? ' · Tordi yardımıyla' : '';
        $catchUp = $this->isCatchUp ? ' (telafi)' : '';

        return "Tourdle {$this->wordOfTheDay->publish_date->format('d.m.Y')}{$catchUp} · {$score}/".self::MAX_ATTEMPTS.$tordi
            ."\n\n".$this->resultGrid
            ."\n\n".rtrim(config('app.url'), '/');
    }

    /**
     * Get the best known status of every guessed letter for the keyboard.
     *
     * @return array<string, LetterStatus>
     */
    #[Computed]
    public function keyboardStatuses(): array
    {
        $statuses = [];

        foreach ($this->rows as $row) {
            foreach ($row as $cell) {
                $known = $statuses[$cell['letter']] ?? null;

                if (! $known || $cell['status']->priority() > $known->priority()) {
                    $statuses[$cell['letter']] = $cell['status'];
                }
            }
        }

        return $statuses;
    }

    /**
     * Get a short, cheerful title for the finished game.
     */
    #[Computed]
    public function resultTitle(): string
    {
        if ($this->status !== GameStatus::Won->value) {
            return 'Bu sefer olmadı';
        }

        return match (count($this->guesses)) {
            1 => 'Tek seferde, efsane!',
            2 => 'Muhteşem!',
            3 => 'Harika iş!',
            4 => 'Çok iyi!',
            5 => 'Fena değil!',
            default => 'Kıl payı!',
        };
    }

    /**
     * How the class did on today's word: players, winners, the spread of the
     * winning attempts and where the current player stands.
     *
     * @return array{played: int, won: int, average: float, distribution: array<int|string, int>, mine: int|string|null, topPercent: int|null}|null
     */
    #[Computed]
    public function classResults(): ?array
    {
        if (! $this->isFinished || $this->isCatchUp || ! $this->wordOfTheDay) {
            return null;
        }

        $logs = GameLog::where('word_id', $this->wordOfTheDay->id)
            ->where('is_catch_up', false)
            ->where('status', '!=', GameStatus::InProgress)
            ->where(fn ($query) => $query
                ->where('user_id', Auth::id())
                ->orWhereHas('user', fn ($query) => $query->students()))
            ->get(['user_id', 'status', 'attempts']);

        $winners = $logs->where('status', GameStatus::Won);
        $distribution = collect(range(1, self::MAX_ATTEMPTS))
            ->mapWithKeys(fn (int $attempt): array => [$attempt => $winners->where('attempts', $attempt)->count()])
            ->all();
        $distribution['X'] = $logs->where('status', GameStatus::Lost)->count();

        $won = $this->status === GameStatus::Won->value;
        $attempts = count($this->guesses);
        $better = $winners->where('attempts', '<', $attempts)->count();

        return [
            'played' => $logs->count(),
            'won' => $winners->count(),
            'average' => round((float) $winners->avg('attempts'), 1),
            'distribution' => $distribution,
            'mine' => $won ? $attempts : 'X',
            'topPercent' => $won && $logs->count() > 1 ? max(1, (int) ceil(($better + 1) / $logs->count() * 100)) : null,
        ];
    }

    /**
     * Everything the browser needs to draw the result card as a PNG (see
     * resources/js/result-card-image.js); mirrors the card on the page.
     *
     * @return array<string, mixed>|null
     */
    #[Computed]
    public function shareCardData(): ?array
    {
        if (! $this->isFinished || ! $this->wordOfTheDay || $this->guesses === []) {
            return null;
        }

        $won = $this->status === GameStatus::Won->value;
        $icon = fn (string $name): string => asset($name === 'tordi' ? 'images/pixel/characters/tordi.png' : "images/pixel/icons/{$name}.png");
        $chips = [];

        if ($won && ! $this->isCatchUp) {
            $chips[] = ['text' => "+{$this->shellsEarned} Shells", 'icon' => $icon('shell'), 'primary' => true];
            $chips[] = ['text' => "+{$this->shellsEarned} puan", 'icon' => $icon('star'), 'primary' => false];
        }

        if ($this->tordiUsed) {
            $chips[] = ['text' => 'Tordi -'.self::TORDI_COST, 'icon' => $icon('tordi'), 'primary' => false];
        }

        if (! $this->isCatchUp && $this->stats['streak'] > 0) {
            $chips[] = ['text' => $this->stats['streak'].' gün seri', 'icon' => $icon('fire'), 'primary' => false];
        }

        $results = $this->classResults;

        return [
            'avatar' => asset('images/pixel/'.Auth::user()->character()->pixelPath().'.png'),
            'meta' => ($won ? count($this->guesses) : 'X').'/'.self::MAX_ATTEMPTS.' · '.$this->wordOfTheDay->publish_date->translatedFormat('j F').($this->isCatchUp ? ' · telafi' : ''),
            'title' => $this->resultTitle,
            'subtitle' => $this->message,
            'chips' => $chips,
            'rows' => array_map(fn (array $row): array => array_map(fn (array $cell): string => $cell['status']->value, $row), $this->rows),
            'results' => $results && $results['played'] > 0 ? [
                'played' => $results['played'],
                'boxes' => [
                    [(string) $results['won'], 'buldu'],
                    ['%'.(int) round($results['won'] / $results['played'] * 100), 'başarı'],
                    [$results['won'] > 0 ? (string) $results['average'] : '—', 'ort. deneme'],
                ],
                'distribution' => collect((array) $results['distribution'])
                    ->map(fn (int $count, int|string $attempt): array => [$attempt, $count, (string) $results['mine'] === (string) $attempt])
                    ->values()
                    ->all(),
                'topText' => $results['topPercent'] ? "Bugün oynayanlar arasında ilk %{$results['topPercent']}'lik dilimdesin!" : null,
            ] : null,
            'wordmark' => asset('images/wordmark-dark.webp'),
            'signature' => 'Günün turizm kelimesi · '.parse_url((string) config('app.url'), PHP_URL_HOST),
            'fileName' => 'tourdle-'.$this->wordOfTheDay->publish_date->toDateString().'.png',
        ];
    }

    /**
     * Seconds until the next word comes out at midnight.
     */
    #[Computed]
    public function secondsUntilNextWord(): int
    {
        return (int) now()->diffInSeconds(today()->addDay());
    }

    /**
     * Get the current user's game statistics.
     *
     * @return array{played: int, wins: int, winRate: int, streak: int}
     */
    #[Computed]
    public function stats(): array
    {
        $finishedLogs = GameLog::daily()
            ->where('user_id', Auth::id())
            ->where('status', '!=', GameStatus::InProgress)
            ->orderByDesc('game_date')
            ->get(['game_date', 'status']);

        $played = $finishedLogs->count();
        $wins = $finishedLogs->where('status', GameStatus::Won)->count();

        $streak = 0;
        $expectedDate = $finishedLogs->first()?->game_date->isToday() ? today() : today()->subDay();

        foreach ($finishedLogs as $gameLog) {
            if ($gameLog->status !== GameStatus::Won || ! $gameLog->game_date->isSameDay($expectedDate)) {
                break;
            }

            $streak++;
            $expectedDate = $expectedDate->subDay();
        }

        return [
            'played' => $played,
            'wins' => $wins,
            'winRate' => $played > 0 ? (int) round($wins / $played * 100) : 0,
            'streak' => $streak,
        ];
    }

    /**
     * The streak that ends at midnight unless today's word is played (0 when
     * there is nothing to warn about).
     */
    #[Computed]
    public function streakAtRisk(): int
    {
        if ($this->isCatchUp || $this->isFinished || ! $this->wordOfTheDay || now()->hour < self::STREAK_WARNING_HOUR) {
            return 0;
        }

        return $this->stats['streak'];
    }

    /**
     * Calculate the reward of a won game; Tordi's help costs a few shells.
     */
    public static function shellsFor(int $attempts, bool $tordiUsed = false): int
    {
        $shells = self::SHELLS_BY_ATTEMPT[$attempts] ?? 0;

        return max($shells - ($tordiUsed ? self::TORDI_COST : 0), 0);
    }

    /**
     * Enforce a short pause between two guesses of the same word so scripts
     * cannot flood the server (see tourdle.guess_cooldown_seconds).
     */
    /**
     * Refuse the guess: the row shakes and the message pops up above the tiles.
     */
    protected function rejectGuess(string $message, bool $sticky = false): void
    {
        $this->addError('currentGuess', $message);
        $this->dispatch('guess-rejected', message: $message, sticky: $sticky);
    }

    protected function isGuessingTooFast(): bool
    {
        $cooldown = (int) config('tourdle.guess_cooldown_seconds');

        if ($cooldown <= 0) {
            return false;
        }

        $throttleKey = 'guess:'.Auth::id().':'.$this->wordOfTheDay->id;

        if (RateLimiter::tooManyAttempts($throttleKey, 1)) {
            $this->rejectGuess('Biraz yavaş! '.max(1, RateLimiter::availableIn($throttleKey)).' sn sonra tekrar dene.');

            return true;
        }

        RateLimiter::hit($throttleKey, $cooldown);

        return false;
    }

    /**
     * Fetch (or create) today's game log and lock it for the current transaction.
     */
    protected function lockGameLog(): GameLog
    {
        $gameLog = GameLog::createOrFirst(
            ['user_id' => Auth::id(), 'word_id' => $this->wordOfTheDay->id],
            ['game_date' => today(), 'is_catch_up' => $this->isCatchUp],
        );

        return GameLog::whereKey($gameLog->getKey())->lockForUpdate()->firstOrFail();
    }

    /**
     * Get the positions that were never guessed correctly nor revealed yet.
     *
     * @param  list<string>  $guesses
     * @param  array<int, string>  $revealedPositions
     * @return list<int>
     */
    protected function unrevealedPositions(array $guesses, array $revealedPositions): array
    {
        $targetLetters = Word::letters($this->wordOfTheDay->word);
        $guessedLetters = array_map(Word::letters(...), $guesses);

        return array_values(array_filter(
            array_keys($targetLetters),
            fn (int $position): bool => ! isset($revealedPositions[$position])
                && ! collect($guessedLetters)->contains(fn (array $letters): bool => ($letters[$position] ?? null) === $targetLetters[$position]),
        ));
    }

    /**
     * Mirror the persisted game state onto the component.
     */
    protected function syncFromGameLog(GameLog $gameLog): void
    {
        $this->guesses = $gameLog->guesses ?? [];
        $this->status = $gameLog->status->value;
        $this->isFinished = $gameLog->isFinished();
        $this->tordiUsed = $gameLog->tordi_used;
        $this->shellsEarned = $gameLog->shells_earned;
        $this->revealedPositions = $gameLog->revealed_positions ?? [];

        unset($this->rows, $this->keyboardStatuses, $this->wordCard, $this->resultGrid, $this->shareText, $this->resultTitle, $this->classResults, $this->shareCardData);

        $this->message = match ($gameLog->status) {
            GameStatus::Won => $gameLog->is_catch_up
                ? "Telafi tamam! {$gameLog->attempts}. denemede buldun. Kelime defterine eklendi."
                : "Tebrikler! {$gameLog->attempts}. denemede buldun ve {$gameLog->shells_earned} Shells kazandın."
                    .($gameLog->tordi_used ? ' (Tordi yardımı: -'.self::TORDI_COST.')' : ''),
            GameStatus::Lost => "Maalesef olmadı. Doğru kelime: {$this->wordOfTheDay->word}",
            GameStatus::InProgress => '',
        };
    }

    /**
     * Get the words of the last days the player missed (or did not finish
     * as a catch-up yet). The words themselves are not shown, only the days.
     *
     * @return Collection<int, Word>
     */
    #[Computed]
    public function missedDays(): Collection
    {
        return Word::whereBetween('publish_date', [today()->subDays(self::CATCH_UP_DAYS), today()->subDay()->endOfDay()])
            ->when($this->isCatchUp, fn ($query) => $query->whereKeyNot($this->wordOfTheDay->id))
            ->whereDoesntHave('gameLogs', fn ($query) => $query
                ->where('user_id', Auth::id())
                ->where(fn ($query) => $query->where('is_catch_up', false)->orWhere('status', '!=', GameStatus::InProgress)))
            ->orderByDesc('publish_date')
            ->get(['id', 'publish_date', 'length', 'category']);
    }

    /**
     * A page left open over midnight must not keep playing yesterday's word
     * as the daily game: the player is asked to reload instead.
     */
    protected function dayHasChanged(): bool
    {
        if ($this->isCatchUp || $this->wordOfTheDay->publish_date->isToday()) {
            return false;
        }

        // Stays on screen: the player has to reload the page.
        $this->rejectGuess('Gün değişti! Yeni kelime için sayfayı yenile.', sticky: true);

        return true;
    }

    /**
     * Determine if the player may still play the given missed word.
     */
    protected function canCatchUp(Word $word): bool
    {
        $isRecentPastWord = $word->publish_date->lt(today())
            && $word->publish_date->gte(today()->subDays(self::CATCH_UP_DAYS));

        $gameLog = GameLog::where('user_id', Auth::id())->where('word_id', $word->id)->first();

        return $isRecentPastWord && (! $gameLog || $gameLog->is_catch_up);
    }

    public function render(): View
    {
        return view('livewire.tourdle-game')
            ->title($this->isCatchUp ? 'Kaçırılan gün · '.$this->wordOfTheDay->publish_date->translatedFormat('j F') : 'Günün Kelimesi');
    }
}
