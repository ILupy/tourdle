@props(['path', 'size' => 64, 'alt' => ''])

{{--
    Tek pixel art bileşeni (kaynaklar: resources/pixel, üretim: npm run build:pixel).
    32x32 asset yalnızca tam sayı katında gösterilir (32, 64, 96, 128, 192, 256); srcset yüksek
    yoğunluklu ekranlar için hazır büyütülmüş PNG verir. Koyu temada açık kenarlı (.dark) varyant gösterilir.
--}}
@php
    $scale = intdiv((int) $size, 32);
    throw_unless($size % 32 === 0 && in_array($scale, [1, 2, 3, 4, 6, 8], true), \InvalidArgumentException::class, "Pixel art boyutu 32'nin tam katı olmalı: {$size}");

    $file = fn (string $variant, int $factor): string => 'images/pixel/'.$path.$variant.($factor === 1 ? '' : "@{$factor}x").'.png';
    $url = fn (string $variant, int $factor): string => asset($file($variant, $factor)).'?v='.(@filemtime(public_path($file($variant, $factor))) ?: 0);
    $srcset = fn (string $variant): string => in_array($scale * 2, [2, 4, 6, 8], true) ? $url($variant, $scale).' 1x, '.$url($variant, $scale * 2).' 2x' : $url($variant, $scale).' 1x';
@endphp

<img
    src="{{ $url('', $scale) }}"
    srcset="{{ $srcset('') }}"
    width="{{ $size }}"
    height="{{ $size }}"
    alt="{{ $alt }}"
    @if ($alt === '') aria-hidden="true" @endif
    decoding="async"
    data-pixel-art="{{ $path }}"
    {{ $attributes->class('pixel-art inline-block shrink-0 dark:hidden') }}
><img
    src="{{ $url('.dark', $scale) }}"
    srcset="{{ $srcset('.dark') }}"
    width="{{ $size }}"
    height="{{ $size }}"
    alt=""
    aria-hidden="true"
    decoding="async"
    {{ $attributes->class('pixel-art hidden shrink-0 dark:inline-block') }}
>
