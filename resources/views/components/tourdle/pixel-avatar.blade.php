@props(['character' => \App\Enums\Character::Tordi, 'size' => 64])

@php
    $character = $character instanceof \App\Enums\Character ? $character : (\App\Enums\Character::tryFrom((string) $character) ?? \App\Enums\Character::Tordi);
@endphp

<x-tourdle.pixel-art :path="$character->pixelPath()" :size="$size" :alt="$character->label()" data-character="{{ $character->value }}" {{ $attributes }} />
