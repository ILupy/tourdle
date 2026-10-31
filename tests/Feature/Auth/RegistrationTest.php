<?php

use App\Actions\Fortify\CreateNewUser;
use App\Enums\Department;
use App\Models\User;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('new users can register', function () {
    $response = $this->post(route('register.store'), [
        'name_surname' => 'Ahmet Yılmaz',
        'student_no' => '202401001',
        'department' => Department::BusinessManagementFirstYear->value,
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();
});

test('users must choose a valid department', function () {
    $response = $this->post(route('register.store'), [
        'name_surname' => 'Ahmet Yılmaz',
        'student_no' => '202401001',
        'department' => 'Bilgisayar Mühendisliği',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertSessionHasErrors('department');
    expect(User::count())->toBe(0);
});

test('registrations from one network are rate limited', function () {
    $register = fn (int $index) => $this->post(route('register.store'), [
        'name_surname' => "Öğrenci {$index}",
        'student_no' => (string) (202400000 + $index),
        'department' => Department::BusinessManagementFirstYear->value,
        'password' => 'password1',
        'password_confirmation' => 'password1',
    ]);

    foreach (range(1, CreateNewUser::MAX_ACCOUNTS_PER_IP) as $index) {
        $register($index);
        auth()->logout();
    }

    expect(User::count())->toBe(CreateNewUser::MAX_ACCOUNTS_PER_IP);

    $register(999)->assertSessionHasErrors('student_no');

    expect(User::count())->toBe(CreateNewUser::MAX_ACCOUNTS_PER_IP);
});

test('failed registration attempts are rate limited too', function () {
    foreach (range(1, CreateNewUser::MAX_ATTEMPTS_PER_IP) as $index) {
        $this->post(route('register.store'), ['name_surname' => 'X', 'student_no' => 'abc'])->assertSessionHasErrors();
    }

    $this->post(route('register.store'), [
        'name_surname' => 'Ahmet Yılmaz',
        'student_no' => '202401001',
        'department' => Department::BusinessManagementFirstYear->value,
        'password' => 'password1',
        'password_confirmation' => 'password1',
    ])->assertSessionHasErrors(['student_no' => 'Bu ağdan çok fazla kayıt yapıldı. Lütfen 10 dakika sonra tekrar dene.']);

    expect(User::count())->toBe(0);
});

test('bots filling the hidden honeypot field are rejected', function () {
    $this->post(route('register.store'), [
        'name_surname' => 'Spam Bot',
        'student_no' => '202401001',
        'department' => Department::BusinessManagementFirstYear->value,
        'password' => 'password1',
        'password_confirmation' => 'password1',
        CreateNewUser::HONEYPOT_FIELD => 'http://spam.example',
    ])->assertSessionHasErrors('student_no');

    expect(User::count())->toBe(0);
    $this->get(route('register'))->assertSee('name="website"', false);
});
