@props(['character' => \App\Enums\Character::Tordi])

@php
    $character = $character instanceof \App\Enums\Character ? $character : (\App\Enums\Character::tryFrom((string) $character) ?? \App\Enums\Character::Tordi);
    $palette = $character->palette();
    $runs = [];

    // Neighbouring pixels of the same colour are merged into one rectangle.
    foreach ($character->pixels() as $y => $row) {
        $x = 0;

        while ($x < strlen($row)) {
            $colour = $row[$x];
            $width = 1;

            while ($x + $width < strlen($row) && $row[$x + $width] === $colour) {
                $width++;
            }

            if ($colour !== '.') {
                $runs[] = [$x, $y, $width, $palette[$colour]];
            }

            $x += $width;
        }
    }
@endphp

<svg
    viewBox="0 0 {{ \App\Enums\Character::GRID_SIZE }} {{ \App\Enums\Character::GRID_SIZE }}"
    shape-rendering="crispEdges"
    role="img"
    aria-label="{{ $character->label() }}"
    data-character="{{ $character->value }}"
    {{ $attributes->class('block') }}
>
    @foreach ($runs as [$x, $y, $width, $fill])
        <rect x="{{ $x }}" y="{{ $y }}" width="{{ $width }}" height="1" fill="{{ $fill }}" />
    @endforeach
</svg>
