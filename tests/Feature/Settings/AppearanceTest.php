<?php

use App\Enums\WordCategory;
use App\Livewire\TourdleGame;
use App\Models\User;
use App\Models\Word;
use Livewire\Livewire;

it('offers a colour blind mode that is kept on the device', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('appearance.edit'))
        ->assertOk()
        ->assertSee('Renk körü modu')
        ->assertSee('data-colorblind-setting', false)
        ->assertSee("localStorage.getItem('tourdle.colorblind')", false);

    $css = file_get_contents(resource_path('css/app.css'));

    expect($css)->toContain('.colorblind [data-tile="correct"]')
        ->toContain('.colorblind [data-tile="present"]');
});

it('marks the game tiles, keys and result grid so colour blind mode can recolour them', function () {
    $this->actingAs(User::factory()->create());
    Word::factory()->today()->create(['word' => 'PIZZA', 'category' => WordCategory::Gastronomy]);

    $component = Livewire::test(TourdleGame::class)->set('currentGuess', 'PASTA')->call('submitGuess');

    // PASTA vs PIZZA: P and the last A are right, on the tiles and on the keys.
    expect(substr_count($component->html(), 'data-tile="correct"'))->toBe(4);

    $this->travel(5)->seconds();
    $html = $component->set('currentGuess', 'PIZZA')->call('submitGuess')->html();

    // 7 right tiles on the board and the same 7 squares in the result card (the keyboard is gone).
    expect(substr_count($html, 'data-tile="correct"'))->toBe(14)
        ->and($html)->toContain('window.tourdleShareText(')
        ->and(file_get_contents(resource_path('js/app.js')))->toContain("replaceAll('🟩', '🟧')");
});
