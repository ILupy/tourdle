<?php

use App\Enums\Department;
use App\Livewire\Leaderboard;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

it('lists the top users and department standings', function () {
    User::factory()->create(['name_surname' => 'Ayşe Gezgin', 'total_points' => 500, 'department' => Department::BankingAndInsuranceSecondYear]);
    User::factory()->create(['name_surname' => 'Mehmet Rehber', 'total_points' => 300, 'department' => Department::TourismAndHotelManagementFirstYear]);
    $this->actingAs(User::factory()->create(['total_points' => 0, 'department' => Department::TourismAndHotelManagementFirstYear]));

    $component = Livewire::test(Leaderboard::class, ['isOpen' => true])
        ->assertSeeInOrder(['Ayşe Gezgin', 'Mehmet Rehber']);

    $standings = $component->instance()->departmentStandings;

    expect($standings)->toHaveCount(count(Department::cases()))
        ->and(array_slice($standings, 0, 2, true))->toBe([
            Department::BankingAndInsuranceSecondYear->value => 500,
            Department::TourismAndHotelManagementFirstYear->value => 300,
        ])
        ->and($standings[Department::TraditionalHandicraftsFirstYear->value])->toBe(0);
});

it('shows the current user rank when outside the top list', function () {
    User::factory()->count(Leaderboard::LIMIT)->create(['total_points' => 100]);
    $this->actingAs(User::factory()->create(['total_points' => 10]));

    $component = Livewire::test(Leaderboard::class, ['isOpen' => true])->assertSee('#'.(Leaderboard::LIMIT + 1));

    expect($component->instance()->currentUserRank)->toBe(Leaderboard::LIMIT + 1);
});

it('shows the top three on a podium', function () {
    foreach ([300, 200, 100, 50] as $shells) {
        User::factory()->create(['total_points' => $shells]);
    }
    $this->actingAs(User::factory()->create(['total_points' => 0]));

    Livewire::test(Leaderboard::class, ['isOpen' => true])
        ->assertSeeHtml('data-pixel-icon="medal-gold"')
        ->assertSeeHtml('data-pixel-icon="medal-silver"')
        ->assertSeeHtml('data-pixel-icon="medal-bronze"')
        ->assertSeeHtml('order-2');
});

it('builds the standings only when the leaderboard is opened', function () {
    User::factory()->create(['name_surname' => 'Ayşe Gezgin', 'total_points' => 500]);
    $this->actingAs(User::factory()->create());

    DB::enableQueryLog();
    $component = Livewire::test(Leaderboard::class)
        ->assertSeeHtml('data-leaderboard-loading')
        ->assertDontSee('Ayşe Gezgin');

    expect(collect(DB::getQueryLog())->pluck('query')->filter(fn (string $sql): bool => str_contains($sql, 'total_points')))->toBeEmpty();

    $component->call('open')
        ->assertSet('isOpen', true)
        ->assertDontSeeHtml('data-leaderboard-loading')
        ->assertSee('Gezgin');
});

it('loads fresh standings every time it opens', function () {
    User::factory()->create(['total_points' => 100]);
    $this->actingAs(User::factory()->create(['total_points' => 50]));

    $component = Livewire::test(Leaderboard::class)->call('open');
    expect($component->instance()->currentUserRank)->toBe(2);

    auth()->user()->forceFill(['total_points' => 900])->save();

    $component->call('open');
    expect($component->instance()->currentUserRank)->toBe(1);
});

it('opens the leaderboard from the bottom tab and the header button through the modal event', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(Leaderboard::class)
        ->assertSeeHtml("x-on:modal-show.document=\"if (\$event.detail.name === 'leaderboard-modal') \$wire.open()\"");
});
