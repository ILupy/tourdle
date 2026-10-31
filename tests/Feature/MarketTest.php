<?php

use App\Actions\BuyCharacter;
use App\Enums\Character;
use App\Livewire\Leaderboard;
use App\Livewire\Market;
use App\Livewire\TourdleGame;
use App\Models\CharacterPurchase;
use App\Models\User;
use App\Models\Word;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create(['total_shells' => 300, 'total_points' => 300]);
    $this->actingAs($this->user);
});

it('ships a 32x32 pixel art image for every character', function (Character $character) {
    $path = public_path('images/pixel/'.$character->pixelPath().'.png');

    expect($path)->toBeFile()
        ->and(base_path("resources/pixel/{$character->pixelPath()}.txt"))->toBeFile();

    [$width, $height] = getimagesize($path);
    expect($width)->toBe(Character::GRID_SIZE)
        ->and($height)->toBe(Character::GRID_SIZE)
        ->and(getimagesize(public_path('images/pixel/'.$character->pixelPath().'@4x.png'))[0])->toBe(128);

    $this->blade('<x-tourdle.pixel-avatar :character="$character" :size="96" />', ['character' => $character])
        ->assertSee('data-character="'.$character->value.'"', false)
        ->assertSee("images/pixel/characters/{$character->value}@3x.png", false)
        ->assertSee('width="96"', false);
})->with(Character::cases());

it('gives every new player tordi for free', function () {
    $player = User::factory()->create();

    expect($player->character())->toBe(Character::Tordi)
        ->and($player->owns(Character::Tordi))->toBeTrue()
        ->and($player->owns(Character::Chef))->toBeFalse();
});

it('is in the navigation and lists all characters with prices', function () {
    $this->get(route('dashboard'))->assertSee(route('market'));

    $component = Livewire::test(Market::class)->assertSeeHtml('data-pixel-icon="shell"')->assertSee('300');

    foreach (Character::cases() as $character) {
        $component->assertSee($character->label());
    }
});

it('buys a character with shells but keeps the points', function () {
    Livewire::test(Market::class)
        ->call('buy', Character::Chef->value)
        ->assertHasNoErrors()
        ->assertDispatched('character-changed');

    $this->user->refresh();
    expect($this->user->total_shells)->toBe(300 - Character::Chef->price())
        ->and($this->user->total_points)->toBe(300)
        ->and($this->user->character())->toBe(Character::Chef)
        ->and($this->user->owns(Character::Chef))->toBeTrue()
        ->and(CharacterPurchase::sole()->price)->toBe(Character::Chef->price());
});

it('does not sell characters the player can not afford or already owns', function () {
    Livewire::test(Market::class)
        ->call('buy', Character::TrojanHorse->value)
        ->assertHasErrors('character');

    Livewire::test(Market::class)->call('buy', Character::Cat->value);
    Livewire::test(Market::class)
        ->call('buy', Character::Cat->value)
        ->assertHasErrors('character');

    expect($this->user->fresh()->total_shells)->toBe(300 - Character::Cat->price())
        ->and(CharacterPurchase::count())->toBe(1);
});

it('lets players switch between owned characters only', function () {
    app(BuyCharacter::class)->handle($this->user, Character::Seagull);

    Livewire::test(Market::class)->call('wear', Character::Tordi->value);
    expect($this->user->fresh()->character())->toBe(Character::Tordi);

    Livewire::test(Market::class)->call('wear', Character::Seagull->value);
    expect($this->user->fresh()->character())->toBe(Character::Seagull);

    Livewire::test(Market::class)->call('wear', Character::Pilot->value)->assertForbidden();
    expect($this->user->fresh()->character())->toBe(Character::Seagull);
});

it('earns the same amount of shells and points when playing', function () {
    $player = User::factory()->create();
    $this->actingAs($player);
    Word::factory()->today()->create(['word' => 'HOTEL']);

    Livewire::test(TourdleGame::class)->set('currentGuess', 'HOTEL')->call('submitGuess');

    $player->refresh();
    expect($player->total_shells)->toBe(100)->and($player->total_points)->toBe(100);
});

it('ranks the leaderboard by points and shows the characters', function () {
    $rich = User::factory()->create(['name_surname' => 'Harcamayan', 'total_shells' => 500, 'total_points' => 500]);
    $spender = User::factory()->create(['name_surname' => 'Harcayan', 'total_shells' => 0, 'total_points' => 900, 'selected_character' => Character::TrojanHorse]);

    $component = Livewire::test(Leaderboard::class, ['isOpen' => true])
        ->assertSeeHtml('data-pixel-icon="crown-hat"')
        ->assertSeeHtml('data-character="trojan-horse"');

    // The crown is drawn on the same grid as the character and sits on its head.
    $crown = Character::TrojanHorse->crownOffset(96);
    $component->assertSeeHtml("translate({$crown['x']}px, {$crown['y']}px)");
    expect($crown['x'] % 3)->toBe(0)->and($crown['y'] % 3)->toBe(0);

    expect($component->instance()->topUsers->pluck('name_surname')->take(2)->all())->toBe(['Harcayan', 'Harcamayan']);
});

it('adds and removes demo students for a lively leaderboard', function () {
    $this->artisan('tourdle:demo-students')->assertSuccessful();
    $this->artisan('tourdle:demo-students')->assertSuccessful();

    $demo = User::where('student_no', 'like', '9900%')->orderByDesc('total_points')->get();

    expect($demo)->toHaveCount(14)
        ->and($demo->first()->character())->toBe(Character::Achilles)
        ->and($demo->first()->owns(Character::Achilles))->toBeTrue()
        ->and($demo->every(fn (User $user) => $user->total_shells >= 0))->toBeTrue();

    $this->artisan('tourdle:demo-students', ['--remove' => true])->assertSuccessful();

    expect(User::where('student_no', 'like', '9900%')->count())->toBe(0)
        ->and($this->user->fresh())->not->toBeNull();
});

it('offers characters of every rarity, sorted by price', function () {
    $prices = array_map(fn (Character $character) => $character->price(), Character::cases());

    expect(Character::cases())->toHaveCount(26)
        ->and($prices)->toBe(collect($prices)->sort()->values()->all())
        ->and(collect(Character::cases())->map->rarity()->unique()->values()->all())->toBe(['Sıradan', 'Nadir', 'Epik', 'Efsanevi']);
});

it('sells the penguin as a common character', function () {
    expect(Character::Penguin->rarity())->toBe('Sıradan')
        ->and(Character::Penguin->price())->toBe(90)
        ->and(Character::Penguin->label())->toBe('Penguen');

    Livewire::test(Market::class)
        ->assertSee('Penguen')
        ->call('buy', Character::Penguin->value)
        ->assertHasNoErrors();

    expect($this->user->fresh()->character())->toBe(Character::Penguin);
});

it('tells a funny story for every character', function (Character $character) {
    expect($character->description())->not->toBeEmpty()
        ->and($character->label())->not->toBeEmpty();
})->with(Character::cases());

it('keeps the characters players already own', function () {
    foreach (['tordi', 'cat', 'seagull', 'penguin', 'dolphin', 'tourist', 'waiter', 'housekeeper', 'guide', 'chef', 'bellboy', 'receptionist', 'pilot', 'captain', 'owl', 'trojan-horse', 'achilles'] as $value) {
        expect(Character::tryFrom($value))->not->toBeNull();
    }
});
