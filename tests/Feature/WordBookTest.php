<?php

use App\Enums\WordCategory;
use App\Livewire\WordBook;
use App\Models\GameLog;
use App\Models\User;
use App\Models\Word;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);

    $this->reception = Word::factory()->create([
        'word' => 'RECEPTION', 'translation' => 'resepsiyon', 'category' => WordCategory::FrontOffice,
        'example' => 'Please leave your key at reception.', 'publish_date' => today()->subDays(2),
    ]);
    $this->towel = Word::factory()->create([
        'word' => 'TOWEL', 'translation' => 'havlu', 'category' => WordCategory::Housekeeping,
        'example' => 'Here are two clean towels.', 'publish_date' => today()->subDay(),
    ]);

    GameLog::factory()->for($this->user)->for($this->reception)->won(today()->subDays(2))->create(['attempts' => 3]);
    GameLog::factory()->for($this->user)->for($this->towel)->lost(today()->subDay())->create();
});

it('is listed in the navigation and opens for players', function () {
    $this->get(route('dashboard'))->assertSee('Kelime Defterim');
    $this->get(route('word-book'))->assertOk()->assertSee('RECEPTION')->assertSee('resepsiyon');
});

it('only shows finished words of the player', function () {
    $otherPlayersWord = Word::factory()->create(['word' => 'LOBBY', 'publish_date' => today()->subDays(3)]);
    GameLog::factory()->for(User::factory())->for($otherPlayersWord)->won()->create();
    $inProgress = Word::factory()->today()->create(['word' => 'SUITE']);
    GameLog::factory()->for($this->user)->for($inProgress)->create();
    $upcoming = Word::factory()->create(['word' => 'BALCONY', 'publish_date' => today()->addDay()]);

    Livewire::test(WordBook::class)
        ->assertSee(['RECEPTION', 'TOWEL'])
        ->assertDontSee(['LOBBY', 'SUITE', 'BALCONY']);
});

it('highlights the word in the example sentence', function () {
    Livewire::test(WordBook::class)
        ->assertSeeHtml('>towels</strong>')
        ->assertSeeHtml('>reception</strong>');
});

it('filters by search, category and result', function () {
    Livewire::test(WordBook::class)
        ->set('search', 'havlu')
        ->assertSee('TOWEL')->assertDontSee('RECEPTION')
        ->set('search', '')
        ->set('category', WordCategory::FrontOffice->value)
        ->assertSee('RECEPTION')->assertDontSee('TOWEL')
        ->set('category', '')
        ->set('result', 'review')
        ->assertSee('TOWEL')->assertDontSee('RECEPTION')
        ->call('clearFilters')
        ->assertSee(['RECEPTION', 'TOWEL']);
});

it('prepares flashcards for the filtered words', function () {
    $flashcards = Livewire::test(WordBook::class)->set('result', 'known')->instance()->flashcards;

    expect($flashcards)->toBe([[
        'word' => 'RECEPTION',
        'translation' => 'resepsiyon',
        'example' => 'Please leave your key at reception.',
        'hint' => $this->reception->hint,
    ]]);
});

it('shows an empty state for new players', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(WordBook::class)->assertSee('Defterin henüz boş');
});

it('adds review words missed in the sentence completion as words to review', function () {
    $lobby = Word::factory()->create([
        'word' => 'LOBBY', 'translation' => 'lobi', 'example' => "Let's meet in the lobby.", 'publish_date' => today()->subDays(5),
    ]);
    GameLog::where('word_id', $this->reception->id)->update(['sentence_word_id' => $lobby->id, 'sentence_correct' => false]);
    GameLog::where('word_id', $this->towel->id)->update(['sentence_word_id' => $this->reception->id, 'sentence_correct' => false]);

    $entries = Livewire::test(WordBook::class)
        ->assertSee('LOBBY')
        ->assertSee('Cümlede kaçırdın')
        ->instance()->allEntries->keyBy('word');

    expect($entries['LOBBY']['needsReview'])->toBeTrue()
        ->and($entries['LOBBY']['source'])->toBe('sentence')
        ->and($entries['RECEPTION']['won'])->toBeTrue()
        ->and($entries['RECEPTION']['needsReview'])->toBeTrue()
        ->and($entries)->toHaveCount(3);
});

it('keeps lost games in the book', function () {
    Livewire::test(WordBook::class)
        ->set('result', 'review')
        ->assertSee('TOWEL')
        ->assertSee('Bulamadın');
});

it('turns the flashcard with a small flip when it is tapped', function () {
    Livewire::test(WordBook::class)
        ->assertSeeHtml('x-on:click="flip()"')
        ->assertSeeHtml("flipped ? 'rotate-y-180' : 'rotate-y-0'")
        ->assertSeeHtml('backface-hidden');
});
