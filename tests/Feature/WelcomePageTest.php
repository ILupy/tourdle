<?php

use App\Models\User;

it('shows the tourdle landing page to guests', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('turizm kelimesi')
        ->assertSee('images/tordi-800.png')
        ->assertSee(route('login'))
        ->assertSee(route('register'))
        ->assertDontSee('Laravel');
});

it('sends signed in players straight to the game', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('home'))
        ->assertRedirect(route('dashboard'));
});

it('shows the branded login and register screens', function () {
    $this->get(route('login'))->assertOk()->assertSee('Tekrar hoş geldin')->assertSee('images/tordi-800.png');
    $this->get(route('register'))->assertOk()->assertSee('Yolculuğa başla')->assertSee('Bölümün ve Sınıfın');
});

it('uses tordi as the browser icon', function () {
    $this->get(route('login'))
        ->assertSee('favicon.svg')
        ->assertSee('favicon-32.png')
        ->assertSee('apple-touch-icon.png');
});

it('shows the floating shells, points and streak bubbles on the demo board', function () {
    $this->get(route('home'))
        ->assertSee('+80')
        ->assertSee('images/pixel/icons/shell')
        ->assertSee('Puan')
        ->assertSee('5 gün seri!')
        ->assertSee('animate-float');
});

it('ships every pixel icon the views use', function () {
    $usedIcons = collect(glob(resource_path('views/**/*.blade.php')) ?: [])
        ->merge(glob(resource_path('views/*/*/*.blade.php')) ?: [])
        ->merge(glob(resource_path('views/*.blade.php')) ?: [])
        ->flatMap(function (string $path): array {
            preg_match_all('/pixel-icon name="([a-z-]+)"|\[\'([a-z]+)\', \'/', file_get_contents($path), $matches);

            return array_filter($matches[1]);
        })
        ->unique();

    expect($usedIcons)->not->toBeEmpty();

    foreach ($usedIcons as $icon) {
        expect(public_path($icon === 'tordi' ? 'images/pixel/characters/tordi.png' : "images/pixel/icons/{$icon}.png"))->toBeFile();
    }
});

it('has the page loader on public and app pages', function () {
    $this->get(route('home'))->assertSee('data-page-loader', false)->assertSee('loader-3d', false);

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertSee('data-page-loader', false);
});
