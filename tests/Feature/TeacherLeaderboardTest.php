<?php

use App\Enums\Department;
use App\Livewire\TeacherLeaderboard;
use App\Models\GameLog;
use App\Models\User;
use App\Models\Word;
use Livewire\Livewire;

beforeEach(function () {
    $this->teacher = User::factory()->teacher()->create(['name_surname' => 'Öğretmen Hoca']);
});

it('lists every ranked player with the real rank, beyond the top ten', function () {
    $players = collect(range(1, 12))->map(fn (int $index) => User::factory()->create([
        'name_surname' => "Oyuncu {$index}",
        'total_points' => 1000 - $index * 10,
        'department' => Department::cases()[0],
    ]));
    User::factory()->showcase()->create(['name_surname' => 'Demo Kişi', 'total_points' => 5000]);

    $component = Livewire::actingAs($this->teacher)->test(TeacherLeaderboard::class)
        ->assertSee('Oyuncu 1')
        ->assertSee('Oyuncu 12')
        ->assertDontSee('Demo Kişi')
        ->assertDontSee('Öğretmen Hoca');

    expect($component->instance()->ranks[$players[11]->id])->toBe(12);

    $component->set('search', 'Oyuncu 12');

    expect($component->instance()->players->pluck('name_surname')->all())->toBe(['Oyuncu 12'])
        ->and($component->instance()->ranks[$players[11]->id])->toBe(12);
});

it('is only available to teachers and admins', function () {
    $this->actingAs(User::factory()->create())->get(route('teacher.leaderboard'))->assertForbidden();
    $this->actingAs($this->teacher)->get(route('teacher.leaderboard'))->assertOk()->assertSee('Liderlik Tablosu');
});

it('switches the wide table to this week\'s points', function () {
    $veteran = User::factory()->create(['name_surname' => 'Eski Usta', 'total_points' => 900]);
    $newcomer = User::factory()->create(['name_surname' => 'Yeni Yıldız', 'total_points' => 100]);
    GameLog::factory()->for($newcomer)->for(Word::factory()->today())->won()->create(['shells_earned' => 100]);

    $component = Livewire::actingAs($this->teacher)->test(TeacherLeaderboard::class)->set('period', 'week');

    expect($component->instance()->players->pluck('name_surname')->all())->toBe(['Yeni Yıldız', 'Eski Usta'])
        ->and($component->instance()->ranks[$newcomer->id])->toBe(1)
        ->and($component->instance()->ranks[$veteran->id])->toBe(2);

    $component->assertSee('Toplam puan');
});
