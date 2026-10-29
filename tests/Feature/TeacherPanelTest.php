<?php

use App\Enums\WordCategory;
use App\Livewire\TeacherPanel;
use App\Models\GameLog;
use App\Models\User;
use App\Models\Word;
use Livewire\Livewire;

beforeEach(function () {
    $this->teacher = User::factory()->teacher()->create();
});

it('is only available to teachers', function () {
    $this->actingAs(User::factory()->create())->get(route('teacher.panel'))->assertForbidden();
    $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertDontSee('Öğretmen Paneli');

    $this->actingAs($this->teacher)->get(route('teacher.panel'))->assertOk();
    $this->actingAs($this->teacher)->get(route('dashboard'))->assertSee('Öğretmen Paneli');
});

it('can not be used by students through livewire either', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(TeacherPanel::class)->assertForbidden();
});

it('lists upcoming words in the calendar', function () {
    Word::factory()->today()->create(['word' => 'CONCIERGE']);
    Word::factory()->create(['word' => 'BELLBOY', 'publish_date' => today()->subDay()]);

    $this->actingAs($this->teacher);

    Livewire::test(TeacherPanel::class)
        ->assertSee('CONCIERGE')->assertDontSee('BELLBOY')
        ->set('showPast', true)
        ->assertSee('BELLBOY')->assertDontSee('CONCIERGE');
});

it('adds a new word on the first free day', function () {
    Word::factory()->today()->create();
    $this->actingAs($this->teacher);

    Livewire::test(TeacherPanel::class)
        ->call('create')
        ->assertSet('publishDate', today()->addDay()->toDateString())
        ->set('word', 'checkout')
        ->set('category', WordCategory::FrontOffice->value)
        ->set('hint', 'You do this when you leave the hotel and pay.')
        ->set('translation', 'otelden çıkış')
        ->set('example', 'Check-out is at twelve.')
        ->call('save')
        ->assertHasNoErrors();

    $word = Word::where('word', 'CHECKOUT')->sole();
    expect($word->publish_date->isSameDay(today()->addDay()))->toBeTrue()
        ->and($word->length)->toBe(8)
        ->and($word->category)->toBe(WordCategory::FrontOffice);
});

it('validates new words', function (array $fields, string $errorField) {
    $this->actingAs($this->teacher);

    Livewire::test(TeacherPanel::class)
        ->call('create')
        ->set([
            'word' => 'LOBBY',
            'hint' => 'The big hall at the hotel entrance.',
            'translation' => 'lobi',
            'example' => 'Meet me in the lobby.',
            ...$fields,
        ])
        ->call('save')
        ->assertHasErrors($errorField);

    expect(Word::count())->toBe(0);
})->with([
    'turkish letters' => [['word' => 'ÇORBA', 'example' => 'Çorba is hot.'], 'word'],
    'too long' => [['word' => 'RECEPTIONISTS', 'example' => 'The receptionists are kind.'], 'word'],
    'example without the word' => [['example' => 'Meet me in the hall.'], 'example'],
    'hint gives the answer away' => [['hint' => 'The hotel lobby.'], 'hint'],
    'missing translation' => [['translation' => ''], 'translation'],
]);

it('does not allow two words on the same day', function () {
    Word::factory()->create(['publish_date' => today()->addDays(3)]);
    $this->actingAs($this->teacher);

    Livewire::test(TeacherPanel::class)
        ->call('create')
        ->set(['word' => 'LOBBY', 'publishDate' => today()->addDays(3)->toDateString(), 'hint' => 'A big hall.', 'translation' => 'lobi', 'example' => 'Meet me in the lobby.'])
        ->call('save')
        ->assertHasErrors('publishDate');
});

it('edits a word but keeps the letters and date of played words', function () {
    $word = Word::factory()->today()->create(['word' => 'LOBBY', 'example' => 'Meet me in the lobby.']);
    GameLog::factory()->for($word)->won()->create();
    $this->actingAs($this->teacher);

    Livewire::test(TeacherPanel::class)
        ->call('edit', $word->id)
        ->assertSet('editingPlayedWord', true)
        ->set('word', 'SUITE')
        ->set('publishDate', today()->addDays(9)->toDateString())
        ->set('hint', 'Guests wait here.')
        ->call('save')
        ->assertHasNoErrors();

    $word->refresh();
    expect($word->word)->toBe('LOBBY')
        ->and($word->publish_date->isToday())->toBeTrue()
        ->and($word->hint)->toBe('Guests wait here.');
});

it('deletes only words that were never played', function () {
    $unplayed = Word::factory()->create(['publish_date' => today()->addDays(4)]);
    $played = Word::factory()->today()->create();
    GameLog::factory()->for($played)->create();
    $this->actingAs($this->teacher);

    Livewire::test(TeacherPanel::class)
        ->call('delete', $unplayed->id)
        ->call('delete', $played->id);

    expect(Word::find($unplayed->id))->toBeNull()
        ->and(Word::find($played->id))->not->toBeNull();
});

it('shows the hardest words and class statistics', function () {
    $hard = Word::factory()->create(['word' => 'CONCIERGE', 'publish_date' => today()->subDay()]);
    $easy = Word::factory()->create(['word' => 'HOTEL', 'publish_date' => today()->subDays(2)]);
    GameLog::factory()->for($hard)->lost(today()->subDay())->create();
    GameLog::factory()->for($hard)->won(today()->subDay())->create(['attempts' => 6]);
    GameLog::factory()->for($easy)->won(today()->subDays(2))->create(['attempts' => 2]);
    $this->actingAs($this->teacher);

    $component = Livewire::test(TeacherPanel::class)
        ->set('tab', 'stats')
        ->assertSeeInOrder(['CONCIERGE', 'HOTEL']);

    expect($component->instance()->hardestWords->first()->win_rate)->toBe(50)
        ->and($component->instance()->overview['games'])->toBe(3)
        ->and($component->instance()->overview['winRate'])->toBe(67);
});

it('gives and takes back the teacher role from the command line', function () {
    $user = User::factory()->create(['student_no' => '251205021']);

    $this->artisan('tourdle:teacher', ['student_no' => '251205021'])->assertSuccessful();
    expect($user->fresh()->is_teacher)->toBeTrue();

    $this->artisan('tourdle:teacher', ['student_no' => '251205021', '--remove' => true])->assertSuccessful();
    expect($user->fresh()->is_teacher)->toBeFalse();

    $this->artisan('tourdle:teacher', ['student_no' => '000'])->assertFailed();
});

it('shows this week\'s words on top of the calendar', function () {
    Word::factory()->today()->create(['word' => 'HOTEL']);
    Word::factory()->create(['word' => 'TOWEL', 'publish_date' => today()->addDays(6)]);
    Word::factory()->create(['word' => 'SPOON', 'publish_date' => today()->addDays(7)]);
    $this->actingAs($this->teacher);

    expect(Livewire::test(TeacherPanel::class)->instance()->upcomingWeek->pluck('word')->all())
        ->toBe(['HOTEL', 'TOWEL']);
});
