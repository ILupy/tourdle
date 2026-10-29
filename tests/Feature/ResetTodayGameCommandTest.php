<?php

use App\Livewire\TourdleGame;
use App\Models\GameLog;
use App\Models\User;
use App\Models\Word;
use Livewire\Livewire;

it('resets today\'s game and takes back the shells so the player can play again', function () {
    $user = User::factory()->create(['student_no' => '251205021']);
    Word::factory()->today()->create(['word' => 'HOTEL']);

    $this->actingAs($user);
    Livewire::test(TourdleGame::class)->set('currentGuess', 'HOTEL')->call('submitGuess');
    expect($user->fresh()->total_shells)->toBe(100);

    $this->artisan('tourdle:reset-today', ['student_no' => '251205021'])->assertSuccessful();

    expect($user->fresh()->total_shells)->toBe(0)
        ->and(GameLog::count())->toBe(0);

    Livewire::test(TourdleGame::class)
        ->assertSet('isFinished', false)
        ->assertSet('guesses', []);
});

it('keeps games of other days and other players', function () {
    $user = User::factory()->create(['student_no' => '251205021', 'total_shells' => 140]);
    $yesterday = GameLog::factory()->for($user)->won(today()->subDay())
        ->for(Word::factory()->create(['publish_date' => today()->subDay()]))
        ->create();
    $otherPlayer = GameLog::factory()->for(Word::factory()->today())->won()->create();

    $this->artisan('tourdle:reset-today', ['student_no' => '251205021'])->assertSuccessful();

    expect(GameLog::find($yesterday->id))->not->toBeNull()
        ->and(GameLog::find($otherPlayer->id))->not->toBeNull()
        ->and($user->fresh()->total_shells)->toBe(140);
});

it('fails for an unknown student number', function () {
    $this->artisan('tourdle:reset-today', ['student_no' => '000'])->assertFailed();
});
