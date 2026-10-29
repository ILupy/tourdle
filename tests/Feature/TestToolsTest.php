<?php

use App\Livewire\TestTools;
use App\Livewire\TourdleGame;
use App\Models\GameLog;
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
    $this->actingAs($this->tester)->get(route('dashboard'))->assertSee('Test Araçları');

    $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertDontSee('Test Araçları');
});

it('hides the test panel when the test tools are disabled', function () {
    config(['tourdle.test_tools.enabled' => false]);

    $this->actingAs($this->tester)->get(route('dashboard'))->assertDontSee('Test Araçları');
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

it('forbids other players from using the test tools', function (string $action) {
    $this->actingAs(User::factory()->create());

    Livewire::test(TestTools::class)->call($action)->assertForbidden();

    expect($this->todayWord->fresh()->publish_date->isToday())->toBeTrue();
})->with(['resetGame', 'changeWord']);

it('throws away an unfinished game when switching the word', function () {
    $this->actingAs($this->tester);
    Livewire::test(TourdleGame::class)->set('currentGuess', 'PLANE')->call('submitGuess');

    Livewire::test(TestTools::class)->call('changeWord');

    expect(GameLog::count())->toBe(0);
});
