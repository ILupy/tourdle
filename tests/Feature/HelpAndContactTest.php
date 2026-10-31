<?php

use App\Livewire\TourdleGame;
use App\Models\GameLog;
use App\Models\User;

it('has a help page in the navigation', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('dashboard'))->assertSee(route('help'))->assertSee('Yardım &amp; İletişim', false);

    $this->get(route('help'))
        ->assertOk()
        ->assertSee('Oyunun amacı')
        ->assertSee('Nasıl oynanır?')
        ->assertSee('Sık sorulan sorular')
        ->assertSee('+'.TourdleGame::SHELLS_BY_ATTEMPT[1])
        ->assertSee('+'.GameLog::SENTENCE_BONUS_SHELLS);
});

it('is only for signed in players', function () {
    $this->get(route('help'))->assertRedirect(route('login'));
});

it('shows the contact panel with the support address on the help page', function () {
    $this->actingAs(User::factory()->create(['name_surname' => 'Ayşe Yılmaz', 'student_no' => '202401001']));

    $this->get(route('help'))
        ->assertSee('data-contact-email="sametkahramanbusiness@gmail.com"', false)
        ->assertSee('Gmail ile gönder')
        ->assertSee('Şifre sıfırlama')
        ->assertSee('Ayşe Yılmaz')
        ->assertSee('202401001');
});

it('shows the contact panel on the landing and forgotten password pages', function () {
    $this->get(route('home'))
        ->assertSee('id="iletisim"', false)
        ->assertSee('sametkahramanbusiness@gmail.com');

    $this->get(route('password.request'))
        ->assertSee('Bize e-posta at')
        ->assertSee('sametkahramanbusiness@gmail.com');
});

it('reads the support address from the config', function () {
    config(['tourdle.contact_email' => 'destek@tourdle.com.tr']);

    $this->get(route('home'))->assertSee('destek@tourdle.com.tr')->assertDontSee('sametkahramanbusiness@gmail.com');
});

it('can be added to the home screen like an app', function () {
    $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);

    expect($manifest)->toMatchArray(['short_name' => 'Tourdle', 'display' => 'standalone', 'start_url' => '/dashboard']);

    foreach ($manifest['icons'] as $icon) {
        [$width, $height] = getimagesize(public_path(ltrim($icon['src'], '/')));
        expect("{$width}x{$height}")->toBe($icon['sizes']);
    }

    $this->actingAs(User::factory()->create());

    $this->get(route('help'))
        ->assertOk()
        ->assertSee('rel="manifest"', false)
        ->assertSee('apple-mobile-web-app-capable', false)
        ->assertSee('data-install-app', false)
        ->assertSee('Ana Ekrana Ekle');
});
