@props(['name', 'size' => 32, 'inline' => true])

{{-- 32x32 piksel ikon. Metin içinde (inline) satır yüksekliğini bozmaması için dikeyde taşar. --}}
<x-tourdle.pixel-art :path="'icons/'.$name" :size="$size" data-pixel-icon="{{ $name }}" {{ $attributes->class($inline ? '-my-2 align-middle' : '') }} />
