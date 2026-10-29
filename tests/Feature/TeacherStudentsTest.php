<?php

use App\Enums\Department;
use App\Livewire\TeacherStudentDetail;
use App\Livewire\TeacherStudents;
use App\Models\GameLog;
use App\Models\LoginActivity;
use App\Models\PasswordResetCode;
use App\Models\User;
use App\Models\Word;
use Livewire\Livewire;

beforeEach(function () {
    $this->teacher = User::factory()->teacher()->create(['name_surname' => 'Öğretmen Hoca', 'department' => Department::TraditionalHandicraftsSecondYear]);
});

it('records every login with time, ip and device', function () {
    $student = User::factory()->create(['student_no' => '202401001']);

    $this->withHeader('User-Agent', 'Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 Chrome/120.0 Mobile Safari/537.36')
        ->post(route('login.store'), ['student_no' => '202401001', 'password' => 'password'])
        ->assertRedirect(route('dashboard', absolute: false));

    $login = LoginActivity::sole();

    expect($login->user_id)->toBe($student->id)
        ->and($login->ip_address)->toBe('127.0.0.1')
        ->and($login->device())->toBe('Android · Chrome')
        ->and($login->isMobile())->toBeTrue()
        ->and($student->fresh()->last_login_at)->not->toBeNull();
});

it('does not record failed logins', function () {
    User::factory()->create(['student_no' => '202401001']);

    $this->post(route('login.store'), ['student_no' => '202401001', 'password' => 'wrong-password']);

    expect(LoginActivity::count())->toBe(0);
});

it('is only available to teachers', function () {
    $student = User::factory()->create();

    $this->actingAs($student)->get(route('teacher.students'))->assertForbidden();
    $this->actingAs($student)->get(route('teacher.students.show', $student))->assertForbidden();
    $this->actingAs($student)->get(route('dashboard'))->assertDontSee(route('teacher.students'));

    $this->actingAs($this->teacher)->get(route('teacher.students'))->assertOk()->assertSee('Öğrenciler');
    $this->actingAs($this->teacher)->get(route('dashboard'))->assertSee(route('teacher.students'));
});

it('lists students with their number, shells and last login', function () {
    $student = User::factory()->create([
        'name_surname' => 'Ayşe Yılmaz',
        'student_no' => '202401001',
        'total_shells' => 140,
        'last_login_at' => now()->subHour(),
    ]);
    GameLog::factory()->for($student)->won(today()->subDay())->create();
    $this->actingAs($this->teacher);

    Livewire::test(TeacherStudents::class)
        ->assertSee('Ayşe Yılmaz')
        ->assertSee('202401001')
        ->assertSee('140')
        ->assertSee('1 saat önce')
        ->assertSee(route('teacher.students.show', $student));
});

it('searches, filters and sorts students', function () {
    User::factory()->create(['name_surname' => 'Ayşe Yılmaz', 'student_no' => '202401001', 'total_shells' => 10, 'department' => Department::BusinessManagementFirstYear, 'last_login_at' => now()->subDays(3)]);
    User::factory()->create(['name_surname' => 'Mehmet Kaya', 'student_no' => '202401002', 'total_shells' => 90, 'department' => Department::BankingAndInsuranceSecondYear, 'last_login_at' => now()]);
    $this->actingAs($this->teacher);

    $names = fn ($component) => $component->instance()->students->pluck('name_surname')->all();

    $component = Livewire::test(TeacherStudents::class);
    expect($names($component))->toBe(['Mehmet Kaya', 'Ayşe Yılmaz', 'Öğretmen Hoca']);

    expect($names($component->set('sort', 'shells')))->toBe(['Mehmet Kaya', 'Ayşe Yılmaz', 'Öğretmen Hoca'])
        ->and($names($component->set('search', '2024010')))->toBe(['Mehmet Kaya', 'Ayşe Yılmaz'])
        ->and($names($component->set('search', 'ayşe')))->toBe(['Ayşe Yılmaz'])
        ->and($names($component->set('search', '')->set('department', Department::BankingAndInsuranceSecondYear->value)))->toBe(['Mehmet Kaya']);
});

it('summarises the class', function () {
    User::factory()->create(['last_login_at' => now()]);
    User::factory()->create(['last_login_at' => now()->subDays(2)]);
    $this->actingAs($this->teacher);

    expect(Livewire::test(TeacherStudents::class)->instance()->summary)->toBe([
        'total' => 3,
        'loggedInToday' => 1,
        'playedThisWeek' => 0,
        'neverLoggedIn' => 1,
    ]);
});

it('shows the details, games and logins of a student', function () {
    $student = User::factory()->create(['name_surname' => 'Ayşe Yılmaz', 'student_no' => '202401001']);
    $word = Word::factory()->create(['word' => 'TOWEL', 'publish_date' => today()->subDay()]);
    GameLog::factory()->for($student)->for($word)->won(today()->subDay())->create(['attempts' => 3, 'shells_earned' => 60, 'sentence_correct' => true]);
    GameLog::factory()->for($student)->lost(today()->subDays(2))->create();
    LoginActivity::factory()->for($student)->create(['logged_in_at' => now()->subHours(2)]);
    $this->actingAs($this->teacher);

    $component = Livewire::test(TeacherStudentDetail::class, ['user' => $student])
        ->assertSee('Ayşe Yılmaz')
        ->assertSee('202401001')
        ->assertSee('TOWEL')
        ->assertSee('3. denemede')
        ->assertSee('iPhone · Safari');

    expect($component->instance()->stats)->toMatchArray([
        'played' => 2,
        'wins' => 1,
        'winRate' => 50,
        'averageAttempts' => 3.0,
        'streak' => 1,
    ]);
});

it('lets teachers create a password code from the student page', function () {
    $student = User::factory()->create();
    $this->actingAs($this->teacher);

    $code = Livewire::test(TeacherStudentDetail::class, ['user' => $student])
        ->call('issuePasswordCode')
        ->get('issuedCode');

    expect(PasswordResetCode::usable()->sole()->matches($code))->toBeTrue();
});

it('prunes login records after 180 days', function () {
    $old = LoginActivity::factory()->create(['logged_in_at' => now()->subDays(LoginActivity::KEEP_FOR_DAYS + 1)]);
    $recent = LoginActivity::factory()->create();

    $this->artisan('model:prune', ['--model' => [LoginActivity::class]])->assertSuccessful();

    expect(LoginActivity::pluck('id')->all())->toBe([$recent->id]);
});
