<?php

use App\Actions\OpenGiftBox;
use App\Livewire\GiftBoxCard;
use App\Models\GiftBox;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create(['total_shells' => 0, 'total_points' => 0]);
    $this->actingAs($this->user);
});

it('picks rewards by chance tables that add up to 100 percent', function () {
    expect(array_sum(GiftBox::REWARDS))->toBe(100)
        ->and(array_sum(GiftBox::GOLDEN_REWARDS))->toBe(100)
        ->and(GiftBox::rewardFor(1))->toBe(10)
        ->and(GiftBox::rewardFor(35))->toBe(10)
        ->and(GiftBox::rewardFor(36))->toBe(15)
        ->and(GiftBox::rewardFor(99))->toBe(100)
        ->and(GiftBox::rewardFor(100))->toBe(100)
        ->and(GiftBox::rewardFor(1, golden: true))->toBe(60)
        ->and(GiftBox::rewardFor(100, golden: true))->toBe(150);
});

it('shows a closed box on the game page', function () {
    $this->get(route('dashboard'))->assertSee('Tordi sana bir hediye getirdi!');

    Livewire::test(GiftBoxCard::class)->assertSeeHtml('data-gift-state="ready"');
});

it('opens the box once a day and only adds shells, not points', function () {
    $result = Livewire::test(GiftBoxCard::class)
        ->call('open')
        ->assertDispatched('shells-updated')
        ->effects['returns'][0] ?? null;

    $box = GiftBox::sole();
    expect($result)->toBe(['shells' => $box->shells, 'golden' => false, 'streak' => 1])
        ->and($this->user->fresh()->total_shells)->toBe($box->shells)
        ->and($this->user->fresh()->total_points)->toBe(0);

    Livewire::test(GiftBoxCard::class)->call('open');

    expect(GiftBox::count())->toBe(1)
        ->and($this->user->fresh()->total_shells)->toBe($box->shells);

    Livewire::test(GiftBoxCard::class)
        ->assertSeeHtml('data-gift-state="done"')
        ->assertSee('Bugünkü hediyen');
});

it('builds a streak and gives a golden box every seventh day', function () {
    $open = app(OpenGiftBox::class);

    $firstDay = today();

    foreach (range(1, GiftBox::GOLDEN_EVERY) as $day) {
        $this->travelTo($firstDay->addDays($day - 1)->setTime(10, 0));
        $box = $open->handle($this->user->fresh(), roll: 1);
    }

    expect($box->streak)->toBe(GiftBox::GOLDEN_EVERY)
        ->and($box->is_golden)->toBeTrue()
        ->and($box->shells)->toBe(60);
});

it('starts the streak again after a missed day', function () {
    GiftBox::factory()->for($this->user)->create(['opened_on' => today()->subDays(2), 'streak' => 5]);

    expect(app(OpenGiftBox::class)->handle($this->user, roll: 1)->streak)->toBe(1);
});

it('gives points too when the box is golden', function () {
    GiftBox::factory()->for($this->user)->create(['opened_on' => today()->subDay(), 'streak' => GiftBox::GOLDEN_EVERY - 1]);

    $box = app(OpenGiftBox::class)->handle($this->user, roll: 1);

    expect($box->is_golden)->toBeTrue()
        ->and($this->user->fresh()->total_shells)->toBe(60)
        ->and($this->user->fresh()->total_points)->toBe(60);
});
