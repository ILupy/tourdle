@props(['title', 'subtitle' => null, 'emoji' => null, 'icon' => null])

<div {{ $attributes->class('relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#002447] via-[#003366] to-[#0b4f8a] px-6 py-7 text-white shadow-xl shadow-blue-950/20 sm:px-8') }}>
    <div class="pointer-events-none absolute -right-16 -top-20 size-64 rounded-full bg-white/5"></div>
    <div class="pointer-events-none absolute -bottom-24 right-24 size-56 rounded-full bg-[#FFCC00]/10"></div>
    <img src="{{ asset('images/tordi-800.png') }}" alt="" class="pointer-events-none absolute -bottom-6 right-2 hidden h-32 w-auto opacity-90 drop-shadow-xl sm:block">

    <div class="relative flex flex-wrap items-end justify-between gap-5 sm:pe-32">
        <div class="flex items-center gap-4">
            @if ($icon)
                <div class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-white/10 ring-1 ring-white/20 backdrop-blur"><x-tourdle.pixel-icon :name="$icon" :inline="false" /></div>
            @elseif ($emoji)
                <div class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-white/10 text-3xl ring-1 ring-white/20 backdrop-blur">{{ $emoji }}</div>
            @endif
            <div>
                <h1 class="text-2xl font-black tracking-tight sm:text-3xl">{{ $title }}</h1>
                @if ($subtitle)
                    <p class="mt-1 text-sm text-blue-100/80">{{ $subtitle }}</p>
                @endif
            </div>
        </div>

        @isset($actions)
            <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
        @endisset
    </div>

    @isset($footer)
        <div class="relative mt-6">{{ $footer }}</div>
    @endisset
</div>
