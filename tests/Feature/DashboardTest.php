<?php

use App\Enums\Character;
use App\Models\User;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('the sidebar shows the player\'s own character and links to the game', function () {
    $this->actingAs(User::factory()->create(['selected_character' => Character::Penguin]));

    $this->get(route('help'))
        ->assertOk()
        ->assertSee('data-character="penguin"', false)
        ->assertSee('images/wordmark-light.png')
        ->assertSee('href="'.route('dashboard').'"', false)
        ->assertDontSee('images/logo-light.png');
});
