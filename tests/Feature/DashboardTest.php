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
        ->assertSee('images/wordmark-light.webp')
        ->assertSee('href="'.route('dashboard').'"', false)
        ->assertDontSee('images/logo-light.png');
});

test('phones get a bottom tab bar to play, the word book, the market and the leaderboard', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('market'))
        ->assertOk()
        ->assertSee('data-bottom-nav', false)
        ->assertSeeInOrder(['Oyna', 'Defter', 'Market', 'Sıralama'])
        ->assertSee('href="'.route('dashboard', ['siralama' => 1]).'"', false);

    // On the game page the leaderboard opens in place, also when arriving from another tab.
    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee("\$flux.modal('leaderboard-modal').show()", false)
        ->assertSee("has('siralama')", false);
});

test('pages slide in softly when moving between them', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('market'))->assertOk()->assertSee('data-page-content', false);

    expect(file_get_contents(resource_path('css/app.css')))->toContain('@keyframes page-enter')
        ->and(file_get_contents(resource_path('js/app.js')))->toContain("content.classList.add('page-enter')");
});
