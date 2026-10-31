<div
    class="fixed bottom-4 left-4 z-40"
    x-data="{ open: false }"
    x-init="
        try { open = localStorage.getItem('tourdle-admin-open') === '1' } catch (error) {}
        $watch('open', (value) => { try { localStorage.setItem('tourdle-admin-open', value ? '1' : '0') } catch (error) {} })
    "
>
    <button
        type="button"
        x-show="! open"
        x-on:click="open = true"
        class="flex size-12 items-center justify-center rounded-2xl bg-zinc-900 text-xl text-white shadow-xl ring-2 ring-[#FFCC00] transition hover:scale-105 dark:bg-zinc-800"
        title="Admin Paneli"
        aria-label="Admin Paneli"
    ><x-tourdle.pixel-icon name="tools" /></button>

    <div
        x-show="open"
        x-cloak
        x-transition
        class="flex max-h-[80vh] w-[min(21rem,calc(100vw-2rem))] flex-col overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-zinc-200 dark:bg-zinc-900 dark:ring-zinc-700"
    >
        <div class="flex items-center justify-between bg-zinc-900 px-4 py-3 text-white">
            <div>
                <div class="text-sm font-black"><x-tourdle.pixel-icon name="tools" /> Admin Paneli</div>
                <div class="text-[10px] uppercase tracking-widest text-[#FFCC00]">Geçici · sadece test</div>
            </div>
            <button type="button" x-on:click="open = false" class="rounded-full bg-white/10 px-2.5 py-1 text-xs hover:bg-white/20" aria-label="Kapat"><x-tourdle.pixel-icon name="close" :inline="false" :size="16" /></button>
        </div>

        <div class="space-y-4 overflow-y-auto p-4 text-sm">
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

            <hr class="border-zinc-100 dark:border-zinc-800">

            {{-- Hediye kutusu --}}
            <section class="space-y-2">
                <div class="flex items-center justify-between">
                    <h3 class="font-bold text-zinc-900 dark:text-white"><x-tourdle.pixel-gift tier="normal" :size="32" class="-my-2 inline-block align-middle" /> Hediye kutusu</h3>
                    <span class="text-xs text-zinc-500">{{ $this->todayGiftBox ? 'Açıldı (+'.$this->todayGiftBox->shells.')' : 'Açılmadı' }}</span>
                </div>
                <flux:button size="sm" class="w-full" wire:click="resetGiftBox"><x-tourdle.pixel-icon name="refresh" /> Kutuyu sıfırla</flux:button>
                <div class="grid grid-cols-3 gap-2">
                    <flux:button size="sm" wire:click="setNextGiftTier('normal')"><x-tourdle.pixel-gift tier="normal" :size="32" class="-my-2 inline-block align-middle" /> Normal</flux:button>
                    <flux:button size="sm" wire:click="setNextGiftTier('silver')"><x-tourdle.pixel-icon name="medal-silver" /> Gümüş</flux:button>
                    <flux:button size="sm" wire:click="setNextGiftTier('gold')"><x-tourdle.pixel-icon name="sparkle" /> Altın</flux:button>
                </div>
            </section>

            <hr class="border-zinc-100 dark:border-zinc-800">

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

            <hr class="border-zinc-100 dark:border-zinc-800">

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
</div>
