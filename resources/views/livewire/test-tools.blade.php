<div class="fixed bottom-4 left-4 z-40" x-data="{ open: false }">
    <button
        type="button"
        x-show="! open"
        x-on:click="open = true"
        class="flex size-11 items-center justify-center rounded-full border-2 border-dashed border-amber-400 bg-amber-50 text-lg shadow-lg dark:bg-amber-950"
        title="Test Araçları"
        aria-label="Test Araçları"
    >🧪</button>

    <div x-show="open" x-cloak x-transition class="w-56 rounded-2xl border-2 border-dashed border-amber-400 bg-amber-50/95 p-3 shadow-lg backdrop-blur dark:bg-amber-950/90">
    <div class="mb-2 flex items-center justify-between">
        <span class="text-xs font-bold uppercase tracking-widest text-amber-700 dark:text-amber-300">🧪 Test Araçları</span>
        <button type="button" x-on:click="open = false" class="text-xs text-amber-700/70 hover:text-amber-900" aria-label="Kapat">✕</button>
    </div>

    <div class="flex flex-col gap-2">
        <flux:button size="sm" icon="arrow-path" wire:click="resetGame">
            Oyunu sıfırla
        </flux:button>
        <flux:button size="sm" variant="primary" icon="arrows-right-left" wire:click="changeWord">
            Kelimeyi değiştir
        </flux:button>
        <p class="text-[10px] leading-snug text-amber-700/80 dark:text-amber-300/80">Sıfırla: aynı kelime baştan. Değiştir: bitmiş oyun deftere kalır.</p>
    </div>
    </div>
</div>
