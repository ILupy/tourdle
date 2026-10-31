<?php

it('shows text right away while the font loads (font-display: swap)', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('fonts.bunny.net/css?family=instrument-sans:400,500,600&display=swap', false);
});

it('lets apache cache hashed build files for a year and compress text', function () {
    $htaccess = file_get_contents(public_path('.htaccess'));

    expect($htaccess)->toContain('public, max-age=31536000, immutable')
        ->toContain('<IfModule mod_deflate.c>')
        ->toContain('ExpiresByType image/png "access plus 30 days"')
        // Laravel's front controller rules stay first and untouched.
        ->toContain('RewriteRule ^ index.php [L]');

    // The cache rule only matches Vite's hashed file names, never the HTML pages.
    $pattern = '/^.+-[A-Za-z0-9_-]{8,}\.(js|css|woff2?)$/';
    expect(preg_match($pattern, 'app-CJNOtyT-.js'))->toBe(1)
        ->and(preg_match($pattern, 'index.php'))->toBe(0)
        ->and(preg_match($pattern, 'app.js'))->toBe(0);
});

it('shows small webp copies of tordi and the wordmark instead of the big pngs', function (string $webp, int $height, string $png) {
    [$width, $actualHeight, $type] = getimagesize(public_path("images/{$webp}"));

    expect($type)->toBe(IMAGETYPE_WEBP)
        ->and($actualHeight)->toBe($height)
        ->and(filesize(public_path("images/{$webp}")))->toBeLessThan(intdiv(filesize(public_path("images/{$png}")), 5));
})->with([
    ['tordi.webp', 480, 'tordi-800.png'],
    ['wordmark-light.webp', 160, 'wordmark-light.png'],
    ['wordmark-dark.webp', 160, 'wordmark-dark.png'],
]);

it('keeps the png only for link previews', function () {
    $views = collect(glob(resource_path('views/**/*.blade.php')) ?: [])
        ->merge(glob(resource_path('views/*/*/*.blade.php')) ?: [])
        ->reject(fn (string $file): bool => str_ends_with($file, 'partials/head.blade.php'));

    foreach ($views as $file) {
        expect(file_get_contents($file))->not->toContain('tordi-800.png')->not->toMatch('/wordmark-(light|dark)\.png/');
    }

    $this->get(route('login'))->assertSee('og:image" content="'.asset('images/tordi-800.png'), false);
});
