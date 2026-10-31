<?php

use App\Livewire\TourdleGame;
use App\Models\GameLog;
use App\Models\User;
use App\Models\Word;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create(['total_shells' => 50, 'total_points' => 50]);
    $this->actingAs($this->user);
    Word::factory()->today()->create(['word' => 'PIZZA']);
});

/**
 * @param  list<string>  $guesses
 */
function playWith(array $guesses, bool $useTordiAfterThird = false): mixed
{
    $component = Livewire::test(TourdleGame::class);

    foreach ($guesses as $index => $word) {
        if ($useTordiAfterThird && $index === TourdleGame::TORDI_UNLOCK_ATTEMPTS) {
            $component->call('useTordiHint');
        }

        $component->set('currentGuess', $word)->call('submitGuess');
    }

    return $component;
}

it('shows the cost of tordi\'s help on the card', function () {
    $component = Livewire::test(TourdleGame::class)->assertSee('-'.TourdleGame::TORDI_COST)->assertSeeHtml('data-pixel-icon="star"');

    foreach (['HOTEL', 'PLANE', 'TOURS'] as $word) {
        $component->set('currentGuess', $word)->call('submitGuess');
    }

    $component->assertSeeHtml('data-tordi-state="ready"')->assertSee('-'.TourdleGame::TORDI_COST);
});

it('keeps the normal reward when tordi was not used', function () {
    playWith(['HOTEL', 'PLANE', 'TOURS', 'PIZZA'])->assertSee('40 Shells kazandın');

    expect($this->user->fresh()->total_shells)->toBe(90)
        ->and($this->user->fresh()->total_points)->toBe(90);
});

it('takes ten shells and points from the reward when tordi helped', function () {
    playWith(['HOTEL', 'PLANE', 'TOURS', 'PIZZA'], useTordiAfterThird: true)
        ->assertSee('30 Shells kazandın')
        ->assertSee('Tordi yardımı: -10');

    expect(GameLog::sole()->shells_earned)->toBe(30)
        ->and($this->user->fresh()->total_shells)->toBe(80)
        ->and($this->user->fresh()->total_points)->toBe(80);
});

it('never makes the reward negative', function () {
    playWith(['HOTEL', 'PLANE', 'TOURS', 'GUIDE', 'STAMP', 'PIZZA'], useTordiAfterThird: true)
        ->assertSet('status', 'won');

    expect(GameLog::sole()->shells_earned)->toBe(0)
        ->and($this->user->fresh()->total_shells)->toBe(50);
});

it('costs nothing when the word is not found', function () {
    playWith(['HOTEL', 'PLANE', 'TOURS', 'GUIDE', 'STAMP', 'TRAIN'], useTordiAfterThird: true)
        ->assertSet('status', 'lost');

    expect(GameLog::sole()->tordi_used)->toBeTrue()
        ->and($this->user->fresh()->total_shells)->toBe(50)
        ->and($this->user->fresh()->total_points)->toBe(50);
});

it('explains the cost on the help page', function () {
    $this->get(route('help'))->assertSee('Tordi\'den harf alırsan', false)->assertSee('-'.TourdleGame::TORDI_COST);
});
