<?php

use App\Enums\Department;
use App\Livewire\Leaderboard;
use App\Livewire\TeacherPanel;
use App\Livewire\TourdleGame;
use App\Models\User;
use App\Models\Word;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;

it('shows turkish validation and login messages', function () {
    User::factory()->create(['student_no' => '202401001']);

    $this->from(route('login'))
        ->post(route('login.store'), ['student_no' => '202401001', 'password' => 'wrong-password'])
        ->assertSessionHasErrors(['student_no' => 'Öğrenci numarası ya da şifre hatalı.']);

    $this->post(route('register.store'), [])
        ->assertSessionHasErrors(['student_no' => 'Öğrenci numarası alanı zorunludur.']);
});

it('translates the settings pages', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('profile.edit'))
        ->assertSee('Profil')
        ->assertSee('Kaydet')
        ->assertDontSee('Profile settings');
});

it('only accepts digits as student numbers', function (string $studentNo, bool $valid) {
    $response = $this->post(route('register.store'), [
        'name_surname' => 'Ayşe Yılmaz',
        'student_no' => $studentNo,
        'department' => Department::BusinessManagementFirstYear->value,
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $valid ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors('student_no');
})->with([
    'school number' => ['202401001', true],
    'letters' => ['abc12345', false],
    'too short' => ['123', false],
    'spaces' => ['2024 01001', false],
]);

it('keeps teachers out of the leaderboard and class standings', function () {
    $teacher = User::factory()->teacher()->create(['name_surname' => 'Öğretmen Hoca', 'total_points' => 999]);
    User::factory()->create(['name_surname' => 'Ayşe Yılmaz', 'total_points' => 50]);

    $this->actingAs($teacher);
    $component = Livewire::test(Leaderboard::class, ['isOpen' => true])
        ->assertSee('Ayşe Yılmaz')
        ->assertSee('Öğretmen hesapları sıralamaya dahil değildir');

    expect($component->instance()->topUsers->pluck('name_surname')->all())->toBe(['Ayşe Yılmaz'])
        ->and($component->instance()->currentUserRank)->toBeNull()
        ->and(array_sum($component->instance()->departmentStandings))->toBe(50);

    expect(Livewire::test(TeacherPanel::class)->instance()->overview['students'])->toBe(1);
});

it('warns teachers when the word calendar runs out', function () {
    $this->actingAs(User::factory()->teacher()->create());

    Livewire::test(TeacherPanel::class)->assertSee('Bugün için kelime yok!');

    foreach (range(0, 4) as $day) {
        Word::factory()->create(['publish_date' => today()->addDays($day)]);
    }
    Word::factory()->create(['publish_date' => today()->addDays(10)]);

    $component = Livewire::test(TeacherPanel::class)->assertSee('Takvimde sadece 5 gün kelime kaldı');
    expect($component->instance()->calendarStatus)->toBe(['hasToday' => true, 'daysLeft' => 5]);

    foreach (range(5, TeacherPanel::CALENDAR_WARNING_DAYS + 1) as $day) {
        if (! Word::whereDate('publish_date', today()->addDays($day))->exists()) {
            Word::factory()->create(['publish_date' => today()->addDays($day)]);
        }
    }

    Livewire::test(TeacherPanel::class)->assertDontSee('gün kelime kaldı')->assertDontSee('Bugün için kelime yok');
});

it('creates a spoiler free result to share', function () {
    $this->actingAs(User::factory()->create());
    Word::factory()->today()->create(['word' => 'PIZZA']);

    $component = Livewire::test(TourdleGame::class)
        ->set('currentGuess', 'PLANE')->call('submitGuess')
        ->set('currentGuess', 'PIZZA')->call('submitGuess')
        ->assertSee('Sonucu paylaş');

    $text = $component->instance()->shareText;

    expect($text)->toStartWith('Tourdle '.today()->format('d.m.Y').' · 2/6')
        ->toContain("🟩⬜🟨⬜⬜\n🟩🟩🟩🟩🟩")
        ->not->toContain('PIZZA')
        ->toEndWith(rtrim(config('app.url'), '/'));
});

it('does not offer sharing before the game is over', function () {
    $this->actingAs(User::factory()->create());
    Word::factory()->today()->create(['word' => 'PIZZA']);

    Livewire::test(TourdleGame::class)->assertDontSee('Sonucu paylaş');
});

it('uses a student friendly password rule in production', function () {
    app()->detectEnvironment(fn () => 'production');

    $rule = fn (string $password) => validator(['password' => $password], ['password' => Password::default()])->passes();

    expect($rule('ayvacik2026'))->toBeTrue()
        ->and($rule('ayvacik'))->toBeFalse()
        ->and($rule('12345678'))->toBeFalse();
});
