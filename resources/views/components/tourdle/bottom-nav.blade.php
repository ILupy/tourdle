@php
    $onDashboard = request()->routeIs('dashboard');
    $tabs = [
        ['label' => 'Oyna', 'icon' => 'tiles', 'href' => route('dashboard'), 'current' => $onDashboard],
        ['label' => 'Defter', 'icon' => 'book', 'href' => route('word-book'), 'current' => request()->routeIs('word-book')],
        ['label' => 'Market', 'icon' => 'bag', 'href' => route('market'), 'current' => request()->routeIs('market')],
    ];
    $tabClasses = 'flex min-h-14 flex-1 flex-col items-center justify-center gap-1 rounded-2xl text-[11px] font-bold transition active:scale-95';
@endphp

{{-- Telefonda alt menü: başparmakla tek dokunuşla sayfalar arası geçiş --}}
<nav
    class="fixed inset-x-0 bottom-0 z-40 border-t border-zinc-200/80 bg-white/90 px-2 pt-1.5 pb-[calc(0.375rem+env(safe-area-inset-bottom))] backdrop-blur-lg lg:hidden dark:border-zinc-800 dark:bg-zinc-900/90"
    aria-label="Alt menü"
    data-bottom-nav
>
    <div class="mx-auto flex max-w-md items-stretch gap-1">
        @foreach ($tabs as $tab)
            <a
                href="{{ $tab['href'] }}"
                wire:navigate
                @if ($tab['current']) aria-current="page" @endif
                @class([
                    $tabClasses,
                    'bg-[#003366]/8 text-[#003366] dark:bg-[#FFCC00]/10 dark:text-[#FFCC00]' => $tab['current'],
                    'text-zinc-500 dark:text-zinc-400' => ! $tab['current'],
                ])
            >
                <x-tourdle.pixel-icon :name="$tab['icon']" :inline="false" />
                {{ $tab['label'] }}
            </a>
        @endforeach

        {{-- Sıralama bir pencere: oyun sayfasında açar, başka sayfadan oyun sayfasına gidip açar. --}}
        @if ($onDashboard)
            <button type="button" x-data x-on:click="$flux.modal('leaderboard-modal').show()" class="{{ $tabClasses }} text-zinc-500 dark:text-zinc-400">
                <x-tourdle.pixel-icon name="trophy" :inline="false" />
                Sıralama
            </button>
        @else
            <a href="{{ route('dashboard', ['siralama' => 1]) }}" wire:navigate class="{{ $tabClasses }} text-zinc-500 dark:text-zinc-400">
                <x-tourdle.pixel-icon name="trophy" :inline="false" />
                Sıralama
            </a>
        @endif
    </div>
</nav>
