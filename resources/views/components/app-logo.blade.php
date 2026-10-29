@props(['sidebar' => false])

@php($tag = $attributes->has('href') ? 'a' : 'div')

<{{ $tag }} {{ $attributes->class('flex items-center gap-4') }}>
    @if ($sidebar)
        <img src="{{ asset('images/tordi-800.png') }}" class="h-16 w-auto drop-shadow-md transition hover:scale-105" alt="Tordi · Tourdle">
    @else
        <img src="{{ asset('images/logo-light.png') }}" class="block h-16 w-auto dark:hidden" alt="Tourdle Logo">
        <img src="{{ asset('images/logo-dark.png') }}" class="hidden h-16 w-auto dark:block" alt="Tourdle Logo">

        <div class="flex flex-col leading-tight">
            <span class="text-3xl font-black tracking-tighter text-[#003366] dark:text-[#FFCC00]">TOURDLE</span>
            <span class="text-[10px] uppercase tracking-[0.3em] font-bold text-zinc-400 dark:text-zinc-500">ÇOMÜ Ayvacık MYO</span>
        </div>
    @endif
</{{ $tag }}>
