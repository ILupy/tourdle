<?php

use App\Actions\CreateDemoPlayers;
use App\Actions\SimulateDemoPlayer;
use App\Enums\ActivityEvent;
use App\Enums\GameStatus;
use App\Livewire\AdminPanel;
use App\Livewire\Leaderboard;
use App\Models\ActivityLog;
use App\Models\GameLog;
use App\Models\User;
use App\Models\Word;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->create(['student_no' => '251205021']);
    $this->admin->forceFill(['is_admin' => true])->save();

    $this->word = Word::factory()->today()->create(['word' => 'HOTEL']);
    Word::factory()->create(['word' => 'TOURS', 'publish_date' => today()->subDays(3)]);
    Word::factory()->create(['word' => 'GUIDE', 'publish_date' => today()->subDays(4)]);
});

it('opens the admin panel only for the admin', function () {
    $this->actingAs($this->admin)->get(route('admin'))->assertOk()->assertSee('Demo oyuncular')->assertSee('Test araçları');

    $teacher = User::factory()->create();
    $teacher->forceFill(['is_teacher' => true])->save();

    $this->actingAs($teacher)->get(route('admin'))->assertForbidden();
    $this->actingAs(User::factory()->create())->get(route('admin'))->assertForbidden();
});

it('lets the admin use the teacher pages and keeps the admin out of the rankings', function () {
    $this->actingAs($this->admin)->get(route('teacher.panel'))->assertOk();

    expect(User::students()->whereKey($this->admin->id)->exists())->toBeFalse();

    $this->admin->forceFill(['admin_on_leaderboard' => true])->save();
    expect(User::students()->whereKey($this->admin->id)->exists())->toBeTrue();
});

it('shows the admin link in the sidebar only to the admin', function () {
    $this->actingAs($this->admin)->get(route('dashboard'))->assertSee(route('admin'));
    $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertDontSee(route('admin'));
});

it('moved the test tools off the game page', function () {
    $this->actingAs($this->admin)->get(route('dashboard'))->assertDontSee('Test araçları');
});

it('turns the admin role on with the artisan command', function () {
    $user = User::factory()->create(['student_no' => '111']);
    $user->forceFill(['is_teacher' => true])->save();

    $this->artisan('tourdle:admin', ['student_no' => '111'])->assertSuccessful();

    expect($user->fresh()->is_admin)->toBeTrue()
        ->and($user->fresh()->is_teacher)->toBeFalse();
});

it('creates demo players that can never log in', function () {
    Livewire::actingAs($this->admin)->test(AdminPanel::class)->call('createDemoPlayers');

    $demo = User::demo()->get();
    expect($demo)->toHaveCount(count(CreateDemoPlayers::PLAYERS));

    auth()->logout();
    $this->post(route('login.store'), ['student_no' => $demo->first()->student_no, 'password' => 'password'])
        ->assertSessionHasErrors();
    $this->assertGuest();
});

it('lets demo players play today like real players', function () {
    app(CreateDemoPlayers::class)->handle();

    $this->artisan('tourdle:play-demo', ['--now' => true])->assertSuccessful();

    $games = GameLog::where('word_id', $this->word->id)->get();
    expect($games)->toHaveCount(count(CreateDemoPlayers::PLAYERS));

    foreach ($games as $game) {
        expect($game->status)->not->toBe(GameStatus::InProgress)
            ->and($game->attempts)->toBe(count($game->guesses))
            ->and($game->attempts)->toBeLessThanOrEqual(6)
            ->and(collect($game->guesses)->every(fn (string $guess) => strlen($guess) === 5 && Word::isAlphabetic($guess)))->toBeTrue()
            ->and($game->guesses)->toHaveCount(count(array_unique($game->guesses)));

        if ($game->status === GameStatus::Won) {
            expect(collect($game->guesses)->last())->toBe('HOTEL')
                ->and($game->shells_earned)->toBeGreaterThan(0);
        } else {
            expect($game->guesses)->not->toContain('HOTEL')->and($game->shells_earned)->toBe(0);
        }
    }

    // Playing again on the same day changes nothing.
    $this->artisan('tourdle:play-demo', ['--now' => true])->expectsOutputToContain('0 demo oyuncu');
    expect(GameLog::count())->toBe(count(CreateDemoPlayers::PLAYERS));
});

it('waits for the player\'s own time of day', function () {
    app(CreateDemoPlayers::class)->handle();
    $player = User::demo()->first();
    $simulator = app(SimulateDemoPlayer::class);

    $this->travelTo(today()->setTime(7, 0));
    expect($simulator->handle($player))->toBeNull();

    $this->travelTo(today()->setTime(23, 59));
    expect($simulator->handle($player) !== null)->toBe($simulator->playsToday($player));
});

it('stops demo players: they do not play and leave the leaderboard', function () {
    app(CreateDemoPlayers::class)->handle();
    $player = User::demo()->orderByDesc('total_points')->first();

    Livewire::actingAs($this->admin)->test(AdminPanel::class)->call('toggle', $player->id);

    expect($player->fresh()->isDisabled())->toBeTrue()
        ->and(app(SimulateDemoPlayer::class)->handle($player->fresh(), force: true))->toBeNull();

    Livewire::actingAs($this->admin)->test(Leaderboard::class, ['isOpen' => true])->assertDontSee($player->name_surname);

    Livewire::actingAs($this->admin)->test(AdminPanel::class)->call('disableAll');
    expect(User::demo()->whereNull('disabled_at')->count())->toBe(0);

    $this->artisan('tourdle:play-demo', ['--now' => true])->expectsOutputToContain('0 demo oyuncu');

    Livewire::actingAs($this->admin)->test(AdminPanel::class)->call('enableAll');
    expect(User::demo()->whereNotNull('disabled_at')->count())->toBe(0);

    Livewire::actingAs($this->admin)->test(AdminPanel::class)->call('deleteAll');
    expect(User::demo()->count())->toBe(0);
});

it('refuses the admin actions for everyone else', function () {
    $student = User::factory()->create();

    Livewire::actingAs($student)->test(AdminPanel::class)->assertForbidden();
});

it('schedules the demo players every five minutes', function () {
    $this->artisan('schedule:list')->expectsOutputToContain('tourdle:play-demo');
});

it('only lets demo players upgrade to a more valuable character', function () {
    app(CreateDemoPlayers::class)->handle();
    $before = User::demo()->get()->mapWithKeys(fn (User $player) => [$player->id => $player->character()->price()]);
    User::demo()->update(['total_shells' => 5000]);

    $this->artisan('tourdle:play-demo', ['--now' => true])->assertSuccessful();

    foreach (User::demo()->get() as $player) {
        expect($player->character()->price())->toBeGreaterThanOrEqual($before[$player->id]);
    }
});

it('lets the admin show up on the leaderboard and leave it again', function () {
    $this->admin->forceFill(['name_surname' => 'Hüseyin Samet Kahraman', 'total_points' => 5000])->save();

    Livewire::actingAs($this->admin)->test(Leaderboard::class, ['isOpen' => true])
        ->assertDontSeeHtml('Hüseyin Samet Kahraman</div>')
        ->assertSee('Sıralamada görünmüyorsun');

    Livewire::actingAs($this->admin)->test(AdminPanel::class)->call('toggleLeaderboard');

    expect($this->admin->fresh()->isRanked())->toBeTrue();
    Livewire::actingAs($this->admin->fresh())->test(Leaderboard::class, ['isOpen' => true])->assertSee('Hüseyin Samet Kahraman')->assertDontSee('Sıralamada görünmüyorsun');

    Livewire::actingAs($this->admin->fresh())->test(AdminPanel::class)->call('toggleLeaderboard');
    expect($this->admin->fresh()->isRanked())->toBeFalse();
});

it('still keeps teachers off the leaderboard', function () {
    $teacher = User::factory()->create(['name_surname' => 'Öğretmen Hoca', 'total_points' => 9999]);
    $teacher->forceFill(['is_teacher' => true])->save();

    Livewire::actingAs($teacher)->test(Leaderboard::class, ['isOpen' => true])
        ->assertSee('Öğretmen hesapları sıralamaya dahil değildir')
        ->assertDontSeeHtml('Öğretmen Hoca</div>');
});

it('lets the admin give and take back the teacher role', function () {
    $student = User::factory()->create(['name_surname' => 'Ayşe Yılmaz']);

    $component = Livewire::actingAs($this->admin)->test(AdminPanel::class)
        ->set('accountSearch', 'Ayşe')
        ->assertSee('Ayşe Yılmaz')
        ->call('toggleTeacher', $student->id);

    expect($student->refresh()->is_teacher)->toBeTrue();
    $this->actingAs($student)->get(route('teacher.panel'))->assertOk();

    $this->actingAs($this->admin);
    $component->call('toggleTeacher', $student->id);

    expect($student->refresh()->is_teacher)->toBeFalse();
    $this->actingAs($student)->get(route('teacher.panel'))->assertForbidden();
});

it('lets the admin give a demo role that keeps the account playing but out of the rankings', function () {
    $student = User::factory()->create(['total_points' => 500]);

    Livewire::actingAs($this->admin)->test(AdminPanel::class)->call('toggleShowcase', $student->id);

    $student->refresh();
    expect($student->is_showcase)->toBeTrue()
        ->and($student->canLogIn())->toBeTrue()
        ->and($student->isRanked())->toBeFalse()
        ->and(User::students()->whereKey($student->id)->exists())->toBeFalse();

    $this->actingAs($student)->get(route('dashboard'))->assertOk();
    Livewire::actingAs($student)->test(Leaderboard::class)->call('open')->assertSee('Demo hesaplar sıralamaya dahil değildir.');
});

it('does not change the roles of admins or simulated demo players', function () {
    $demoPlayer = User::factory()->create();
    $demoPlayer->forceFill(['is_demo' => true])->save();

    $component = Livewire::actingAs($this->admin)->test(AdminPanel::class);

    expect($component->instance()->accounts->pluck('id'))->not->toContain($demoPlayer->id);

    $component->call('toggleTeacher', $demoPlayer->id)->assertNotFound();
    Livewire::actingAs($this->admin)->test(AdminPanel::class)->call('toggleShowcase', $this->admin->id)->assertNotFound();

    expect($demoPlayer->refresh()->is_teacher)->toBeFalse()
        ->and($this->admin->refresh()->is_showcase)->toBeFalse();
});

it('keeps role changes for the admin only', function () {
    $student = User::factory()->create();
    $teacher = User::factory()->teacher()->create();

    Livewire::actingAs($teacher)->test(AdminPanel::class)->assertForbidden();

    expect($student->refresh()->is_teacher)->toBeFalse();
});

it('asks for confirmation before changing a role', function () {
    $student = User::factory()->create(['name_surname' => 'Ayşe Yılmaz']);

    Livewire::actingAs($this->admin)->test(AdminPanel::class)
        ->set('accountSearch', 'Ayşe')
        ->assertSeeHtml('wire:confirm="Ayşe Yılmaz öğretmen yapılsın mı?')
        ->assertSeeHtml('wire:confirm="Ayşe Yılmaz demo hesap yapılsın mı?');
});

it('writes every role change in the role history', function () {
    $student = User::factory()->create(['name_surname' => 'Ayşe Yılmaz']);

    $component = Livewire::actingAs($this->admin)->test(AdminPanel::class)
        ->call('toggleTeacher', $student->id)
        ->call('toggleShowcase', $student->id)
        ->call('toggleTeacher', $student->id);

    $changes = ActivityLog::orderBy('id')->get();

    expect($changes)->toHaveCount(3)
        ->and($changes->map(fn ($change) => [$change->event, $change->properties['role']])->all())->toBe([
            [ActivityEvent::RoleGranted, 'teacher'],
            [ActivityEvent::RoleGranted, 'showcase'],
            [ActivityEvent::RoleRevoked, 'teacher'],
        ])
        ->and($changes->pluck('subject_id')->unique()->all())->toBe([$student->id])
        ->and($changes->pluck('actor_id')->unique()->all())->toBe([$this->admin->id]);

    $component->assertSee('Rol geçmişi')->assertSee('Geri alındı')->assertSee('Demo hesap');
});

it('writes role changes made from the command line too', function () {
    $student = User::factory()->create(['student_no' => '251205099']);

    $this->artisan('tourdle:teacher', ['student_no' => '251205099'])->assertSuccessful();
    $this->artisan('tourdle:teacher', ['student_no' => '251205099'])->assertSuccessful();

    $change = ActivityLog::sole();

    expect($change->subject_id)->toBe($student->id)
        ->and($change->event)->toBe(ActivityEvent::RoleGranted)
        ->and($change->properties)->toBe(['role' => 'teacher'])
        ->and($change->actor_id)->toBeNull()
        ->and($change->source)->toBe('console');

    Livewire::actingAs($this->admin)->test(AdminPanel::class)->assertSee('Komut satırı');
});
