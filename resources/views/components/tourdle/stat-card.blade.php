@props(['label', 'value', 'icon' => null])

{{-- Bütün istatistik kartları aynı işi yapar, bu yüzden hepsi marka renginde; ayrımı ikon yapar. --}}

<div {{ $attributes->class('flex items-center gap-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-zinc-200/80 dark:bg-zinc-900 dark:ring-zinc-800') }}>
    @if ($icon)
        <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-blue-100 dark:bg-blue-950"><x-tourdle.pixel-icon :name="$icon" :inline="false" /></div>
    @endif
    <div class="min-w-0">
        <div class="truncate text-2xl font-black tabular-nums text-zinc-900 dark:text-white">{{ $value }}</div>
        <div class="truncate text-xs font-medium text-zinc-500 dark:text-zinc-400">{{ $label }}</div>
    </div>
</div>
