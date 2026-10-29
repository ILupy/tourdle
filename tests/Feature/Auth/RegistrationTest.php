<?php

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
