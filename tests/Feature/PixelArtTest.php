<?php

use App\Enums\Character;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Process;
use Illuminate\View\ViewException;

it('validates every 32x32 pixel art source', function () {
    $result = Process::path(base_path())->run(['node', 'resources/pixel/build.mjs', '--check']);

    expect($result->successful())->toBeTrue($result->errorOutput())
        ->and($result->output())->not->toContain('✗')
        ->and($result->output())->not->toContain('uyarı');
});

it('builds a png, the integer upscales, a dark twin and an svg for every source', function () {
    $sources = glob(resource_path('pixel/*/*.txt'));

    expect($sources)->not->toBeEmpty();

    foreach ($sources as $source) {
        $asset = basename(dirname($source)).'/'.basename($source, '.txt');

        expect(getimagesize(public_path("images/pixel/{$asset}.png"))[0])->toBe(32);

        foreach ([2, 3, 4, 6, 8] as $scale) {
            expect(getimagesize(public_path("images/pixel/{$asset}@{$scale}x.png"))[0])->toBe(32 * $scale);
            expect(public_path("images/pixel/{$asset}.dark@{$scale}x.png"))->toBeFile();
        }

        expect(public_path("images/pixel/{$asset}.svg"))->toBeFile();
    }
});

it('only shows pixel art at 16px or whole multiples of 32', function () {
    $this->blade('<x-tourdle.pixel-icon name="shell" :size="64" />')
        ->assertSee('width="64"', false)
        ->assertSee('images/pixel/icons/shell@2x.png', false)
        ->assertSee('shell@4x.png', false)
        ->assertSee('pixel-art', false);

    $this->blade('<x-tourdle.pixel-icon name="shell" />')
        ->assertSee('width="16"', false)
        ->assertSee('pixel-art-half', false)
        ->assertSee('images/pixel/icons/shell.png', false);

    $this->blade('<x-tourdle.pixel-icon name="shell" :inline="false" />')->assertSee('width="32"', false);

    expect(fn () => $this->blade('<x-tourdle.pixel-icon name="shell" :size="48" />'))
        ->toThrow(ViewException::class, "32'nin tam katı");
    expect(fn () => $this->blade('<x-tourdle.pixel-icon name="shell" :size="24" />'))->toThrow(ViewException::class);
});

it('uses tordi for the favicons', function () {
    expect(public_path('favicon.svg'))->toBeFile()
        ->and(getimagesize(public_path('favicon-32.png'))[0])->toBe(32)
        ->and(getimagesize(public_path('apple-touch-icon.png'))[0])->toBe(180);

    // favicon.ico is what browsers fetch on their own: Tordi, not the Laravel logo.
    $ico = file_get_contents(public_path('favicon.ico'));
    expect(substr($ico, 0, 4))->toBe("\x00\x00\x01\x00")
        ->and(str_contains($ico, file_get_contents(public_path('favicon-32.png'))))->toBeTrue();
});

it('uses no emoji in the pages, only pixel art (the shared result grid stays plain text)', function () {
    $emoji = '/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B50}\x{231A}-\x{23FF}]/u';

    $files = collect(new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('views'))))
        ->filter(fn (SplFileInfo $file): bool => str_ends_with($file->getFilename(), '.blade.php'))
        ->merge(glob(app_path('{Livewire,Enums,Actions}/*.php'), GLOB_BRACE));

    foreach ($files as $file) {
        $contents = preg_replace('/LetterStatus::\w+->value => \'[^\']+\'/u', '', file_get_contents((string) $file));

        expect(preg_match($emoji, $contents))->toBe(0, "Emoji found in {$file}");
    }
});

it('keeps the pages on one colour scale', function () {
    $offScale = '/\b(?:bg|text|ring|border|from|via|to|shadow|decoration)-(?:violet|purple|indigo|sky|cyan|teal|fuchsia|pink|orange|rose|lime|green|stone|slate|neutral|gray)-\d{2,3}\b/';

    $files = collect(new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('views'))))
        ->filter(fn (SplFileInfo $file): bool => str_ends_with($file->getFilename(), '.blade.php'));

    // Word categories and character rarities keep their own colours on purpose (app/Enums).
    foreach ($files as $file) {
        expect(preg_match($offScale, file_get_contents((string) $file)))->toBe(0, "Off-scale colour in {$file}");
    }
});

it('puts the leaderboard crown on every character\'s head on the pixel grid', function () {
    foreach (Character::cases() as $character) {
        if ($character === Character::Poseidon) {
            expect($character->crownOffset(96))->toBeNull('Poseidon wears his own crown');

            continue;
        }

        ['x' => $x, 'y' => $y] = $character->crownOffset(96);

        // Whole grid steps at 3x, and the crown's bottom row (9) lands inside the sprite.
        expect($x % 3)->toBe(0)->and($y % 3)->toBe(0)
            ->and(9 + intdiv($y, 3))->toBeGreaterThanOrEqual(0)->toBeLessThan(32)
            ->and(abs($x))->toBeLessThanOrEqual(48);
    }
});

it('keeps images from being dragged, selected or saved with a long press', function () {
    $html = Blade::render('<x-tourdle.pixel-icon name="star" />');

    expect(substr_count($html, 'draggable="false"'))->toBe(substr_count($html, '<img'))
        ->and(file_get_contents(resource_path('css/app.css')))->toContain('-webkit-touch-callout: none')
        ->and(file_get_contents(resource_path('js/app.js')))->toContain("['contextmenu', 'dragstart']");
});
