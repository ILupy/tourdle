<?php

use App\Enums\WordCategory;
use App\Livewire\SentenceChallenge;
use App\Livewire\TourdleGame;
use App\Models\GameLog;
use App\Models\Sentence;
use App\Models\User;
use App\Models\Word;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);

    $this->today = Word::factory()->today()->create([
        'word' => 'TOWEL',
        'category' => WordCategory::Housekeeping,
        'example' => 'Here is a clean towel.',
    ]);

    $this->learned = Word::factory()->create([
        'word' => 'RECEPTION',
        'category' => WordCategory::FrontOffice,
        'translation' => 'resepsiyon',
        'example' => 'Please leave your key at reception.',
        'publish_date' => today()->subDays(2),
    ]);
    GameLog::factory()->for($this->user)->for($this->learned)->won(today()->subDays(2))->create();

    foreach (['LOBBY', 'GUEST', 'SUITE'] as $index => $word) {
        Word::factory()->create(['word' => $word, 'example' => "The {$word} is nice.", 'publish_date' => today()->subDays(10 + $index)]);
    }
});

function finishToday(): void
{
    Livewire::test(TourdleGame::class)->set('currentGuess', 'TOWEL')->call('submitGuess');
}

it('is not shown before today\'s game is finished', function () {
    Livewire::test(SentenceChallenge::class)->assertSet('sentence', null);
});

it('asks a previously played word with four options', function () {
    finishToday();

    $component = Livewire::test(SentenceChallenge::class)
        ->assertSet('sentence', 'Please leave your key at _____.')
        ->assertSet('solution', null)
        ->assertSee('Fill in the blank');

    expect($component->get('options'))->toHaveCount(4)->toContain('RECEPTION')->not->toContain('TOWEL')
        ->and(GameLog::where('word_id', $this->today->id)->sole()->sentence_word_id)->toBe($this->learned->id);
});

it('keeps the same question and options after a reload', function () {
    finishToday();

    $first = Livewire::test(SentenceChallenge::class)->get('options');

    expect(Livewire::test(SentenceChallenge::class)->get('options'))->toBe($first);
});

it('gives bonus shells for the right answer only once', function () {
    finishToday();
    $shellsAfterGame = $this->user->fresh()->total_shells;

    Livewire::test(SentenceChallenge::class)
        ->call('answer', 'RECEPTION')
        ->assertSet('answeredCorrectly', true)
        ->assertSee('resepsiyon')
        ->assertDispatched('shells-updated')
        ->call('answer', 'RECEPTION');

    Livewire::test(SentenceChallenge::class)->call('answer', 'RECEPTION');

    expect($this->user->fresh()->total_shells)->toBe($shellsAfterGame + GameLog::SENTENCE_BONUS_SHELLS);
});

it('records a wrong answer without bonus and shows the solution', function () {
    finishToday();
    $shellsAfterGame = $this->user->fresh()->total_shells;
    $wrongOption = collect(Livewire::test(SentenceChallenge::class)->get('options'))->first(fn ($option) => $option !== 'RECEPTION');

    Livewire::test(SentenceChallenge::class)
        ->call('answer', $wrongOption)
        ->assertSet('answeredCorrectly', false)
        ->assertSet('solution.word', 'RECEPTION');

    expect($this->user->fresh()->total_shells)->toBe($shellsAfterGame)
        ->and(GameLog::where('word_id', $this->today->id)->sole()->sentence_correct)->toBeFalse();
});

it('ignores answers that are not one of the options', function () {
    finishToday();

    Livewire::test(SentenceChallenge::class)
        ->call('answer', 'HACKED')
        ->assertSet('answeredCorrectly', null);
});

it('falls back to published words for brand new players', function () {
    GameLog::where('word_id', $this->learned->id)->delete();
    finishToday();

    $component = Livewire::test(SentenceChallenge::class);

    expect($component->get('sentence'))->toContain('_____')
        ->and(GameLog::where('word_id', $this->today->id)->sole()->sentence_word_id)->not->toBe($this->today->id);
});

it('takes the bonus back when the game is reset for testing', function () {
    finishToday();
    Livewire::test(SentenceChallenge::class)->call('answer', 'RECEPTION');

    $this->artisan('tourdle:reset-today', ['student_no' => $this->user->student_no])->assertSuccessful();

    expect($this->user->fresh()->total_shells)->toBe(0);
});

it('follows the dark mode of the app', function () {
    finishToday();

    Livewire::test(SentenceChallenge::class)
        ->assertSeeHtml('dark:bg-zinc-900')
        ->assertSeeHtml('dark:bg-zinc-800');
});

it('keeps every option readable after answering', function () {
    finishToday();

    $html = Livewire::test(SentenceChallenge::class)->call('answer', 'RECEPTION')->html();

    expect($html)->not->toContain('opacity-50')
        ->toContain('dark:text-zinc-300');

    foreach (Livewire::test(SentenceChallenge::class)->get('options') as $option) {
        expect($html)->toContain($option);
    }
});

it('asks one of the extra sentences of the review word too', function () {
    Sentence::factory()->for($this->learned)->create(['text' => 'The reception is open all night.']);
    Sentence::factory()->for($this->learned)->create(['text' => 'Call the reception, please.']);

    $asked = [];

    foreach (range(1, 12) as $day) {
        GameLog::query()->where('word_id', $this->today->id)->delete();
        $gameLog = GameLog::factory()->for($this->user)->for($this->today)->won()->create();
        GameLog::where('id', '<', $gameLog->id)->where('word_id', $this->today->id)->delete();

        $asked[] = Livewire::test(SentenceChallenge::class)->get('sentence');
    }

    expect(array_unique($asked))->toContain('The _____ is open all night.')
        ->and(count(array_unique($asked)))->toBeGreaterThan(1);
});

it('falls back to the example sentence when the asked sentence was deleted', function () {
    $sentence = Sentence::factory()->for($this->learned)->create(['text' => 'Call the reception, please.']);
    finishToday();
    GameLog::where('word_id', $this->today->id)->update(['sentence_id' => $sentence->id]);

    $sentence->delete();

    Livewire::test(SentenceChallenge::class)->assertSet('sentence', 'Please leave your key at _____.');
});

it('tells the game page to scroll on to the missed days after an answer', function () {
    finishToday();

    $component = Livewire::test(SentenceChallenge::class);
    expect($component->get('options'))->not->toBeEmpty();

    $component->call('answer', $component->get('options')[0])->assertDispatched('sentence-answered');
});
