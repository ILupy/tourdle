<?php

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

test('the sidebar shows tordi as the logo and links to the game', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('word-book'))
        ->assertOk()
        ->assertSee('images/tordi-800.png')
        ->assertSee('href="'.route('dashboard').'"', false)
        ->assertDontSee('images/logo-light.png');
});
