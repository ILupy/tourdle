<?php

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

it('only shows pixel art at whole multiples of 32', function () {
    $this->blade('<x-tourdle.pixel-icon name="shell" :size="64" />')
        ->assertSee('width="64"', false)
        ->assertSee('images/pixel/icons/shell@2x.png', false)
        ->assertSee('shell@4x.png', false)
        ->assertSee('pixel-art', false);

    expect(fn () => $this->blade('<x-tourdle.pixel-icon name="shell" :size="48" />'))
        ->toThrow(ViewException::class, "32'nin tam katı");
});

it('uses tordi for the favicons', function () {
    expect(public_path('favicon.svg'))->toBeFile()
        ->and(getimagesize(public_path('favicon-32.png'))[0])->toBe(32)
        ->and(getimagesize(public_path('apple-touch-icon.png'))[0])->toBe(180);
});
