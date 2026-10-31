<div
    class="mx-auto w-full max-w-5xl space-y-6"
    x-data="{
        studying: false,
        deck: [],
        flipped: false,
        instant: false,
        known: 0,
        total: 0,
        speak(text) {
            if (! ('speechSynthesis' in window)) return;
            const utterance = new SpeechSynthesisUtterance(text);
            utterance.lang = 'en-GB';
            utterance.rate = 0.85;
            window.speechSynthesis.cancel();
            window.speechSynthesis.speak(utterance);
        },
        start(cards) {
            this.deck = [...cards].sort(() => Math.random() - 0.5);
            this.total = this.deck.length;
            this.known = 0;
            this.nextCard(() => {});
            this.studying = this.total > 0;
        },
        flip() {
            this.flipped = ! this.flipped;
        },
        nextCard(change) {
            // Yeni kart arka yüzü (Türkçesi) görünmeden, dönmeden önüne çevrilir.
            this.instant = true;
            change();
            this.flipped = false;
            this.$nextTick(() => requestAnimationFrame(() => requestAnimationFrame(() => this.instant = false)));
        },
        get card() {
            return this.deck[0] ?? null;
        },
        markKnown() {
            this.nextCard(() => {
                this.deck.shift();
                this.known++;
            });
        },
        repeatLater() {
            this.nextCard(() => this.deck.push(this.deck.shift()));
        },
    }"
    x-on:keydown.escape.window="studying = false"
>
    @php
        $totalWords = $this->allEntries->count();
        $knownWords = $this->allEntries->where('needsReview', false)->count();
        $reviewWords = $totalWords - $knownWords;
        $knownPercent = $totalWords > 0 ? (int) round($knownWords / $totalWords * 100) : 0;
        $usedCategories = $this->allEntries->pluck('category')->filter()->unique()->sortBy(fn ($category) => $category->value);
    @endphp

    {{-- Başlık --}}
    <x-tourdle.page-header icon="book" title="Kelime Defterim" subtitle="Oynadığın her kelime burada. Tekrar et, dinle, unutma!">
        <x-slot:actions>
            <button
                type="button"
                x-on:click="start(@js($this->flashcards))"
                @disabled($this->entries->isEmpty())
                class="inline-flex items-center gap-2 rounded-xl bg-[#FFCC00] px-4 py-2.5 text-sm font-bold text-[#002447] shadow-lg shadow-black/10 transition hover:-translate-y-0.5 hover:bg-yellow-300 disabled:cursor-not-allowed disabled:opacity-50"
            >
                <x-tourdle.pixel-icon name="cards" /> Kartlarla Çalış <span class="rounded-md bg-[#002447]/10 px-1.5">{{ $this->entries->count() }}</span>
            </button>
        </x-slot:actions>

        <x-slot:footer>
            <div class="flex flex-wrap items-center gap-6">
                <div class="relative size-20 shrink-0">
                    <svg viewBox="0 0 36 36" class="size-20 -rotate-90">
                        <circle cx="18" cy="18" r="15.5" fill="none" stroke="currentColor" stroke-width="3.5" class="text-white/15" />
                        <circle cx="18" cy="18" r="15.5" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" class="text-[#FFCC00]" stroke-dasharray="{{ $knownPercent * 0.974 }} 100" />
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center">
                        <span class="text-lg font-black leading-none">%{{ $knownPercent }}</span>
                        <span class="text-[9px] uppercase tracking-wider text-blue-100/70">bildiğin</span>
                    </div>
                </div>
                <div class="grid w-full grid-cols-3 gap-2 sm:w-auto sm:max-w-md sm:flex-1">
                    @foreach ([['Toplam', $totalWords, 'book'], ['Bildiğin', $knownWords, 'check'], ['Tekrar et', $reviewWords, 'refresh']] as [$label, $value, $icon])
                        <div class="rounded-2xl bg-white/10 px-3 py-2.5 ring-1 ring-white/10 backdrop-blur">
                            <div class="text-xl font-black tabular-nums">{{ $value }}</div>
                            <div class="flex items-center gap-1 whitespace-nowrap text-[11px] text-blue-100/80"><x-tourdle.pixel-icon :name="$icon" /> {{ $label }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </x-slot:footer>
    </x-tourdle.page-header>

    {{-- Filtreler --}}
    <div class="space-y-3">
        <div class="flex flex-wrap items-center gap-3">
            <div class="w-full sm:w-auto sm:min-w-64 sm:flex-1">
                <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Kelime ya da Türkçesi..." clearable />
            </div>

            <div class="inline-flex w-full rounded-xl bg-zinc-100 p-1 sm:w-auto dark:bg-zinc-800">
                @foreach (['' => [null, 'Hepsi'], 'known' => ['check', 'Bildiklerim'], 'review' => ['refresh', 'Tekrar']] as $value => [$filterIcon, $label])
                    <button
                        type="button"
                        wire:click="$set('result', '{{ $value }}')"
                        @class([
                            'flex-1 rounded-lg px-3 py-1.5 text-sm font-semibold whitespace-nowrap transition sm:flex-none',
                            'bg-white text-zinc-900 shadow-sm dark:bg-zinc-700 dark:text-white' => $result === $value,
                            'text-zinc-500 hover:text-zinc-800 dark:text-zinc-400 dark:hover:text-white' => $result !== $value,
                        ])
                    >@if ($filterIcon)<x-tourdle.pixel-icon :name="$filterIcon" /> @endif{{ $label }}</button>
                @endforeach
            </div>
        </div>

        @if ($usedCategories->isNotEmpty())
            <div class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1">
                <button
                    type="button"
                    wire:click="$set('category', '')"
                    @class([
                        'shrink-0 rounded-full px-3 py-1.5 text-xs font-semibold ring-1 transition',
                        'bg-[#003366] text-white ring-[#003366] dark:bg-[#FFCC00] dark:text-[#002447] dark:ring-[#FFCC00]' => $category === '',
                        'bg-white text-zinc-600 ring-zinc-200 hover:ring-zinc-400 dark:bg-zinc-900 dark:text-zinc-300 dark:ring-zinc-700' => $category !== '',
                    ])
                >Tüm kategoriler</button>
                @foreach ($usedCategories as $usedCategory)
                    <button
                        type="button"
                        wire:key="category-{{ $loop->index }}"
                        wire:click="$set('category', @js($category === $usedCategory->value ? '' : $usedCategory->value))"
                        @class([
                            'shrink-0 rounded-full px-3 py-1.5 text-xs font-semibold transition',
                            $usedCategory->badgeClasses().' ring-2 ring-current' => $category === $usedCategory->value,
                            $usedCategory->badgeClasses().' opacity-80 hover:opacity-100' => $category !== $usedCategory->value,
                        ])
                    ><x-tourdle.pixel-icon :name="$usedCategory->icon()" /> {{ $usedCategory->value }}</button>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Kelimeler --}}
    @if ($this->allEntries->isEmpty())
        <div class="flex flex-col items-center rounded-3xl border-2 border-dashed border-zinc-200 px-6 py-12 text-center dark:border-zinc-700">
            <img src="{{ asset('images/tordi-800.png') }}" alt="" class="h-24 w-auto">
            <p class="mt-3 text-lg font-bold text-zinc-800 dark:text-white">Defterin henüz boş</p>
            <p class="text-sm text-zinc-500">Günün kelimesini oyna, kelimeler buraya eklensin!</p>
            <flux:button class="mt-5" variant="primary" icon="puzzle-piece" :href="route('dashboard')" wire:navigate>Günün kelimesine git</flux:button>
        </div>
    @elseif ($this->entries->isEmpty())
        <div class="rounded-3xl bg-zinc-50 p-8 text-center text-sm text-zinc-500 dark:bg-zinc-900">
            <x-tourdle.pixel-icon name="search" /> Aramana uygun kelime yok.
            <button type="button" wire:click="clearFilters" class="font-semibold text-[#003366] underline dark:text-[#FFCC00]">Filtreleri temizle</button>
        </div>
    @else
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($this->entries as $entry)
                <article wire:key="word-{{ $entry['id'] }}" class="group flex flex-col overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-zinc-200/80 transition duration-200 hover:-translate-y-1 hover:shadow-xl dark:bg-zinc-900 dark:ring-zinc-800">
                    <div class="h-1.5 {{ $entry['category']?->accentClass() ?? 'bg-zinc-300' }}"></div>

                    <div class="flex flex-1 flex-col p-5">
                        <div class="flex items-center justify-between gap-2">
                            @if ($entry['category'])
                                <span class="truncate rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $entry['category']->badgeClasses() }}"><x-tourdle.pixel-icon :name="$entry['category']->icon()" /> {{ $entry['category']->value }}</span>
                            @else
                                <span></span>
                            @endif
                            <button type="button" x-on:click="speak(@js(strtolower($entry['word'])))" class="flex size-10 shrink-0 items-center justify-center rounded-full bg-zinc-100 text-sm transition hover:scale-110 hover:bg-[#FFCC00] dark:bg-zinc-800" aria-label="Dinle"><x-tourdle.pixel-icon name="speaker" :inline="false" :size="16" /></button>
                        </div>

                        <div class="mt-4">
                            <h3 class="text-2xl font-black tracking-tight text-zinc-900 dark:text-white">{{ ucfirst(strtolower($entry['word'])) }}</h3>
                            @if ($entry['translation'])
                                <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ $entry['translation'] }}</p>
                            @endif
                        </div>

                        @if ($entry['exampleHtml'])
                            <p class="mt-4 flex-1 rounded-2xl bg-zinc-50 px-4 py-3 text-sm leading-relaxed text-zinc-600 dark:bg-zinc-800/60 dark:text-zinc-300">“{!! $entry['exampleHtml'] !!}”</p>
                        @endif

                        <div class="mt-4 flex items-center justify-between gap-2 text-xs">
                            <span @class([
                                'rounded-full px-2.5 py-1 font-semibold',
                                'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300' => ! $entry['needsReview'],
                                'bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300' => $entry['needsReview'],
                            ])>
                                @if ($entry['catchUp'])
                                    <x-tourdle.pixel-icon name="clock" /> Telafi ·
                                @endif
                                @if ($entry['source'] === 'sentence')
                                    <x-tourdle.pixel-icon name="speech" /> Cümlede kaçırdın · tekrar et
                                @elseif ($entry['won'] && ! $entry['needsReview'])
                                    <x-tourdle.pixel-icon name="check" /> {{ $entry['attempts'] }}. denemede
                                @elseif ($entry['won'])
                                    <x-tourdle.pixel-icon name="check" /> {{ $entry['attempts'] }}. denemede · <x-tourdle.pixel-icon name="refresh" /> cümlede kaçırdın
                                @else
                                    <x-tourdle.pixel-icon name="refresh" /> Bulamadın · tekrar et
                                @endif
                            </span>
                            <span class="shrink-0 text-zinc-400">{{ $entry['date'] }}</span>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    {{-- Kart Çalışma Modu --}}
    <template x-teleport="body">
        <div x-show="studying" x-cloak x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-zinc-900/70 p-4 backdrop-blur-sm">
            <div class="w-full max-w-md" x-on:click.outside="studying = false">
                <div class="mb-3 flex items-center justify-between text-sm text-white">
                    <span x-text="`${known} / ${total} öğrenildi`"></span>
                    <button type="button" x-on:click="studying = false" class="rounded-full bg-white/10 px-3 py-1 hover:bg-white/20">Kapat <x-tourdle.pixel-icon name="close" /></button>
                </div>

                <div class="mb-4 h-2 overflow-hidden rounded-full bg-white/20">
                    <div class="h-full rounded-full bg-[#FFCC00] transition-all" x-bind:style="`width: ${total ? (known / total) * 100 : 0}%`"></div>
                </div>

                <template x-if="card">
                    <div class="perspective-[1200px]">
                        {{-- İki yüzlü kart: dokununca yumuşakça döner, arkasında Türkçesi --}}
                        <button
                            type="button"
                            x-on:click="flip()"
                            class="grid w-full text-center transform-3d transition-transform duration-700 ease-[cubic-bezier(0.22,1,0.36,1)] motion-reduce:duration-0"
                            x-bind:class="[flipped ? 'rotate-y-180' : 'rotate-y-0', instant ? 'duration-0!' : '']"
                            x-bind:aria-label="flipped ? 'Kartı çevir: İngilizcesi' : 'Kartı çevir: Türkçesi'"
                            data-study-card
                        >
                            <div class="flex min-h-72 flex-col items-center justify-center rounded-3xl bg-gradient-to-br from-[#003366] via-[#0a4a8a] to-[#1d6fb8] p-8 text-white shadow-2xl backface-hidden [grid-area:1/1]">
                                <div class="text-4xl font-black tracking-widest" x-text="card.word"></div>
                                <div class="mt-4 text-sm text-blue-100">Türkçesini hatırla, sonra karta dokun <x-tourdle.pixel-icon name="tap" /></div>
                            </div>
                            <div class="flex min-h-72 rotate-y-180 flex-col items-center justify-center rounded-3xl bg-white p-8 shadow-2xl backface-hidden [grid-area:1/1] dark:bg-zinc-900">
                                <div class="text-sm font-bold uppercase tracking-widest text-zinc-400" x-text="card.word"></div>
                                <div class="mt-2 text-3xl font-black text-[#003366] dark:text-[#FFCC00]" x-text="card.translation"></div>
                                <div class="mt-4 italic text-zinc-600 dark:text-zinc-300" x-text="card.example ? `“${card.example}”` : ''"></div>
                            </div>
                        </button>

                        <div class="mt-4 grid grid-cols-3 gap-2">
                            <button type="button" x-on:click="repeatLater()" class="rounded-xl bg-amber-500 py-3 font-bold text-white hover:bg-amber-600"><x-tourdle.pixel-icon name="refresh" /> Tekrar</button>
                            <button type="button" x-on:click="speak(card.word.toLowerCase())" class="rounded-xl bg-white/90 py-3 font-bold text-[#003366] hover:bg-white"><x-tourdle.pixel-icon name="speaker" /> Dinle</button>
                            <button type="button" x-on:click="markKnown()" class="rounded-xl bg-emerald-600 py-3 font-bold text-white hover:bg-emerald-700"><x-tourdle.pixel-icon name="check" /> Biliyorum</button>
                        </div>
                    </div>
                </template>

                <template x-if="! card">
                    <div class="rounded-3xl bg-white p-10 text-center shadow-2xl dark:bg-zinc-900">
                        <div class="text-5xl"><x-tourdle.pixel-icon name="party" /></div>
                        <div class="mt-3 text-xl font-black dark:text-white">Tebrikler, hepsini bitirdin!</div>
                        <button type="button" x-on:click="studying = false" class="mt-5 rounded-xl bg-[#003366] px-6 py-2 font-bold text-white">Deftere dön</button>
                    </div>
                </template>
            </div>
        </div>
    </template>
</div>
