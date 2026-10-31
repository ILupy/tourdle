<?php

/*
 * Makes the small WebP copies the pages show from the big PNG originals in
 * public/images (the PNGs stay for link previews and app icons).
 * Run: composer images
 */

$targets = [
    // Tordi is shown at most 224 px tall (h-56): 480 px covers 2x screens.
    'tordi-800.png' => ['tordi.webp', 480],
    // The wordmark is at most 64 px tall (h-16): 160 px covers 2.5x screens.
    'wordmark-light.png' => ['wordmark-light.webp', 160],
    'wordmark-dark.png' => ['wordmark-dark.webp', 160],
];

$directory = dirname(__DIR__, 2).'/public/images';

foreach ($targets as $source => [$target, $height]) {
    $image = imagecreatefrompng("{$directory}/{$source}");
    $width = (int) round(imagesx($image) * $height / imagesy($image));

    $resized = imagecreatetruecolor($width, $height);
    imagealphablending($resized, false);
    imagesavealpha($resized, true);
    imagefill($resized, 0, 0, imagecolorallocatealpha($resized, 0, 0, 0, 127));
    imagecopyresampled($resized, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));

    imagewebp($resized, "{$directory}/{$target}", 90);

    printf("%s -> %s (%dx%d, %d KB)\n", $source, $target, $width, $height, filesize("{$directory}/{$target}") / 1024);
}
