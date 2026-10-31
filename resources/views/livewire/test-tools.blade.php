<div class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-zinc-200/80 dark:bg-zinc-900 dark:ring-zinc-800">
    <div class="mb-4">
        <h2 class="flex items-center gap-2 font-bold text-zinc-900 dark:text-white"><x-tourdle.pixel-icon name="tools" /> Test araçları</h2>
        <p class="text-xs text-zinc-500">Kendi hesabında oyunu, kutuyu, Shells'i ve karakterleri dener. "Rastgele kelime" ve "Bugüne al" günün kelimesini <strong>herkes için</strong> değiştirir.</p>
    </div>

    <div class="grid gap-6 text-sm md:grid-cols-2">
    {{-- Günün kelimesi --}}
    <section class="space-y-2">
        <div class="flex items-center justify-between">
            <h3 class="font-bold text-zinc-900 dark:text-white"><x-tourdle.pixel-icon name="target" /> Günün kelimesi</h3>
            <span class="rounded-lg bg-zinc-100 px-2 py-0.5 font-mono text-xs font-black tracking-widest text-zinc-800 dark:bg-zinc-800 dark:text-zinc-100">{{ $this->todayWord?->word ?? 'YOK' }}</span>
        </div>
        <div class="grid grid-cols-2 gap-2">
            <flux:button size="sm" icon="arrow-path" wire:click="resetGame">Oyunu sıfırla</flux:button>
            <flux:button size="sm" icon="arrows-right-left" wire:click="changeWord">Rastgele kelime</flux:button>
        </div>
        <div class="flex gap-2">
            <select wire:model="chosenWordId" class="min-w-0 flex-1 rounded-lg border-0 bg-zinc-50 px-2 py-1.5 text-xs text-zinc-800 ring-1 ring-zinc-200 dark:bg-zinc-800 dark:text-zinc-100 dark:ring-zinc-700">
                <option value="">Kelime seç…</option>
                @foreach ($this->swappableWords as $swappableWord)
                    <option value="{{ $swappableWord->id }}">{{ $swappableWord->word }} · {{ $swappableWord->publish_date->translatedFormat('j M') }}</option>
                @endforeach
            </select>
            <flux:button size="sm" variant="primary" wire:click="setTodayWord" x-bind:disabled="! $wire.chosenWordId">Bugüne al</flux:button>
        </div>
        <p class="text-[11px] text-zinc-400">Bitmiş oyun defterde kalır; yarım oyun silinir.</p>
    </section>

    
    {{-- Hediye kutusu --}}
    <section class="space-y-2">
        <div class="flex items-center justify-between">
            <h3 class="font-bold text-zinc-900 dark:text-white"><x-tourdle.pixel-gift tier="normal" :size="16" class="align-[-0.2em]" /> Hediye kutusu</h3>
            <span class="text-xs text-zinc-500">{{ $this->todayGiftBox ? 'Açıldı (+'.$this->todayGiftBox->shells.')' : 'Açılmadı' }}</span>
        </div>
        <flux:button size="sm" class="w-full" wire:click="resetGiftBox"><x-tourdle.pixel-icon name="refresh" /> Kutuyu sıfırla</flux:button>
        <div class="grid grid-cols-3 gap-2">
            <flux:button size="sm" wire:click="setNextGiftTier('normal')"><x-tourdle.pixel-gift tier="normal" :size="16" class="align-[-0.2em]" /> Normal</flux:button>
            <flux:button size="sm" wire:click="setNextGiftTier('silver')"><x-tourdle.pixel-icon name="medal-silver" /> Gümüş</flux:button>
            <flux:button size="sm" wire:click="setNextGiftTier('gold')"><x-tourdle.pixel-icon name="sparkle" /> Altın</flux:button>
        </div>
    </section>

    
    {{-- Shells --}}
    <section class="space-y-2">
        <div class="flex items-center justify-between">
            <h3 class="font-bold text-zinc-900 dark:text-white"><x-tourdle.pixel-icon name="shell" /> Shells</h3>
            <span class="text-xs font-bold tabular-nums text-zinc-600 dark:text-zinc-300">{{ auth()->user()->total_shells }} <x-tourdle.pixel-icon name="shell" /> · {{ auth()->user()->total_points }} <x-tourdle.pixel-icon name="star" /></span>
        </div>
        <div class="grid grid-cols-4 gap-2">
            @foreach ($this::SHELL_AMOUNTS as $amount)
                <flux:button size="sm" wire:click="addShells({{ $amount }})">+{{ $amount }}</flux:button>
            @endforeach
            <flux:button size="sm" variant="danger" wire:click="resetShells" wire:confirm="Shells sıfırlansın mı? (Puan değişmez)">0</flux:button>
        </div>
    </section>

    
    {{-- Karakterler --}}
    <section class="space-y-2">
        <h3 class="font-bold text-zinc-900 dark:text-white"><x-tourdle.pixel-icon name="bag" /> Karakterler</h3>
        <div class="grid grid-cols-2 gap-2">
            <flux:button size="sm" wire:click="unlockAllCharacters"><x-tourdle.pixel-icon name="unlock" /> Hepsini aç</flux:button>
            <flux:button size="sm" wire:click="resetCharacters" wire:confirm="Tüm karakterler silinsin, Tordi'ye dönülsün mü?"><x-tourdle.pixel-icon name="refresh" /> Sıfırla</flux:button>
        </div>
    </section>
    </div>
</div>
