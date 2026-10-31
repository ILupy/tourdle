@props(['path', 'size' => 64, 'alt' => ''])

{{--
    Tek pixel art bileşeni (kaynaklar: resources/pixel, üretim: npm run build:pixel).
    32x32 asset tam sayı katında (32, 64, 96, 128, 192, 256) ya da küçük ikonlarda 16px gösterilir; srcset yüksek
    yoğunluklu ekranlar için hazır büyütülmüş PNG verir. Koyu temada açık kenarlı (.dark) varyant gösterilir.
--}}
@php
    $half = (int) $size === 16;
    $scale = $half ? 1 : intdiv((int) $size, 32);
    throw_unless($half || ($size % 32 === 0 && in_array($scale, [1, 2, 3, 4, 6, 8], true)), \InvalidArgumentException::class, "Pixel art boyutu 16 ya da 32'nin tam katı olmalı: {$size}");

    $file = fn (string $variant, int $factor): string => 'images/pixel/'.$path.$variant.($factor === 1 ? '' : "@{$factor}x").'.png';
    $url = fn (string $variant, int $factor): string => asset($file($variant, $factor)).'?v='.(@filemtime(public_path($file($variant, $factor))) ?: 0);
    // 16px: the 32x32 source is pixel-perfect on 2x (phone/retina) screens and smoothly halved on 1x screens.
    $srcset = fn (string $variant): string => match (true) {
        $half => $url($variant, 1).' 2x',
        in_array($scale * 2, [2, 4, 6, 8], true) => $url($variant, $scale).' 1x, '.$url($variant, $scale * 2).' 2x',
        default => $url($variant, $scale).' 1x',
    };
    $classes = $half ? 'pixel-art pixel-art-half' : 'pixel-art';
    // Fixed box: Tailwind's img { height: auto } would otherwise let flex rows stretch the art.
    $box = "width: {$size}px; height: {$size}px;";
@endphp

<img
    draggable="false"
    src="{{ $url('', $scale) }}"
    srcset="{{ $srcset('') }}"
    width="{{ $size }}"
    height="{{ $size }}"
    alt="{{ $alt }}"
    @if ($alt === '') aria-hidden="true" @endif
    decoding="async"
    data-pixel-art="{{ $path }}"
    {{ $attributes->class($classes.' inline-block shrink-0 dark:hidden')->merge(['style' => $box]) }}
><img
    draggable="false"
    src="{{ $url('.dark', $scale) }}"
    srcset="{{ $srcset('.dark') }}"
    width="{{ $size }}"
    height="{{ $size }}"
    alt=""
    aria-hidden="true"
    decoding="async"
    {{ $attributes->class($classes.' hidden shrink-0 dark:inline-block')->merge(['style' => $box]) }}
>
