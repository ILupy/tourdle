<?php

use App\Enums\Department;
use App\Livewire\Settings\Profile;
use App\Models\User;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

test('profile page is displayed', function () {
    $this->actingAs($user = User::factory()->create());

    $this->get('/settings/profile')->assertOk();
});

test('profile information can be updated', function () {
    $user = User::factory()->create(['department' => Department::TourismAndHotelManagementFirstYear]);

    $this->actingAs($user);

    $response = Livewire::test(Profile::class)
        ->set('name_surname', 'Test User')
        ->set('department', Department::TraditionalHandicraftsSecondYear->value)
        ->call('updateProfileInformation');

    $response->assertHasNoErrors();

    $user->refresh();

    expect($user->name_surname)->toEqual('Test User');
    expect($user->department)->toBe(Department::TraditionalHandicraftsSecondYear);
});

test('student number can not be changed from the profile page', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test(Profile::class)->set('student_no', '999999999');
})->throws(CannotUpdateLockedPropertyException::class);

test('user can delete their account', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Livewire::test('settings.delete-user-form')
        ->set('password', 'password')
        ->call('deleteUser');

    $response
        ->assertHasNoErrors()
        ->assertRedirect('/');

    expect($user->fresh())->toBeNull();
    expect(auth()->check())->toBeFalse();
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Livewire::test('settings.delete-user-form')
        ->set('password', 'wrong-password')
        ->call('deleteUser');

    $response->assertHasErrors(['password']);

    expect($user->fresh())->not->toBeNull();
});

test('users without a department can open the profile page and choose one', function () {
    $user = User::factory()->create(['department' => null]);

    $this->actingAs($user)->get('/settings/profile')->assertOk();

    Livewire::test(Profile::class)
        ->assertSet('department', '')
        ->set('department', Department::BankingAndInsuranceFirstYear->value)
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    expect($user->refresh()->department)->toBe(Department::BankingAndInsuranceFirstYear);
});

test('the old faculty departments are rejected', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(Profile::class)
        ->set('department', 'Turizm Rehberliği')
        ->call('updateProfileInformation')
        ->assertHasErrors('department');
});
