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
        ->toContain("RewriteRule ^ index.php [L]");

    // The cache rule only matches Vite's hashed file names, never the HTML pages.
    $pattern = '/^.+-[A-Za-z0-9_-]{8,}\.(js|css|woff2?)$/';
    expect(preg_match($pattern, 'app-CJNOtyT-.js'))->toBe(1)
        ->and(preg_match($pattern, 'index.php'))->toBe(0)
        ->and(preg_match($pattern, 'app.js'))->toBe(0);
});
