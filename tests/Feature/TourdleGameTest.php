<?php

use App\Enums\GameStatus;
use App\Enums\WordCategory;
use App\Livewire\TeacherStudentDetail;
use App\Livewire\TourdleGame;
use App\Livewire\WordBook;
use App\Models\GameLog;
use App\Models\User;
use App\Models\Word;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

const WRONG_GUESSES = ['HOTEL', 'PLANE', 'TOURS', 'GUIDE', 'STAMP', 'TRAIN'];

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);

    $this->word = Word::factory()->today()->create([
        'word' => 'pizza',
        'category' => WordCategory::Gastronomy,
        'hint' => 'Round bread with tomato and cheese. It comes from Italy.',
        'translation' => 'pizza',
        'example' => 'We ordered a pizza for dinner.',
    ]);
});

function guess(mixed $component, string $word): mixed
{
    return $component->set('currentGuess', $word)->call('submitGuess');
}

it('renders the game component', function () {
    Livewire::test(TourdleGame::class)
        ->assertOk()
        ->assertSee('Tourdle');
});

it('stores words normalized in uppercase', function () {
    expect($this->word->word)->toBe('PIZZA')
        ->and($this->word->length)->toBe(5);
});

it('shows a waiting message when there is no word today', function () {
    $this->word->delete();

    Livewire::test(TourdleGame::class)
        ->assertSet('isFinished', true)
        ->assertSee('Bugünün kelimesi yolda');
});

it('wins with a lowercase guess and earns shells', function () {
    guess(Livewire::test(TourdleGame::class), 'pizza')
        ->assertSet('isFinished', true)
        ->assertSet('status', 'won')
        ->assertSee('Tebrikler')
        ->assertDispatched('game-finished');

    expect($this->user->fresh()->total_shells)->toBe(100);

    $gameLog = GameLog::sole();
    expect($gameLog->status)->toBe(GameStatus::Won)
        ->and($gameLog->guesses)->toBe(['PIZZA'])
        ->and($gameLog->shells_earned)->toBe(100);
});

it('validates the guess', function (string $input, string $error) {
    guess(Livewire::test(TourdleGame::class), $input)
        ->assertHasErrors('currentGuess')
        ->assertDispatched('guess-rejected', fn (string $event, array $params): bool => str_contains($params['message'], $error))
        ->assertCount('guesses', 0);
})->with([
    'wrong length' => ['PIZZAS', 'Kelime 5 harfli olmalı'],
    'non letters' => ['PIZZ4', 'Sadece İngilizce harfler'],
    'turkish letters' => ['ÇORBA', 'Sadece İngilizce harfler'],
]);

it('rejects a repeated guess', function () {
    $component = guess(Livewire::test(TourdleGame::class), 'HOTEL');

    guess($component, 'hotel')
        ->assertHasErrors('currentGuess')
        ->assertCount('guesses', 1);
});

it('grows the board one row at a time so the keyboard moves down gently', function () {
    $component = Livewire::test(TourdleGame::class);

    expect(substr_count($component->html(), 'data-empty-row'))->toBe(1);

    $component = guess($component, 'HOTEL');
    expect(substr_count($component->html(), 'data-empty-row'))->toBe(1)
        ->and(substr_count($component->html(), 'wire:key="guess-row-'))->toBe(1);

    foreach (array_slice(WRONG_GUESSES, 1, 4) as $wrongGuess) {
        $component = guess($component, $wrongGuess);
    }

    // The sixth (last) attempt has no empty row left below it.
    expect(substr_count($component->html(), 'data-empty-row'))->toBe(0);
});

it('marks the box for the next letter in green and stops double-tap zoom', function () {
    Livewire::test(TourdleGame::class)
        ->assertSeeHtml("'border-emerald-500! ring-2 ring-emerald-200 dark:ring-emerald-900': letters().length === 0");

    expect(file_get_contents(resource_path('css/app.css')))->toContain('touch-action: manipulation');
});

it('fills the Tordi progress dots in green', function () {
    guess(Livewire::test(TourdleGame::class), 'HOTEL')
        ->assertSeeHtml('size-2.5 rounded-full bg-emerald-500');
});

it('shows that asking Tordi costs both shells and points', function () {
    $component = Livewire::test(TourdleGame::class);

    foreach (array_slice(WRONG_GUESSES, 0, TourdleGame::TORDI_UNLOCK_ATTEMPTS) as $wrongGuess) {
        $component = guess($component, $wrongGuess);
    }

    $component->assertSeeHtml('-'.TourdleGame::TORDI_COST.' Shells &amp; Puan');
});

it('opens the device keyboard when the tiles are tapped until the game is over', function () {
    $component = Livewire::test(TourdleGame::class)
        ->assertSeeHtml('data-device-keyboard')
        ->assertSeeHtml('maxlength="5"');

    guess($component, 'pizza')->assertDontSeeHtml('data-device-keyboard');
});

it('lets the page follow the keyboard after each guess until the game is over', function () {
    $component = guess(Livewire::test(TourdleGame::class), 'HOTEL')
        ->assertDispatched('guess-added')
        ->assertSeeHtml('x-on:guess-added.window="follow()"');

    guess($component, 'pizza')->assertNotDispatched('guess-added');
});

it('turns the guessed row over tile by tile and keeps the keyboard colours for after the reveal', function () {
    $component = Livewire::test(TourdleGame::class)->assertDontSeeHtml('tile-reveal');

    $html = guess($component, 'HOTEL')->assertSet('revealRowIndex', 0)->html();

    expect(substr_count($html, 'tile-reveal'))->toBe(5)
        ->and($html)->toContain('--reveal-delay: 0ms')
        ->toContain('--reveal-delay: 1000ms')
        ->toContain('key-after-reveal')
        ->not->toContain('tile-win');

    // A fresh page shows the old rows without turning them over again.
    expect(Livewire::test(TourdleGame::class)->html())->not->toContain('tile-reveal');
});

it('makes the winning row jump in a wave and waits for it before scrolling to the result', function () {
    $html = guess(Livewire::test(TourdleGame::class), 'pizza')->html();

    expect(substr_count($html, 'tile-win'))->toBe(5)
        ->and($html)->toContain('--win-delay: 1750ms')
        ->toContain('data-result-wait="'.(5 * 250 + 250 + 250 + 5 * 100 + 600 + 800).'"');
});

it('shakes the row and shows the problem right above the tiles', function () {
    guess(Livewire::test(TourdleGame::class), 'PIZ')
        ->assertHasErrors('currentGuess')
        ->assertDispatched('guess-rejected', message: 'Kelime 5 harfli olmalı!')
        ->assertSeeHtml('data-guess-rejection')
        ->assertSeeHtml('x-on:guess-rejected.window="reject($event.detail.message, $event.detail.sticky)"');
});

it('records an incorrect guess', function () {
    guess(Livewire::test(TourdleGame::class), 'HOTEL')
        ->assertHasNoErrors()
        ->assertSet('isFinished', false)
        ->assertSet('guesses', ['HOTEL']);
});

it('loses the game after max attempts and reveals the word', function () {
    $component = Livewire::test(TourdleGame::class);

    foreach (WRONG_GUESSES as $word) {
        guess($component, $word);
    }

    $component->assertSet('isFinished', true)
        ->assertSet('status', 'lost')
        ->assertSee('Doğru kelime: PIZZA');

    expect($this->user->fresh()->total_shells)->toBe(0)
        ->and(GameLog::sole()->status)->toBe(GameStatus::Lost);
});

it('restores an in progress game after a page reload', function () {
    $component = Livewire::test(TourdleGame::class);
    guess($component, 'HOTEL');
    guess($component, 'PLANE');

    Livewire::test(TourdleGame::class)
        ->assertSet('guesses', ['HOTEL', 'PLANE'])
        ->assertSet('isFinished', false);
});

it('does not reset the attempts when the page is reloaded', function () {
    $component = Livewire::test(TourdleGame::class);

    foreach (array_slice(WRONG_GUESSES, 0, 5) as $word) {
        guess($component, $word);
    }

    guess(Livewire::test(TourdleGame::class), 'TRAIN')
        ->assertSet('status', 'lost');
});

it('does not award shells twice when playing in two tabs', function () {
    $firstTab = Livewire::test(TourdleGame::class);
    $secondTab = Livewire::test(TourdleGame::class);

    guess($firstTab, 'PIZZA');
    guess($secondTab, 'PIZZA')->assertSet('status', 'won');

    expect($this->user->fresh()->total_shells)->toBe(100)
        ->and(GameLog::count())->toBe(1);
});

it('does not allow replaying a finished game', function () {
    GameLog::factory()->for($this->user)->for($this->word)->lost()->create();

    guess(Livewire::test(TourdleGame::class), 'PIZZA')
        ->assertSet('status', 'lost')
        ->assertSee('Doğru kelime: PIZZA');

    expect($this->user->fresh()->total_shells)->toBe(0);
});

it('prevents the client from tampering with the game state', function (string $property, mixed $value) {
    Livewire::test(TourdleGame::class)->set($property, $value);
})->with([
    ['isFinished', true],
    ['guesses', []],
    ['tordiUsed', false],
])->throws(CannotUpdateLockedPropertyException::class);

it('colors repeated letters correctly', function () {
    $component = guess(Livewire::test(TourdleGame::class), 'ZZZAA');

    expect(array_map(fn (array $cell) => $cell['status']->value, $component->instance()->rows[0]))
        ->toBe(['present', 'absent', 'correct', 'absent', 'correct']);
});

it('lets tordi reveal a letter only once after three guesses', function () {
    $component = Livewire::test(TourdleGame::class);

    $component->call('useTordiHint')->assertSet('tordiUsed', false);

    foreach (array_slice(WRONG_GUESSES, 0, 3) as $word) {
        guess($component, $word);
    }

    $component->assertSee('Harf iste')
        ->call('useTordiHint')
        ->assertSet('tordiUsed', true)
        ->assertCount('revealedPositions', 1)
        ->assertDontSee('Harf iste');

    $gameLog = GameLog::sole();
    expect($gameLog->tordi_used)->toBeTrue()
        ->and($gameLog->revealed_positions)->toHaveCount(1);

    $position = array_key_first($gameLog->revealed_positions);
    expect($gameLog->revealed_positions[$position])->toBe(str_split('PIZZA')[$position]);

    Livewire::test(TourdleGame::class)
        ->assertSet('tordiUsed', true)
        ->assertSet('revealedPositions', $gameLog->revealed_positions)
        ->call('useTordiHint')
        ->assertCount('revealedPositions', 1);
});

it('never reveals a letter that was already guessed in place', function () {
    $component = Livewire::test(TourdleGame::class);

    foreach (['PIZZO', 'HOTEL', 'PLANE'] as $word) {
        guess($component, $word);
    }

    $component->call('useTordiHint')
        ->assertSet('revealedPositions', [4 => 'A']);
});

it('shows player statistics with the current streak', function () {
    foreach ([1, 2] as $daysAgo) {
        GameLog::factory()->for($this->user)->won(today()->subDays($daysAgo))->create();
    }
    GameLog::factory()->for($this->user)->lost(today()->subDays(3))->create();

    $component = guess(Livewire::test(TourdleGame::class), 'PIZZA');

    expect($component->instance()->stats)->toBe([
        'played' => 4,
        'wins' => 3,
        'winRate' => 75,
        'streak' => 3,
    ]);
});

it('renders as many boxes as the word has letters', function (string $word) {
    $this->word->update(['word' => $word]);

    $html = Livewire::test(TourdleGame::class)
        ->assertSee(mb_strlen($word).' HARF')
        ->html();

    expect(substr_count($html, 'x-text="letterAt('))->toBe(mb_strlen($word));
})->with(['SPA', 'SOUVENIR', 'RECEPTIONIST']);

it('shows the category and the hint from the start', function () {
    Livewire::test(TourdleGame::class)
        ->assertSee('Food &amp; Drink', false)
        ->assertSee('Round bread with tomato and cheese. It comes from Italy.');
});

it('works for words without a hint', function () {
    $this->word->update(['hint' => null, 'category' => null]);

    Livewire::test(TourdleGame::class)->assertSee('No clues for this word');
});

it('accepts the turkish dotted and dotless i as the english I', function (string $input) {
    guess(Livewire::test(TourdleGame::class), $input)
        ->assertHasNoErrors()
        ->assertSet('status', 'won');
})->with(['pızza', 'PİZZA']);

it('shows the vocabulary card only after the game is over', function () {
    $component = Livewire::test(TourdleGame::class)
        ->assertDontSee('Word Card')
        ->assertDontSee('We ordered a pizza for dinner.');

    guess($component, 'PIZZA')
        ->assertSee('Word Card')
        ->assertSee('Defterine eklendi')
        ->assertSee('Food &amp; Drink', false)
        ->assertSeeHtml('We ordered a <mark')
        ->assertSeeHtml('>pizza</mark> for dinner.')
        ->assertSee('Kelimeyi dinle');
});

it('escapes the example sentence while highlighting the word', function () {
    $this->word->update(['example' => '<script>alert(1)</script> Pizzas are great.']);

    guess(Livewire::test(TourdleGame::class), 'PIZZA')
        ->assertDontSeeHtml('<script>alert(1)</script>')
        ->assertSeeHtml('>Pizzas</mark> are great.');
});

it('shows an english only keyboard', function () {
    $html = Livewire::test(TourdleGame::class)->html();

    expect($html)->toContain('press(\'Q\')')
        ->toContain('press(\'W\')')
        ->toContain('press(\'X\')');

    foreach (['Ç', 'Ğ', 'İ', 'Ö', 'Ş', 'Ü'] as $turkishLetter) {
        expect($html)->not->toContain("press('{$turkishLetter}')");
    }
});

it('animates keyboard keys when they are clicked or typed', function () {
    $html = Livewire::test(TourdleGame::class)->html();

    expect($html)->toContain('flash(key)')
        ->toContain('data-key="ENTER"')
        ->toContain('data-key="BACK"')
        ->toContain('data-key="Q"')
        ->toContain("pressedKey === 'Q'")
        ->toContain('active:scale-90');
});

it('asks players without a department to choose one', function () {
    $this->user->update(['department' => null]);

    Livewire::test(TourdleGame::class)->assertSee('Bölümünü seç');
});

it('shows the school name', function () {
    Livewire::test(TourdleGame::class)->assertSee('ÇOMÜ Ayvacık MYO');
});

it('shows typed letters only in the letter boxes without a text input', function () {
    $html = Livewire::test(TourdleGame::class)->html();

    // The only input is the invisible one that opens the device keyboard.
    expect($html)->not->toContain('wire:model="currentGuess"')
        ->and(substr_count($html, '<input'))->toBe(1)
        ->and($html)->toMatch('/<input[^>]*opacity-0[^>]*data-device-keyboard/s')
        ->toContain('x-on:keydown.window="handleKey($event)"');
});

it('shows the tourdle logo with tordi instead of plain text', function () {
    Livewire::test(TourdleGame::class)
        ->assertSeeHtml('images/wordmark-light.webp')
        ->assertSeeHtml('images/wordmark-dark.webp');
});

it('finds hyphenated forms of the word in the example sentence', function () {
    $word = new Word(['word' => 'CHECKIN', 'example' => 'Check-in is at two.']);

    expect($word->exampleContainsWord())->toBeTrue()
        ->and(preg_replace($word->sentencePattern(), '_____', $word->example))->toBe('_____ is at two.')
        ->and(new Word(['word' => 'TOWEL', 'example' => 'Two towels, please.'])->exampleContainsWord())->toBeFalse();
});

it('shows tordi\'s help card under the board in three states', function () {
    $component = Livewire::test(TourdleGame::class)
        ->assertSeeHtml('data-tordi-state="locked"')
        ->assertSee('3 tahmin sonra')
        ->assertDontSee('Harf iste');

    guess($component, 'HOTEL');
    $component->assertSee('2 tahmin sonra');

    guess($component, 'PLANE');
    guess($component, 'TOURS');

    $component->assertSeeHtml('data-tordi-state="ready"')
        ->assertSee('Takıldın mı?')
        ->assertSee('Harf iste')
        ->assertDontSeeHtml('animate-bounce')
        ->call('useTordiHint')
        ->assertSeeHtml('data-tordi-state="used"')
        ->assertSee('Bir harfi fısıldadım!');
});

it('hides tordi\'s card when the game is over', function () {
    guess(Livewire::test(TourdleGame::class), 'PIZZA')->assertDontSeeHtml('data-tordi-state');
});

it('lets the board share the available width instead of using fixed tile sizes', function () {
    $this->word->update(['word' => 'BREAKFAST']);

    Livewire::test(TourdleGame::class)
        ->assertSeeHtml('style="max-width: 37.75rem"')
        ->assertSeeHtml('grid-template-columns: repeat(9, minmax(0, 1fr))');
});

it('uses shells as the point unit', function () {
    guess(Livewire::test(TourdleGame::class), 'PIZZA')
        ->assertSee('100 Shells kazandın')
        ->assertSee('Shells')
        ->assertDontSee('Miles')
        ->assertDontSee(' mil ');
});

it('reveals the sentence completion after a short pause when the word was just guessed', function () {
    guess(Livewire::test(TourdleGame::class), 'PIZZA')
        ->assertSet('revealSentenceAfterWin', true)
        ->assertSeeHtml('data-sentence-reveal="delayed"')
        ->assertSeeHtml('data-result-pause="800"')
        ->assertSeeHtml("scrollTo(document.querySelector('[data-result-card]'))");
});

it('shows the sentence completion right away after a reload or a lost game', function () {
    guess(Livewire::test(TourdleGame::class), 'PIZZA');

    Livewire::test(TourdleGame::class)
        ->assertSet('revealSentenceAfterWin', false)
        ->assertSeeHtml('data-sentence-reveal="immediate"');

    GameLog::query()->delete();
    $component = Livewire::test(TourdleGame::class);

    foreach (WRONG_GUESSES as $word) {
        guess($component, $word);
    }

    $component->assertSet('status', 'lost')->assertSet('revealSentenceAfterWin', false);
});

it('makes players wait a few seconds between two guesses', function () {
    config(['tourdle.guess_cooldown_seconds' => 3]);

    $component = Livewire::test(TourdleGame::class);

    guess($component, 'HOTEL')->assertHasNoErrors();
    guess($component, 'PLANE')
        ->assertHasErrors('currentGuess')
        ->assertDispatched('guess-rejected', fn (string $event, array $params): bool => str_starts_with($params['message'], 'Biraz yavaş!'))
        ->assertSet('guesses', ['HOTEL'])
        ->assertSet('currentGuess', 'PLANE');

    $this->travel(3)->seconds();

    guess($component, 'PLANE')->assertHasNoErrors()->assertSet('guesses', ['HOTEL', 'PLANE']);

    expect(GameLog::sole()->attempts)->toBe(2);
});

it('does not hold invalid guesses back with the cooldown', function () {
    config(['tourdle.guess_cooldown_seconds' => 3]);

    $component = Livewire::test(TourdleGame::class);

    guess($component, 'HOTEL');
    guess($component, 'ABC')->assertHasErrors(['currentGuess' => 'Kelime 5 harfli olmalı!']);
    guess($component, 'HOTEL')->assertHasErrors(['currentGuess' => 'Bu kelimeyi zaten denedin!']);
});

it('shows a result card with a title, the rewards and how the class did today', function () {
    foreach ([2, 3, 3] as $index => $attempts) {
        $classmate = User::factory()->create();
        GameLog::factory()->for($classmate)->for($this->word)->create([
            'game_date' => today(),
            'status' => GameStatus::Won,
            'attempts' => $attempts,
            'guesses' => [...array_slice(WRONG_GUESSES, 0, $attempts - 1), 'PIZZA'],
        ]);
    }

    $component = Livewire::test(TourdleGame::class);
    guess($component, 'PIZZA');

    $component->assertSeeHtml('data-result-card')
        ->assertSee('Tek seferde, efsane!')
        ->assertSee('+100 Shells')
        ->assertSee('+100 puan')
        ->assertSeeHtml('data-class-results')
        ->assertSee('4 kişi oynadı')
        ->assertSeeHtml("Bugün oynayanlar arasında ilk %25'lik dilimdesin!")
        ->assertSee('Yeni kelime')
        ->assertDontSee('PIZZA</h2>', false);

    $results = $component->instance()->classResults;
    expect($results['distribution'])->toBe([1 => 1, 2 => 1, 3 => 2, 4 => 0, 5 => 0, 6 => 0, 'X' => 0])
        ->and($results['average'])->toBe(2.3);
});

it('titles a lost game kindly', function () {
    $component = Livewire::test(TourdleGame::class);

    foreach (WRONG_GUESSES as $wrongGuess) {
        guess($component, $wrongGuess);
    }

    $component->assertSee('Bu sefer olmadı')->assertSee('Doğru kelime: PIZZA');
    expect($component->instance()->classResults['mine'])->toBe('X');
});

it('offers the result as coloured squares or as a picture of the card', function () {
    $component = Livewire::test(TourdleGame::class);
    guess($component, 'HOTEL');
    guess($component, 'PIZZA');

    $component->assertSee('Kutucukları paylaş')
        ->assertSee('Kartı resim olarak kaydet')
        ->assertSeeHtml('window.shareResultCard(this.card)');

    $card = $component->instance()->shareCardData;

    expect($card['title'])->toBe('Muhteşem!')
        ->and($card['meta'])->toStartWith('2/6')
        ->and($card['rows'])->toBe([
            ['absent', 'absent', 'absent', 'absent', 'absent'],
            ['correct', 'correct', 'correct', 'correct', 'correct'],
        ])
        ->and(collect($card['chips'])->pluck('text')->all())->toContain('+80 Shells', '+80 puan')
        ->and($card['avatar'])->toContain('images/pixel/characters/tordi.png')
        ->and($card['fileName'])->toBe('tourdle-'.today()->toDateString().'.png')
        ->and(json_encode($card))->not->toContain('PIZZA');
});

it('warns in the evening that the streak ends at midnight until today is played', function () {
    $yesterday = Word::factory()->create(['word' => 'TOWEL', 'publish_date' => today()->subDay()]);
    GameLog::factory()->for($this->user)->for($yesterday)->won(today()->subDay())->create();

    $this->travelTo(today()->setTime(12, 0));
    Livewire::test(TourdleGame::class)->assertDontSeeHtml('data-streak-warning');

    $this->travelTo(today()->setTime(TourdleGame::STREAK_WARNING_HOUR, 30));
    $component = Livewire::test(TourdleGame::class)
        ->assertSeeHtml('data-streak-warning')
        ->assertSee('1 günlük serin bitmek üzere!');

    guess($component, 'pizza')->assertDontSeeHtml('data-streak-warning');
});

it('does not warn players without a streak', function () {
    $this->travelTo(today()->setTime(21, 0));

    Livewire::test(TourdleGame::class)->assertDontSeeHtml('data-streak-warning');
});

it('frames the tiles on all four sides while they wait to turn over', function () {
    $css = file_get_contents(resource_path('css/app.css'));
    $cover = substr($css, strpos($css, '@keyframes tile-cover'), 400);

    expect($cover)->toContain('box-shadow: inset 0 0 0 2px var(--tile-cover-border)')
        ->toContain('border-color: transparent');
});

it('gives every number of attempts its own result title', function (int $attempts, string $title) {
    $guesses = [...array_slice(WRONG_GUESSES, 0, $attempts - 1), 'PIZZA'];
    GameLog::factory()->for($this->user)->for($this->word)->won(today())->create(['guesses' => $guesses, 'attempts' => $attempts]);

    expect(Livewire::test(TourdleGame::class)->instance()->resultTitle)->toBe($title);
})->with([
    [1, 'Tek seferde, efsane!'],
    [2, 'Muhteşem!'],
    [3, 'Harika iş!'],
    [4, 'Çok iyi!'],
    [5, 'Fena değil!'],
    [6, 'Kıl payı!'],
]);

it('has no rows and no share card before there is a finished game', function () {
    $component = Livewire::test(TourdleGame::class);

    expect($component->instance()->shareCardData)->toBeNull();

    $this->word->delete();

    expect(Livewire::test(TourdleGame::class)->instance()->rows)->toBe([]);
});

it('lets tordi say so (for free) when every letter is already found somewhere', function () {
    $this->user->forceFill(['total_shells' => 50, 'total_points' => 50])->save();
    $component = Livewire::test(TourdleGame::class);

    // P, I, Z, Z are right in the first guess and A in the second: nothing left to whisper.
    foreach (['PIZZO', 'XXXXA', 'QQQQQ'] as $guess) {
        $this->travel(5)->seconds();
        guess($component, $guess);
    }

    $component->call('useTordiHint')->assertSet('tordiUsed', false);

    expect(GameLog::sole())->tordi_used->toBeFalse()->revealed_positions->toBeNull()
        ->and($this->user->fresh()->total_shells)->toBe(50);
});

it('does not charge twice when tordi was already used on another device', function () {
    $this->user->forceFill(['total_shells' => 50, 'total_points' => 50])->save();
    $component = Livewire::test(TourdleGame::class);

    foreach (array_slice(WRONG_GUESSES, 0, 3) as $guess) {
        $this->travel(5)->seconds();
        guess($component, $guess);
    }

    // The phone used Tordi meanwhile; this page still shows the old state.
    GameLog::sole()->forceFill(['tordi_used' => true, 'revealed_positions' => [0 => 'P']])->save();

    $component->call('useTordiHint')->assertSet('tordiUsed', true)->assertSet('revealedPositions', [0 => 'P']);

    expect($this->user->fresh()->total_shells)->toBe(50);
});

it('stops waiting to reveal the sentence once shells were updated elsewhere', function () {
    $component = guess(Livewire::test(TourdleGame::class), 'pizza')->assertSet('revealSentenceAfterWin', true);

    $component->dispatch('shells-updated')->assertSet('revealSentenceAfterWin', false);
});

it('no longer lets past words be played', function () {
    $yesterday = Word::factory()->create(['word' => 'TOWEL', 'publish_date' => today()->subDay()]);

    $this->get('/catch-up/'.$yesterday->id)->assertNotFound();

    Livewire::test(TourdleGame::class)
        ->assertDontSee('Kaçırdığın günler')
        ->assertSet('wordOfTheDay.id', $this->word->id);
});

it('keeps showing earlier catch-up games in the word book and on the student page', function () {
    $yesterday = Word::factory()->create(['word' => 'TOWEL', 'publish_date' => today()->subDay()]);
    GameLog::factory()->for($this->user)->for($yesterday)->won()->create(['is_catch_up' => true]);

    Livewire::test(WordBook::class)->assertSee('Telafi')->assertSee('Towel');

    $this->actingAs(User::factory()->teacher()->create());
    Livewire::test(TeacherStudentDetail::class, ['user' => $this->user])->assertSee('telafi');
});
