<?php

use App\Livewire\SentenceManager;
use App\Livewire\TeacherPanel;
use App\Models\Sentence;
use App\Models\User;
use App\Models\Word;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Livewire\Livewire;

beforeEach(function () {
    $this->teacher = User::factory()->teacher()->create();
    $this->word = Word::factory()->today()->create([
        'word' => 'TOWEL',
        'translation' => 'havlu',
        'example' => 'Here is a clean towel.',
    ]);
});

it('is a tab of the teacher panel', function () {
    $this->actingAs($this->teacher);

    Livewire::test(TeacherPanel::class)
        ->set('tab', 'sentences')
        ->assertSeeLivewire(SentenceManager::class);
});

it('can not be used by students', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(SentenceManager::class)->assertForbidden();
});

it('selects today\'s word and previews sentences with a blank', function () {
    Sentence::factory()->for($this->word)->create(['text' => 'The towel is wet.']);
    $this->actingAs($this->teacher);

    Livewire::test(SentenceManager::class)
        ->assertSet('selectedWordId', $this->word->id)
        ->assertSee('The _____ is wet.')
        ->assertSee('Here is a clean _____.');
});

it('adds a sentence that contains the word', function () {
    $this->actingAs($this->teacher);

    Livewire::test(SentenceManager::class)
        ->set('newSentence', '  I need a big towel.  ')
        ->call('addSentence')
        ->assertHasNoErrors()
        ->assertSet('newSentence', '');

    expect($this->word->sentences()->sole()->text)->toBe('I need a big towel.');
});

it('rejects sentences without the word, duplicates and empty ones', function (string $text) {
    Sentence::factory()->for($this->word)->create(['text' => 'The towel is wet.']);
    $this->actingAs($this->teacher);

    Livewire::test(SentenceManager::class)
        ->set('newSentence', $text)
        ->call('addSentence')
        ->assertHasErrors('newSentence');

    expect($this->word->sentences()->count())->toBe(1);
})->with([
    'without the word' => ['I need a big pillow.'],
    'duplicate' => ['The towel is wet.'],
    'same as example' => ['Here is a clean towel.'],
    'empty' => [''],
]);

it('edits and deletes sentences of the selected word only', function () {
    $sentence = Sentence::factory()->for($this->word)->create(['text' => 'The towel is wet.']);
    $otherSentence = Sentence::factory()->for(Word::factory()->create(['word' => 'PILLOW']))->create(['text' => 'My pillow is soft.']);
    $this->actingAs($this->teacher);

    $component = Livewire::test(SentenceManager::class)
        ->call('editSentence', $sentence->id)
        ->assertSet('editingText', 'The towel is wet.')
        ->set('editingText', 'The towel is dry now.')
        ->call('updateSentence')
        ->assertHasNoErrors();

    expect($sentence->fresh()->text)->toBe('The towel is dry now.');

    expect(fn () => $component->call('deleteSentence', $otherSentence->id))->toThrow(ModelNotFoundException::class)
        ->and($otherSentence->fresh())->not->toBeNull();

    $component->call('deleteSentence', $sentence->id);
    expect($sentence->fresh())->toBeNull();
});

it('searches words', function () {
    Word::factory()->create(['word' => 'PILLOW']);
    $this->actingAs($this->teacher);

    $words = Livewire::test(SentenceManager::class)->set('search', 'pil')->instance()->words;

    expect($words->pluck('word')->all())->toBe(['PILLOW']);
});
