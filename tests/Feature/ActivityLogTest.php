<?php

use App\Enums\ActivityEvent;
use App\Enums\Department;
use App\Livewire\AdminLogs;
use App\Livewire\TeacherPanel;
use App\Livewire\TestTools;
use App\Livewire\TourdleGame;
use App\Models\ActivityLog;
use App\Models\User;
use App\Models\Word;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->create(['name_surname' => 'Admin Kişi']);
    $this->admin->forceFill(['is_admin' => true])->save();
});

it('logs words that are added, moved and deleted', function () {
    $teacher = User::factory()->teacher()->create(['name_surname' => 'Ayşe Hoca']);
    Word::factory()->today()->create();
    $tomorrow = Word::factory()->create(['word' => 'TOWEL', 'publish_date' => today()->addDay()]);
    $later = Word::factory()->create(['word' => 'BEACH', 'publish_date' => today()->addDays(2)]);

    $component = Livewire::actingAs($teacher)->test(TeacherPanel::class)
        ->call('create')
        ->set('word', 'checkout')
        ->set('hint', 'You do this when you leave the hotel and pay.')
        ->set('translation', 'otelden çıkış')
        ->set('example', 'Check-out is at twelve.')
        ->call('save')
        ->call('sortWord', $later->id, 0)
        ->call('delete', $tomorrow->id);

    $logs = ActivityLog::orderBy('id')->get();

    expect($logs->pluck('event')->all())->toBe([ActivityEvent::WordCreated, ActivityEvent::WordsReordered, ActivityEvent::WordDeleted])
        ->and($logs->pluck('actor_id')->unique()->all())->toBe([$teacher->id])
        ->and($logs[0]->description)->toContain('CHECKOUT')
        ->and($logs[2]->description)->toContain('TOWEL')
        ->and($logs[2]->properties['word'])->toBe('TOWEL');
});

it('logs new accounts with the ip they registered from', function () {
    $this->post(route('register.store'), [
        'student_no' => '251205777',
        'name_surname' => 'Yeni Öğrenci',
        'department' => Department::cases()[0]->value,
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertSessionHasNoErrors();

    $log = ActivityLog::sole();

    expect($log->event)->toBe(ActivityEvent::AccountRegistered)
        ->and($log->description)->toContain('Yeni Öğrenci (251205777)')
        ->and($log->ip_address)->toBe('127.0.0.1');
});

it('logs a missing word of the day only once a day', function () {
    Livewire::actingAs(User::factory()->create(['name_surname' => 'İlk Gelen']))->test(TourdleGame::class);
    Livewire::actingAs(User::factory()->create())->test(TourdleGame::class);

    $log = ActivityLog::sole();

    expect($log->event)->toBe(ActivityEvent::NoWordToday)
        ->and($log->event->severity())->toBe('danger')
        ->and($log->description)->toContain('İlk Gelen');
});

it('logs the test tools that change the game of the day', function () {
    Word::factory()->today()->create(['word' => 'HOTEL']);
    Word::factory()->create(['word' => 'TOWEL', 'publish_date' => today()->addDay()]);

    Livewire::actingAs($this->admin)->test(TestTools::class)
        ->call('changeWord')
        ->call('addShells', TestTools::SHELL_AMOUNTS[0]);

    expect(ActivityLog::orderBy('id')->pluck('event')->all())->toBe([ActivityEvent::TodayWordSwapped, ActivityEvent::TestToolUsed]);
});

it('shows the log to the admin with filters', function () {
    ActivityLog::factory()->create(['event' => ActivityEvent::WordDeleted, 'description' => 'HOTEL kelimesi silindi.']);
    ActivityLog::factory()->create(['event' => ActivityEvent::AccountRegistered, 'description' => 'Ali Veli kayıt oldu.']);
    ActivityLog::factory()->create(['event' => ActivityEvent::NoWordToday, 'description' => 'Bugün için kelime yok.']);
    ActivityLog::factory()->create(['event' => ActivityEvent::WordCreated, 'description' => 'Eski kayıt.', 'created_at' => now()->subDays(60)]);

    $component = Livewire::actingAs($this->admin)->test(AdminLogs::class)
        ->assertSee('HOTEL kelimesi silindi.')
        ->assertSee('Ali Veli kayıt oldu.')
        ->assertDontSee('Eski kayıt.');

    expect($component->instance()->summary)->toBe(['total' => 3, 'important' => 1, 'newAccounts' => 1, 'wordChanges' => 2]);

    $component->set('category', 'accounts')->assertSee('Ali Veli kayıt oldu.')->assertDontSee('HOTEL kelimesi silindi.');
    $component->set('category', '')->set('onlyImportant', true)->assertSee('HOTEL kelimesi silindi.')->assertDontSee('Ali Veli kayıt oldu.');
    $component->set('onlyImportant', false)->set('search', 'Ali')->assertSee('Ali Veli kayıt oldu.')->assertDontSee('Bugün için kelime yok.');
    $component->call('clearFilters')->call('lastDays', 90)->assertSee('Eski kayıt.');
});

it('keeps the log for the admin only', function () {
    $this->actingAs(User::factory()->teacher()->create())->get(route('admin.logs'))->assertForbidden();
    $this->actingAs($this->admin)->get(route('admin.logs'))->assertOk()->assertSee('Log');
});

it('prunes log lines older than a year', function () {
    ActivityLog::factory()->create(['created_at' => now()->subDays(ActivityLog::KEEP_FOR_DAYS + 1)]);
    $kept = ActivityLog::factory()->create(['created_at' => now()->subDays(10)]);

    $this->artisan('model:prune', ['--model' => [ActivityLog::class]])->assertSuccessful();

    expect(ActivityLog::pluck('id')->all())->toBe([$kept->id]);
});
