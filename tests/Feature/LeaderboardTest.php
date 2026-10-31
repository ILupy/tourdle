<?php

use App\Enums\Department;
use App\Livewire\Leaderboard;
use App\Models\User;
use Livewire\Livewire;

it('lists the top users and department standings', function () {
    User::factory()->create(['name_surname' => 'Ayşe Gezgin', 'total_points' => 500, 'department' => Department::BankingAndInsuranceSecondYear]);
    User::factory()->create(['name_surname' => 'Mehmet Rehber', 'total_points' => 300, 'department' => Department::TourismAndHotelManagementFirstYear]);
    $this->actingAs(User::factory()->create(['total_points' => 0, 'department' => Department::TourismAndHotelManagementFirstYear]));

    $component = Livewire::test(Leaderboard::class)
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

    $component = Livewire::test(Leaderboard::class)->assertSee('#'.(Leaderboard::LIMIT + 1));

    expect($component->instance()->currentUserRank)->toBe(Leaderboard::LIMIT + 1);
});

it('shows the top three on a podium', function () {
    foreach ([300, 200, 100, 50] as $shells) {
        User::factory()->create(['total_points' => $shells]);
    }
    $this->actingAs(User::factory()->create(['total_points' => 0]));

    Livewire::test(Leaderboard::class)
        ->assertSeeHtml('data-pixel-icon="medal-gold"')
        ->assertSeeHtml('data-pixel-icon="medal-silver"')
        ->assertSeeHtml('data-pixel-icon="medal-bronze"')
        ->assertSeeHtml('order-2');
});
