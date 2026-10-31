<div class="grid gap-6 lg:grid-cols-5">
    {{-- Kelime listesi --}}
    <div class="rounded-3xl bg-white p-4 shadow-sm ring-1 ring-zinc-200/80 lg:col-span-2 dark:bg-zinc-900 dark:ring-zinc-800">
        <div class="mb-3 flex items-center justify-between gap-2 px-1">
            <h2 class="font-bold text-zinc-900 dark:text-white">Kelimeler</h2>
            <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300"><x-tourdle.pixel-icon name="speech" /> {{ $this->totalSentences }} cümle</span>
        </div>

        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Kelime ara..." size="sm" clearable />

        <div class="mt-3 max-h-[28rem] space-y-1 overflow-y-auto pe-1">
            @forelse ($this->words as $listWord)
                <button
                    type="button"
                    wire:key="sentence-word-{{ $listWord->id }}"
                    wire:click="selectWord({{ $listWord->id }})"
                    @class([
                        'flex w-full items-center justify-between gap-2 rounded-xl px-3 py-2 text-left transition',
                        'bg-[#003366] text-white dark:bg-[#FFCC00] dark:text-[#002447]' => $listWord->id === $selectedWordId,
                        'hover:bg-zinc-100 dark:hover:bg-zinc-800' => $listWord->id !== $selectedWordId,
                    ])
                >
                    <span class="truncate text-sm font-bold tracking-wide">@if ($listWord->category)<x-tourdle.pixel-icon :name="$listWord->category->icon()" />@endif {{ $listWord->word }}</span>
                    <span @class([
                        'shrink-0 rounded-full px-2 py-0.5 text-[11px] font-semibold tabular-nums',
                        'bg-white/20' => $listWord->id === $selectedWordId,
                        'bg-zinc-100 text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400' => $listWord->id !== $selectedWordId && $listWord->sentences_count > 0,
                        'bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300' => $listWord->id !== $selectedWordId && $listWord->sentences_count === 0,
                    ])>{{ $listWord->sentences_count + 1 }}</span>
                </button>
            @empty
                <p class="px-2 py-6 text-center text-sm text-zinc-500">Kelime bulunamadı.</p>
            @endforelse
        </div>
    </div>

    {{-- Seçili kelimenin cümleleri --}}
    <div class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-zinc-200/80 lg:col-span-3 dark:bg-zinc-900 dark:ring-zinc-800">
        @if ($selectedWord = $this->selectedWord)
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <div class="text-2xl font-black tracking-wide text-zinc-900 dark:text-white">{{ $selectedWord->word }}</div>
                    <div class="text-sm text-zinc-500">{{ $selectedWord->translation }} · {{ $selectedWord->publish_date->translatedFormat('j M Y') }}</div>
                </div>
                @if ($selectedWord->category)
                    <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $selectedWord->category->badgeClasses() }}"><x-tourdle.pixel-icon :name="$selectedWord->category->icon()" /> {{ $selectedWord->category->value }}</span>
                @endif
            </div>

            <p class="mt-3 rounded-2xl bg-zinc-50 px-4 py-3 text-xs text-zinc-500 dark:bg-zinc-800/60 dark:text-zinc-400">
                Öğrenciler bu kelimeyi daha önce oynadıysa, günlük oyundan sonra bu cümlelerden biri boşluk doldurma olarak sorulur. Cümle kelimeyi içermeli; o kısım boşluğa dönüşür.
            </p>

            {{-- Yeni cümle --}}
            <form wire:submit="addSentence" class="mt-5 flex flex-col gap-2 sm:flex-row sm:items-start">
                <div class="flex-1">
                    <flux:input wire:model="newSentence" placeholder="Örn: {{ $selectedWord->example ?: 'Write a simple sentence with the word.' }}" :maxlength="$this::MAX_LENGTH" />
                    <flux:error name="newSentence" />
                </div>
                <flux:button type="submit" variant="primary" icon="plus">Ekle</flux:button>
            </form>

            {{-- Cümleler --}}
            <div class="mt-5 space-y-2">
                @if ($selectedWord->example)
                    <div class="rounded-2xl border border-dashed border-zinc-200 px-4 py-3 dark:border-zinc-700">
                        <div class="mb-1 text-[10px] font-semibold uppercase tracking-widest text-zinc-400">Kelime kartı cümlesi</div>
                        <p class="text-sm text-zinc-700 dark:text-zinc-200">{{ $this->blankPreview($selectedWord, $selectedWord->example) }}</p>
                    </div>
                @endif

                @forelse ($selectedWord->sentences as $sentence)
                    <div wire:key="sentence-{{ $sentence->id }}" class="group rounded-2xl bg-zinc-50 px-4 py-3 dark:bg-zinc-800/60">
                        @if ($editingSentenceId === $sentence->id)
                            <form wire:submit="updateSentence" class="space-y-2">
                                <flux:input wire:model="editingText" :maxlength="$this::MAX_LENGTH" autofocus />
                                <flux:error name="editingText" />
                                <div class="flex justify-end gap-2">
                                    <flux:button size="sm" variant="ghost" wire:click="cancelEditing">Vazgeç</flux:button>
                                    <flux:button size="sm" type="submit" variant="primary">Kaydet</flux:button>
                                </div>
                            </form>
                        @else
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-zinc-800 dark:text-zinc-100">{{ $this->blankPreview($selectedWord, $sentence->text) }}</p>
                                    <p class="mt-0.5 truncate text-xs text-zinc-400">{{ $sentence->text }}</p>
                                </div>
                                <div class="flex shrink-0 gap-1">
                                    <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="editSentence({{ $sentence->id }})" aria-label="Düzenle" />
                                    <flux:button size="sm" variant="ghost" icon="trash" wire:click="deleteSentence({{ $sentence->id }})" wire:confirm="Bu cümle silinsin mi?" aria-label="Sil" />
                                </div>
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="rounded-2xl bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:bg-amber-950/50 dark:text-amber-200">Bu kelimenin ek cümlesi yok. Bir tane ekleyerek boşluk doldurmayı çeşitlendir!</p>
                @endforelse
            </div>
        @else
            <p class="py-10 text-center text-sm text-zinc-500">Soldan bir kelime seç.</p>
        @endif
    </div>
</div>
