<?php

use App\Livewire\TeacherStudentDetail;
use App\Livewire\TourdleGame;
use App\Livewire\WordBook;
use App\Models\GameLog;
use App\Models\User;
use App\Models\Word;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);

    $this->today = Word::factory()->today()->create(['word' => 'HOTEL']);
    $this->yesterday = Word::factory()->create(['word' => 'TOWEL', 'publish_date' => today()->subDay()]);
    $this->threeDaysAgo = Word::factory()->create(['word' => 'BEACH', 'publish_date' => today()->subDays(3)]);
    $this->tooOld = Word::factory()->create(['word' => 'SPOON', 'publish_date' => today()->subDays(4)]);
    $this->tomorrow = Word::factory()->create(['word' => 'PILOT', 'publish_date' => today()->addDay()]);
});

function catchUp(Word $word): mixed
{
    return Livewire::test(TourdleGame::class, ['word' => $word]);
}

it('lists the missed days of the last three days without showing the words', function () {
    $component = Livewire::test(TourdleGame::class)
        ->assertSee('Kaçırdığın günler')
        ->assertSee(route('catch-up', $this->yesterday))
        ->assertSee(route('catch-up', $this->threeDaysAgo))
        ->assertDontSee(route('catch-up', $this->tooOld))
        ->assertDontSee('TOWEL')
        ->assertDontSee('BEACH');

    expect($component->instance()->missedDays->pluck('id')->all())->toBe([$this->yesterday->id, $this->threeDaysAgo->id]);
});

it('does not list days that were played on their day or already caught up', function () {
    GameLog::factory()->for($this->user)->for($this->yesterday)->lost(today()->subDay())->create();
    GameLog::factory()->for($this->user)->for($this->threeDaysAgo)->won()->create(['is_catch_up' => true]);

    expect(Livewire::test(TourdleGame::class)->instance()->missedDays)->toBeEmpty();
});

it('keeps an unfinished catch-up in the list', function () {
    GameLog::factory()->for($this->user)->for($this->yesterday)->create(['is_catch_up' => true, 'guesses' => ['HOTEL'], 'attempts' => 1]);

    expect(Livewire::test(TourdleGame::class)->instance()->missedDays->pluck('id'))->toContain($this->yesterday->id);
});

it('opens the catch-up page for a missed day', function () {
    $this->get(route('catch-up', $this->yesterday))
        ->assertOk()
        ->assertSee('Kaçırılan gün')
        ->assertSee('Shells kazanılmaz');
});

it('refuses today, future, too old and already played words', function (string $wordProperty) {
    if ($wordProperty === 'played') {
        GameLog::factory()->for($this->user)->for($this->yesterday)->won(today()->subDay())->create();
        $word = $this->yesterday;
    } else {
        $word = $this->{$wordProperty};
    }

    $this->get(route('catch-up', $word))->assertNotFound();
})->with(['today', 'tomorrow', 'tooOld', 'played']);

it('plays a missed word without shells and without streaks', function () {
    $component = catchUp($this->yesterday)
        ->set('currentGuess', 'TOWEL')
        ->call('submitGuess')
        ->assertSet('status', 'won')
        ->assertSee('Telafi tamam!')
        ->assertDontSee('Fill in the blank');

    $gameLog = GameLog::sole();
    expect($gameLog->is_catch_up)->toBeTrue()
        ->and($gameLog->shells_earned)->toBe(0)
        ->and($gameLog->game_date->isToday())->toBeTrue()
        ->and($this->user->fresh()->total_shells)->toBe(0)
        ->and($component->instance()->revealSentenceAfterWin)->toBeFalse()
        ->and($component->instance()->shareText)->toContain('(telafi)');

    expect(Livewire::test(TourdleGame::class)->instance()->stats)->toMatchArray(['played' => 0, 'wins' => 0, 'streak' => 0]);
});

it('keeps today\'s game separate from a catch-up', function () {
    catchUp($this->yesterday)->set('currentGuess', 'TOWEL')->call('submitGuess');

    Livewire::test(TourdleGame::class)
        ->assertSet('isFinished', false)
        ->set('currentGuess', 'HOTEL')
        ->call('submitGuess')
        ->assertSee('100 Shells kazandın');

    expect($this->user->fresh()->total_shells)->toBe(100)
        ->and(GameLog::daily()->count())->toBe(1);
});

it('resumes an unfinished catch-up', function () {
    catchUp($this->yesterday)->set('currentGuess', 'HOTEL')->call('submitGuess');

    catchUp($this->yesterday)->assertSet('guesses', ['HOTEL'])->assertSet('isFinished', false);
});

it('shows caught up words in the word book and on the student page', function () {
    catchUp($this->yesterday)->set('currentGuess', 'TOWEL')->call('submitGuess');

    Livewire::test(WordBook::class)->assertSee('Telafi')->assertSee('Towel');

    $this->actingAs(User::factory()->teacher()->create());
    Livewire::test(TeacherStudentDetail::class, ['user' => $this->user])->assertSee('telafi');
});

it('scrolls to the missed days once the sentence review is answered', function () {
    Livewire::test(TourdleGame::class)
        ->assertSeeHtml('data-missed-days')
        ->assertSeeHtml('x-on:sentence-answered.window="scrollHere()"')
        ->assertSeeHtml('this.$el.scrollIntoView(');
});

it('scrolls back to the remaining missed days when a catch-up game is finished', function () {
    $component = catchUp($this->yesterday)->set('currentGuess', 'TOWEL')->call('submitGuess');

    $component->assertDispatched('catch-up-finished')
        ->assertSeeHtml('data-missed-days')
        ->assertSeeHtml('x-on:catch-up-finished.window="scrollHere()"');

    // The daily game does not trigger it.
    Livewire::test(TourdleGame::class)->set('currentGuess', 'HOTEL')->call('submitGuess')->assertNotDispatched('catch-up-finished');
});
