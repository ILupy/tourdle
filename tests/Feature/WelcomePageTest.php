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
    $this->get(route('login'))->assertSee('images/tordi-icon-64.png');
});

it('shows the floating shells, points and streak bubbles on the demo board', function () {
    $this->get(route('home'))
        ->assertSee('+80 🐚')
        ->assertSee('Puan')
        ->assertSee('5 gün seri!')
        ->assertSee('animate-float');
});
