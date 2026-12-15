<?php

use App\Enums\Department;
use App\Livewire\Leaderboard;
use App\Models\GameLog;
use App\Models\GiftBox;
use App\Models\User;
use App\Models\Word;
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

it('ranks by the points earned this week or this month', function () {
    $this->travelTo(now()->setDate(2026, 12, 16)->setTime(12, 0)); // Wednesday

    $veteran = User::factory()->create(['name_surname' => 'Eski Usta', 'total_points' => 900, 'department' => Department::BankingAndInsuranceSecondYear]);
    $newcomer = User::factory()->create(['name_surname' => 'Yeni Yıldız', 'total_points' => 150, 'department' => Department::TourismAndHotelManagementFirstYear]);
    $this->actingAs($newcomer);

    $thisWeek = Word::factory()->today()->create();
    $earlierThisMonth = Word::factory()->create(['publish_date' => today()->setDate(2026, 12, 2)]);
    $lastMonth = Word::factory()->create(['publish_date' => today()->setDate(2026, 11, 20)]);

    GameLog::factory()->for($newcomer)->for($thisWeek)->won()->create(['shells_earned' => 80, 'sentence_correct' => true]);
    GameLog::factory()->for($veteran)->for($earlierThisMonth)->won(today()->setDate(2026, 12, 2))->create(['shells_earned' => 60]);
    GameLog::factory()->for($veteran)->for($lastMonth)->won(today()->setDate(2026, 11, 20))->create(['shells_earned' => 100]);
    GiftBox::factory()->for($veteran)->create(['opened_on' => today()->subDay(), 'shells' => 50, 'is_golden' => true, 'tier' => 'gold']);
    GiftBox::factory()->for($newcomer)->create(['opened_on' => today(), 'shells' => 40, 'is_golden' => false]);

    $component = Livewire::test(Leaderboard::class, ['isOpen' => true])
        ->assertSeeInOrder(['Eski Usta', 'Yeni Yıldız'])
        ->set('period', 'week')
        ->assertSee('Bu hafta')
        ->assertSee('Yeni Yıldız');

    // Week: 80 + 10 sentence bonus for the newcomer, only the golden box (50) for the veteran.
    expect($component->instance()->topUsers->pluck('ranking_points', 'name_surname')->all())->toBe(['Yeni Yıldız' => 90, 'Eski Usta' => 50])
        ->and($component->instance()->currentUserRank)->toBe(1)
        ->and($component->instance()->currentUserPoints)->toBe(90)
        ->and($component->instance()->departmentStandings[Department::TourismAndHotelManagementFirstYear->value])->toBe(90);

    $component->set('period', 'month');

    expect($component->instance()->topUsers->pluck('ranking_points', 'name_surname')->all())->toBe(['Eski Usta' => 110, 'Yeni Yıldız' => 90])
        ->and($component->instance()->currentUserRank)->toBe(2);
});

it('leaves players without points this week out of the weekly ranking', function () {
    User::factory()->create(['name_surname' => 'Sessiz Oyuncu', 'total_points' => 700]);
    $this->actingAs(User::factory()->create());

    Livewire::test(Leaderboard::class, ['isOpen' => true])
        ->set('period', 'week')
        ->assertDontSee('Sessiz Oyuncu')
        ->assertSee('Bu dönemde henüz puan kazanan yok.');
});
