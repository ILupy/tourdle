@props(['sidebar' => false])

@php($tag = $attributes->has('href') ? 'a' : 'div')

<{{ $tag }} {{ $attributes->class('flex items-center gap-4') }}>
    @if ($sidebar && auth()->check())
        <span class="flex items-center gap-3">
            <span class="rounded-2xl bg-gradient-to-b {{ auth()->user()->character()->backgroundClasses() }} p-1.5 shadow-sm ring-1 ring-black/5 transition hover:scale-105">
                <x-tourdle.pixel-avatar :character="auth()->user()->character()" class="size-12" />
            </span>
            <span class="flex flex-col leading-tight">
                <span class="text-lg font-black tracking-tight text-[#003366] dark:text-[#FFCC00]">Tourdle</span>
                <span class="text-[11px] font-semibold text-zinc-500">{{ auth()->user()->character()->label() }}</span>
            </span>
        </span>
    @elseif ($sidebar)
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
