<?php

use App\Actions\OpenGiftBox;
use App\Enums\Character;
use App\Livewire\TestTools;
use App\Livewire\TourdleGame;
use App\Models\GameLog;
use App\Models\GiftBox;
use App\Models\User;
use App\Models\Word;
use Livewire\Livewire;

beforeEach(function () {
    config([
        'tourdle.test_tools.enabled' => true,
        'tourdle.test_tools.testers' => ['251205021'],
    ]);

    $this->tester = User::factory()->create(['student_no' => '251205021']);
    $this->todayWord = Word::factory()->today()->create(['word' => 'HOTEL']);
    $this->upcomingWord = Word::factory()->create(['word' => 'PILOT', 'publish_date' => today()->addDays(5)]);
});

function winToday(User $user): void
{
    test()->actingAs($user);
    Livewire::test(TourdleGame::class)->set('currentGuess', 'HOTEL')->call('submitGuess');
}

it('shows the test panel only to testers', function () {
    $this->actingAs($this->tester)->get(route('dashboard'))->assertSee('Admin Paneli');

    $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertDontSee('Admin Paneli');
});

it('hides the test panel when the test tools are disabled', function () {
    config(['tourdle.test_tools.enabled' => false]);

    $this->actingAs($this->tester)->get(route('dashboard'))->assertDontSee('Admin Paneli');
});

it('resets the tester\'s game for the same word', function () {
    winToday($this->tester);
    expect($this->tester->fresh()->total_shells)->toBe(100);

    Livewire::test(TestTools::class)
        ->call('resetGame')
        ->assertRedirect(route('dashboard'));

    expect($this->tester->fresh()->total_shells)->toBe(0)
        ->and(GameLog::count())->toBe(0)
        ->and($this->todayWord->fresh()->publish_date->isToday())->toBeTrue();
});

it('switches today\'s word with an upcoming one and keeps the finished game', function () {
    winToday($this->tester);
    $upcomingDate = $this->upcomingWord->publish_date;

    Livewire::test(TestTools::class)
        ->call('changeWord')
        ->assertRedirect(route('dashboard'));

    expect($this->upcomingWord->fresh()->publish_date->isToday())->toBeTrue()
        ->and($this->todayWord->fresh()->publish_date->isSameDay($upcomingDate))->toBeTrue()
        ->and(GameLog::sole()->word_id)->toBe($this->todayWord->id)
        ->and($this->tester->fresh()->total_shells)->toBe(100);

    Livewire::test(TourdleGame::class)
        ->assertSet('isFinished', false)
        ->assertSee('5 HARF');
});

it('forbids other players from opening the admin panel', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(TestTools::class)->assertForbidden();

    expect($this->todayWord->fresh()->publish_date->isToday())->toBeTrue();
});

it('stops a tester who lost access from using the actions', function (string $action) {
    $this->actingAs($this->tester);
    $component = Livewire::test(TestTools::class);

    config(['tourdle.test_tools.enabled' => false]);

    $component->call($action)->assertForbidden();

    expect($this->todayWord->fresh()->publish_date->isToday())->toBeTrue();
})->with(['resetGame', 'changeWord', 'resetGiftBox', 'unlockAllCharacters', 'resetShells']);

it('throws away an unfinished game when switching the word', function () {
    $this->actingAs($this->tester);
    Livewire::test(TourdleGame::class)->set('currentGuess', 'PLANE')->call('submitGuess');

    Livewire::test(TestTools::class)->call('changeWord');

    expect(GameLog::count())->toBe(0);
});

it('moves a chosen word to today', function () {
    $this->actingAs($this->tester);

    Livewire::test(TestTools::class)
        ->assertSee($this->todayWord->word)
        ->set('chosenWordId', $this->upcomingWord->id)
        ->call('setTodayWord')
        ->assertRedirect(route('dashboard'));

    expect($this->upcomingWord->fresh()->publish_date->isToday())->toBeTrue();
});

it('resets the gift box', function () {
    $this->actingAs($this->tester);
    GiftBox::factory()->for($this->tester)->create();

    Livewire::test(TestTools::class)->call('resetGiftBox');

    expect($this->tester->giftBoxes()->whereDate('opened_on', today())->exists())->toBeFalse();
});

it('prepares the next gift box with the chosen tier', function (string $tier) {
    $this->actingAs($this->tester);
    GiftBox::factory()->for($this->tester)->create();

    Livewire::test(TestTools::class)
        ->call('setNextGiftTier', $tier)
        ->assertRedirect(route('dashboard'));

    $box = app(OpenGiftBox::class)->handle($this->tester->fresh());

    expect($box->tier)->toBe($tier)
        ->and($box->is_golden)->toBe($tier === 'gold');
})->with(['normal', 'silver', 'gold']);

it('rejects an unknown gift box tier', function () {
    $this->actingAs($this->tester);

    Livewire::test(TestTools::class)->call('setNextGiftTier', 'diamond')->assertStatus(422);
});

it('adds and resets shells without touching points', function () {
    $this->actingAs($this->tester);

    Livewire::test(TestTools::class)->call('addShells', 500);
    expect($this->tester->fresh()->total_shells)->toBe(500)
        ->and($this->tester->fresh()->total_points)->toBe(0);

    Livewire::test(TestTools::class)->call('addShells', 999999)->assertStatus(422);

    Livewire::test(TestTools::class)->call('resetShells');
    expect($this->tester->fresh()->total_shells)->toBe(0);
});

it('unlocks and resets all characters', function () {
    $this->actingAs($this->tester);

    Livewire::test(TestTools::class)->call('unlockAllCharacters');
    expect($this->tester->fresh()->owns(Character::Poseidon))->toBeTrue();

    Livewire::test(TestTools::class)->call('resetCharacters');
    expect($this->tester->fresh()->owns(Character::Poseidon))->toBeFalse()
        ->and($this->tester->fresh()->character())->toBe(Character::Tordi);
});
