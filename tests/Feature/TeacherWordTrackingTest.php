<?php

use App\Enums\GameStatus;
use App\Enums\WordProgress;
use App\Livewire\TeacherStudentDetail;
use App\Livewire\TeacherWordTracking;
use App\Models\GameLog;
use App\Models\User;
use App\Models\Word;
use Livewire\Livewire;

beforeEach(function () {
    $this->teacher = User::factory()->teacher()->create();
    $this->student = User::factory()->create(['name_surname' => 'Ali Veli', 'created_at' => today()->subDays(10)]);

    $this->won = Word::factory()->create(['word' => 'HOTEL', 'publish_date' => today()->subDays(3)]);
    $this->lost = Word::factory()->create(['word' => 'TOWEL', 'publish_date' => today()->subDays(2)]);
    $this->skipped = Word::factory()->create(['word' => 'BEACH', 'publish_date' => today()->subDay()]);
    $this->today = Word::factory()->today()->create(['word' => 'PILOT']);
    $this->beforeRegistration = Word::factory()->create(['word' => 'SPOON', 'publish_date' => today()->subDays(20)]);
    $this->unfinished = Word::factory()->create(['word' => 'GUIDE', 'publish_date' => today()->subDays(4)]);

    GameLog::factory()->for($this->student)->for($this->won)->won(today()->subDays(3))->create();
    GameLog::factory()->for($this->student)->for($this->lost)->lost(today()->subDays(2))->create();
    GameLog::factory()->for($this->student)->for($this->unfinished)->create(['game_date' => today()->subDays(4), 'status' => GameStatus::InProgress]);
});

it('shows which words a student did and skipped in the picked days', function () {
    $component = Livewire::actingAs($this->teacher)->test(TeacherStudentDetail::class, ['user' => $this->student])
        ->set('from', today()->subDays(30)->toDateString())
        ->set('to', today()->toDateString());

    $progress = $component->instance()->wordTracking['rows']->mapWithKeys(fn (array $row): array => [$row['word']->word => $row['progress']]);

    expect($progress->all())->toBe([
        'PILOT' => WordProgress::NotPlayedYet,
        'BEACH' => WordProgress::Skipped,
        'TOWEL' => WordProgress::Lost,
        'HOTEL' => WordProgress::Won,
        'GUIDE' => WordProgress::Unfinished,
        'SPOON' => WordProgress::NotRegistered,
    ]);

    $component->assertSee('Kelime takibi')->assertSee('Atladı: 1');
});

it('only looks at the picked days and never past today', function () {
    Word::factory()->create(['word' => 'PLANE', 'publish_date' => today()->addDay()]);

    $component = Livewire::actingAs($this->teacher)->test(TeacherStudentDetail::class, ['user' => $this->student])
        ->set('from', today()->subDays(2)->toDateString())
        ->set('to', today()->addDays(5)->toDateString());

    expect($component->instance()->wordTracking['rows']->pluck('word.word')->all())->toBe(['PILOT', 'BEACH', 'TOWEL']);

    $component->set('from', 'not-a-date')->set('to', '');
    [$from, $to] = $component->instance()->dateRange();

    expect($to->isToday())->toBeTrue()
        ->and($from->toDateString())->toBe(today()->subDays(29)->toDateString());
});

it('shows the whole class day by day with what each student did', function () {
    $other = User::factory()->create(['name_surname' => 'Zeynep Kaya', 'created_at' => today()->subMonth()]);
    GameLog::factory()->for($other)->for($this->skipped)->won(today()->subDay())->create();

    $component = Livewire::actingAs($this->teacher)->test(TeacherWordTracking::class)
        ->call('lastDays', 7)
        ->assertSee('Ali Veli')
        ->assertSee('Zeynep Kaya')
        ->assertSee('BEACH')
        ->assertDontSee('SPOON');

    $progress = $component->instance()->progress;

    expect($progress[$this->student->id][$this->skipped->id])->toBe(WordProgress::Skipped)
        ->and($progress[$other->id][$this->skipped->id])->toBe(WordProgress::Won)
        ->and($progress[$this->student->id][$this->won->id])->toBe(WordProgress::Won)
        ->and($component->instance()->doneByWord[$this->skipped->id])->toBe(1)
        ->and($component->instance()->doneByWord[$this->won->id])->toBe(1);
});

it('keeps teachers and demo accounts out of the class tracking', function () {
    User::factory()->showcase()->create(['name_surname' => 'Demo Kişi']);

    Livewire::actingAs($this->teacher)->test(TeacherWordTracking::class)
        ->assertSee('Ali Veli')
        ->assertDontSee('Demo Kişi')
        ->assertDontSee($this->teacher->name_surname);
});

it('limits the class tracking to 31 days', function () {
    $component = Livewire::actingAs($this->teacher)->test(TeacherWordTracking::class)
        ->set('from', today()->subDays(100)->toDateString())
        ->set('to', today()->toDateString());

    [$from, $to] = $component->instance()->dateRange();

    expect((int) $from->diffInDays($to))->toBe(30);
});

it('is only available to teachers and admins', function () {
    $this->actingAs($this->student)->get(route('teacher.tracking'))->assertForbidden();
    $this->actingAs($this->teacher)->get(route('teacher.tracking'))->assertOk()->assertSee('Kelime Takibi');
});
