@props(['name', 'size' => null, 'inline' => true])

{{--
    Piksel ikon (resources/pixel/icons; "tordi" Tordi karakterini gösterir).
    Metin içinde varsayılan 16px, tek başına 32px; istenirse 32'nin katları.
--}}
@php
    $size ??= $inline ? 16 : 32;
    $inlineClasses = match (true) {
        ! $inline => '',
        $size === 16 => 'align-[-0.2em]',
        default => '-my-2 align-middle',
    };
@endphp

<x-tourdle.pixel-art :path="$name === 'tordi' ? 'characters/tordi' : 'icons/'.$name" :size="$size" data-pixel-icon="{{ $name }}" {{ $attributes->class($inlineClasses) }} />
