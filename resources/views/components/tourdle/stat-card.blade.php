@props(['label', 'value', 'icon' => null, 'tone' => 'blue'])

@php
    $toneClasses = [
        'blue' => 'bg-blue-100 text-blue-700 dark:bg-blue-950 dark:text-blue-300',
        'green' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300',
        'amber' => 'bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300',
        'rose' => 'bg-rose-100 text-rose-700 dark:bg-rose-950 dark:text-rose-300',
        'violet' => 'bg-violet-100 text-violet-700 dark:bg-violet-950 dark:text-violet-300',
        'zinc' => 'bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300',
    ][$tone] ?? '';
@endphp

<div {{ $attributes->class('flex items-center gap-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-zinc-200/80 dark:bg-zinc-900 dark:ring-zinc-800') }}>
    @if ($icon)
        <div class="flex size-11 shrink-0 items-center justify-center rounded-xl {{ $toneClasses }}"><x-tourdle.pixel-icon :name="$icon" :inline="false" /></div>
    @endif
    <div class="min-w-0">
        <div class="truncate text-2xl font-black tabular-nums text-zinc-900 dark:text-white">{{ $value }}</div>
        <div class="truncate text-xs font-medium text-zinc-500 dark:text-zinc-400">{{ $label }}</div>
    </div>
</div>
