<?php

use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\ResetPasswordWithCode;
use App\Livewire\PasswordRequests;
use App\Livewire\TeacherPanel;
use App\Models\PasswordResetCode;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

beforeEach(function () {
    RateLimiter::clear('password-help:127.0.0.1');
    $this->student = User::factory()->create(['student_no' => '202401001', 'name_surname' => 'Ayşe Yılmaz']);
    $this->teacher = User::factory()->teacher()->create();
});

function issueCodeFor(User $student, User $teacher): string
{
    return PasswordResetCode::issueFor($student, $teacher);
}

it('links to the forgotten password page from the login screen', function () {
    $this->get(route('login'))->assertSee('Şifremi unuttum')->assertSee(route('password.request'));
    $this->get(route('password.request'))->assertOk()->assertSee('Şifreni mi unuttun?');
    $this->get(route('password.code'))->assertOk()->assertSee('Yeni şifre belirle');
});

it('creates a request when the student number and name match', function () {
    Livewire::test(ForgotPassword::class)
        ->set('studentNo', '202401001')
        ->set('nameSurname', '  ayşe   YILMAZ ')
        ->call('submit')
        ->assertSet('submitted', true)
        ->assertSee('Talebin alındı');

    expect(PasswordResetCode::pending()->sole()->user_id)->toBe($this->student->id);
});

it('matches turkish names regardless of how the i is typed', function (string $name) {
    Livewire::test(ForgotPassword::class)->set('studentNo', '202401001')->set('nameSurname', $name)->call('submit');

    expect(PasswordResetCode::pending()->count())->toBe(1);
})->with(['AYŞE YILMAZ', 'ayşe yılmaz', 'Ayşe Yilmaz']);

it('shows the same answer for unknown students without creating a request', function (string $studentNo, string $name) {
    Livewire::test(ForgotPassword::class)
        ->set('studentNo', $studentNo)
        ->set('nameSurname', $name)
        ->call('submit')
        ->assertSet('submitted', true);

    expect(PasswordResetCode::count())->toBe(0);
})->with([
    'unknown number' => ['999999999', 'Ayşe Yılmaz'],
    'wrong name' => ['202401001', 'Mehmet Kaya'],
]);

it('does not create duplicate pending requests and limits the requests', function () {
    foreach (range(1, 3) as $attempt) {
        Livewire::test(ForgotPassword::class)->set('studentNo', '202401001')->set('nameSurname', 'Ayşe Yılmaz')->call('submit');
    }

    Livewire::test(ForgotPassword::class)
        ->set('studentNo', '202401001')
        ->set('nameSurname', 'Ayşe Yılmaz')
        ->call('submit')
        ->assertHasErrors('studentNo');

    expect(PasswordResetCode::pending()->count())->toBe(1);
});

it('lets teachers issue a code for a request and shows it once', function () {
    $request = $this->student->passwordResetCodes()->create();
    $this->actingAs($this->teacher);

    $component = Livewire::test(PasswordRequests::class)
        ->assertSee('Ayşe Yılmaz')
        ->call('issueForRequest', $request->id);

    $code = $component->get('issuedCode.code');

    expect($code)->toMatch('/^\d{6}$/')
        ->and(PasswordResetCode::pending()->count())->toBe(0)
        ->and(PasswordResetCode::usable()->sole()->matches($code))->toBeTrue()
        ->and(PasswordResetCode::usable()->sole()->code_hash)->not->toBe($code);

    $component->assertSee($code)->call('closeIssuedCode')->assertDontSee($code);
});

it('lets teachers issue a code by student number', function () {
    $this->actingAs($this->teacher);

    Livewire::test(PasswordRequests::class)
        ->set('studentNo', '000')
        ->call('issueForStudentNo')
        ->assertHasErrors('studentNo')
        ->set('studentNo', '202401001')
        ->call('issueForStudentNo')
        ->assertHasNoErrors();

    expect(PasswordResetCode::usable()->sole()->user_id)->toBe($this->student->id);
});

it('lets teachers dismiss a request', function () {
    $request = $this->student->passwordResetCodes()->create();
    $this->actingAs($this->teacher);

    Livewire::test(PasswordRequests::class)->call('dismiss', $request->id);

    expect(PasswordResetCode::pending()->count())->toBe(0);
});

it('is only available to teachers and shows the waiting requests on the tab', function () {
    $this->student->passwordResetCodes()->create();

    $this->actingAs(User::factory()->create());
    Livewire::test(PasswordRequests::class)->assertForbidden();

    $this->actingAs($this->teacher);
    Livewire::test(TeacherPanel::class)
        ->assertSee('Şifre Talepleri')
        ->set('tab', 'passwords')
        ->assertSeeLivewire(PasswordRequests::class);
});

it('resets the password with a valid code', function () {
    $code = issueCodeFor($this->student, $this->teacher);

    Livewire::test(ResetPasswordWithCode::class)
        ->set('studentNo', '202401001')
        ->set('code', substr($code, 0, 3).' '.substr($code, 3))
        ->set('password', 'new-password')
        ->set('password_confirmation', 'new-password')
        ->call('resetPassword')
        ->assertHasNoErrors()
        ->assertRedirect(route('login'));

    expect(Hash::check('new-password', $this->student->fresh()->password))->toBeTrue()
        ->and(PasswordResetCode::sole()->wasUsedByStudent())->toBeTrue();

    $this->post(route('login.store'), ['student_no' => '202401001', 'password' => 'new-password'])
        ->assertRedirect(route('dashboard', absolute: false));
});

it('does not accept a code twice', function () {
    $code = issueCodeFor($this->student, $this->teacher);

    foreach (['first-password', 'second-password'] as $index => $password) {
        $component = Livewire::test(ResetPasswordWithCode::class)
            ->set(['studentNo' => '202401001', 'code' => $code, 'password' => $password, 'password_confirmation' => $password])
            ->call('resetPassword');
    }

    $component->assertHasErrors('code');
    expect(Hash::check('first-password', $this->student->fresh()->password))->toBeTrue();
});

it('rejects wrong, expired, replaced and other students\' codes', function () {
    $other = User::factory()->create(['student_no' => '202401002']);
    $otherCode = issueCodeFor($other, $this->teacher);
    $oldCode = issueCodeFor($this->student, $this->teacher);
    $code = issueCodeFor($this->student, $this->teacher);

    $attempt = fn (string $tryCode) => Livewire::test(ResetPasswordWithCode::class)
        ->set(['studentNo' => '202401001', 'code' => $tryCode, 'password' => 'new-password', 'password_confirmation' => 'new-password'])
        ->call('resetPassword');

    $attempt($otherCode)->assertHasErrors('code');
    $attempt($oldCode)->assertHasErrors('code');

    $this->travel(PasswordResetCode::VALID_FOR_HOURS + 1)->hours();
    $attempt($code)->assertHasErrors('code');

    expect(Hash::check('new-password', $this->student->fresh()->password))->toBeFalse();
});

it('locks the code after too many wrong attempts', function () {
    $code = issueCodeFor($this->student, $this->teacher);
    $wrongCode = $code === '111111' ? '222222' : '111111';

    foreach (range(1, PasswordResetCode::MAX_FAILED_ATTEMPTS) as $attempt) {
        RateLimiter::clear('password-code:202401001|127.0.0.1');
        Livewire::test(ResetPasswordWithCode::class)
            ->set(['studentNo' => '202401001', 'code' => $wrongCode, 'password' => 'new-password', 'password_confirmation' => 'new-password'])
            ->call('resetPassword');
    }

    RateLimiter::clear('password-code:202401001|127.0.0.1');
    Livewire::test(ResetPasswordWithCode::class)
        ->set(['studentNo' => '202401001', 'code' => $code, 'password' => 'new-password', 'password_confirmation' => 'new-password'])
        ->call('resetPassword')
        ->assertHasErrors('code');

    expect(PasswordResetCode::usable()->count())->toBe(0);
});

it('requires a confirmed password of at least eight characters', function () {
    $code = issueCodeFor($this->student, $this->teacher);

    Livewire::test(ResetPasswordWithCode::class)
        ->set(['studentNo' => '202401001', 'code' => $code, 'password' => 'short', 'password_confirmation' => 'other'])
        ->call('resetPassword')
        ->assertHasErrors('password');
});

it('keeps the code encrypted and shows it to teachers only after a click', function () {
    $code = issueCodeFor($this->student, $this->teacher);
    $resetCode = PasswordResetCode::sole();
    $this->actingAs($this->teacher);

    expect(\Illuminate\Support\Facades\DB::table('password_reset_codes')->value('code'))->not->toContain($code);

    $component = Livewire::test(PasswordRequests::class)
        ->assertSee('••••••')
        ->assertDontSee($code)
        ->call('toggleCode', $resetCode->id)
        ->assertSee($code)
        ->call('toggleCode', $resetCode->id)
        ->assertDontSee($code);
});

it('still shows closed and used codes for 24 hours', function () {
    $oldCode = issueCodeFor($this->student, $this->teacher);
    issueCodeFor($this->student, $this->teacher);
    $closed = PasswordResetCode::oldest('id')->first();
    $this->actingAs($this->teacher);

    Livewire::test(PasswordRequests::class)
        ->assertSee('Kapandı')
        ->call('toggleCode', $closed->id)
        ->assertSee($oldCode);
});

it('hides and prunes codes older than 24 hours but keeps pending requests', function () {
    issueCodeFor($this->student, $this->teacher);
    $pending = User::factory()->create()->passwordResetCodes()->create();

    $this->travel(PasswordResetCode::KEEP_FOR_HOURS + 1)->hours();
    $this->actingAs($this->teacher);

    expect(Livewire::test(PasswordRequests::class)->instance()->recentCodes)->toBeEmpty();

    $this->artisan('model:prune', ['--model' => [PasswordResetCode::class]])->assertSuccessful();

    expect(PasswordResetCode::pluck('id')->all())->toBe([$pending->id]);
});

it('schedules the pruning every hour (at :17, away from midnight)', function () {
    $events = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())
        ->filter(fn ($event) => str_contains($event->command, 'model:prune'));

    expect($events)->toHaveCount(1)
        ->and($events->first()->expression)->toBe('17 * * * *');
});

it('explains codes issued before codes were kept and offers a new one', function () {
    issueCodeFor($this->student, $this->teacher);
    $resetCode = PasswordResetCode::sole();
    \Illuminate\Support\Facades\DB::table('password_reset_codes')->update(['code' => null]);
    $this->actingAs($this->teacher);

    $component = Livewire::test(PasswordRequests::class)
        ->call('toggleCode', $resetCode->id)
        ->assertSee('gösterilemiyor')
        ->call('reissue', $resetCode->id);

    expect($component->get('issuedCode.code'))->toMatch('/^\d{6}$/')
        ->and(PasswordResetCode::usable()->sole()->code)->toBe($component->get('issuedCode.code'));
});
