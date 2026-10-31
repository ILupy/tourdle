@props(['tier' => 'normal', 'size' => 64])

{{-- 32x32 piksel hediye kutusu: normal, gümüş ve altın (resources/pixel/gifts). --}}
<x-tourdle.pixel-art
    :path="'gifts/gift-'.(in_array($tier, ['normal', 'silver', 'gold'], true) ? $tier : 'normal')"
    :size="$size"
    :alt="['normal' => 'Hediye kutusu', 'silver' => 'Gümüş kutu', 'gold' => 'Altın kutu'][$tier] ?? 'Hediye kutusu'"
    data-pixel-gift="{{ $tier }}"
    {{ $attributes }}
/>
