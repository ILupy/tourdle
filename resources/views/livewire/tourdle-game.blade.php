<div
    class="flex flex-col items-center justify-center min-h-[80vh] px-0 py-4 sm:p-4 relative"
    x-data="{
        maxLength: {{ $wordOfTheDay?->length ?? 0 }},
        pressedKey: null,
        pressedTimer: null,
        flash(key) {
            this.pressedKey = null;
            clearTimeout(this.pressedTimer);
            requestAnimationFrame(() => {
                this.pressedKey = key;
                this.pressedTimer = setTimeout(() => this.pressedKey = null, 150);
            });
        },
        submit() {
            this.flash('ENTER');
            $wire.submitGuess();
        },
        letters() {
            return Array.from(($wire.currentGuess || '').replace(/[ıİ]/g, 'I').toUpperCase());
        },
        letterAt(index) {
            return this.letters()[index] ?? '';
        },
        press(key) {
            this.flash(key);
            let letters = this.letters();

            if (key === 'BACK') {
                letters.pop();
            } else if (letters.length < this.maxLength) {
                letters.push(key);
            }

            $wire.currentGuess = letters.join('');
        },
        handleKey(event) {
            if (! this.maxLength || $wire.isFinished || event.ctrlKey || event.metaKey || event.altKey) return;
            if (event.target.closest('input, textarea, select, [contenteditable], [data-flux-modal]')) return;

            if (event.key === 'Enter') {
                event.preventDefault();
                this.submit();
            } else if (event.key === 'Backspace') {
                event.preventDefault();
                this.press('BACK');
            } else {
                const key = event.key.replace(/[ıİ]/g, 'I').toUpperCase();

                if (/^[A-Z]$/.test(key)) {
                    event.preventDefault();
                    this.press(key);
                }
            }
        },
    }"
    x-on:keydown.window="handleKey($event)"
>
    @php
        $tileStatusClasses = [
            'correct' => 'bg-green-500 border-green-600 text-white',
            'present' => 'bg-amber-500 border-amber-600 text-white',
            'absent' => 'bg-zinc-400 border-zinc-500 text-white dark:bg-zinc-600 dark:border-zinc-700',
        ];
        // Tiles share the available width (up to 3.75rem each) and the letters
        // scale with the tile, so long words stay big on wide screens and fit on phones.
        $wordLength = $wordOfTheDay?->length ?? 0;
        $boardStyle = 'max-width: '.($wordLength * 3.75 + ($wordLength - 1) * 0.5).'rem';
        $rowStyle = "grid-template-columns: repeat({$wordLength}, minmax(0, 1fr))";
        $rowClasses = 'grid '.($wordLength >= 8 ? 'gap-1 sm:gap-2' : 'gap-1.5 sm:gap-2');
        $tileClasses = '@container relative flex aspect-square items-center justify-center rounded-lg font-black';
        $letterClasses = 'text-[clamp(0.9rem,58cqw,2rem)] leading-none';
    @endphp

    <div class="mb-8 text-center">
        <h1 class="flex justify-center">
            <span class="sr-only">Tourdle</span>
            <img src="{{ asset('images/wordmark-light.png') }}" alt="" class="block h-14 w-auto sm:h-16 dark:hidden">
            <img src="{{ asset('images/wordmark-dark.png') }}" alt="" class="hidden h-14 w-auto sm:h-16 dark:block">
        </h1>
        <p class="text-zinc-500 dark:text-zinc-400 font-medium">ÇOMÜ Ayvacık MYO · Turizm İngilizcesi</p>
        <p class="mt-1 text-xs text-zinc-400">Günün turizm kelimesini İngilizce ipuçlarıyla bul!</p>
    </div>

    {{-- Telafi bandı --}}
    @if ($isCatchUp)
        <div class="mb-6 flex w-full max-w-md items-center gap-3 rounded-2xl bg-violet-50 px-4 py-3 ring-1 ring-violet-200 dark:bg-violet-950/50 dark:ring-violet-900">
            <div><x-tourdle.pixel-icon name="clock" :inline="false" /></div>
            <div class="min-w-0 flex-1">
                <div class="text-sm font-bold text-violet-900 dark:text-violet-100">Kaçırılan gün · {{ $wordOfTheDay->publish_date->translatedFormat('j F l') }}</div>
                <div class="text-xs text-violet-800/80 dark:text-violet-200/80">Telafi oyunu: Shells kazanılmaz ve seriye sayılmaz, ama kelime defterine eklenir.</div>
            </div>
            <a href="{{ route('dashboard') }}" wire:navigate class="shrink-0 text-xs font-semibold text-violet-700 hover:underline dark:text-violet-300">Bugüne dön</a>
        </div>
    @endif

    @if ($wordOfTheDay)
        {{-- İpucu Kartı --}}
        <div class="mb-6 w-full max-w-md overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-zinc-200/80 dark:bg-zinc-900 dark:ring-zinc-800">
            <div class="flex items-center justify-between gap-2 border-b border-zinc-100 px-4 py-2.5 dark:border-zinc-800">
                <div class="flex items-center gap-1.5">
                    <span class="rounded-full bg-[#003366] px-2.5 py-1 text-[11px] font-bold text-white dark:bg-[#FFCC00] dark:text-[#002447]">{{ $wordOfTheDay->length }} HARF</span>
                    @if ($wordOfTheDay->category)
                        <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $wordOfTheDay->category->badgeClasses() }}"><x-tourdle.pixel-icon :name="$wordOfTheDay->category->icon()" /> {{ $wordOfTheDay->category->value }}</span>
                    @endif
                </div>
                <span class="text-[10px] font-semibold uppercase tracking-[0.2em] text-zinc-400">Clue</span>
            </div>

            <div class="flex items-start gap-3 px-4 py-4">
                <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-[#FFCC00]/20"><x-tourdle.pixel-icon name="bulb" :inline="false" /></div>
                @if ($wordOfTheDay->hint)
                    <p class="pt-1 text-base font-medium leading-snug text-zinc-700 dark:text-zinc-200">{{ $wordOfTheDay->hint }}</p>
                @else
                    <p class="pt-1 text-sm text-zinc-500">No clues for this word. Trust the letters!</p>
                @endif
            </div>
        </div>

        <div class="mb-8 grid w-full gap-1.5 sm:gap-2" style="{{ $boardStyle }}">
            {{-- Önceki Tahminler --}}
            @foreach ($this->rows as $rowIndex => $row)
                <div class="{{ $rowClasses }}" style="{{ $rowStyle }}" wire:key="guess-row-{{ $rowIndex }}">
                    @foreach ($row as $cell)
                        <div class="{{ $tileClasses }} border-b-4 {{ $tileStatusClasses[$cell['status']->value] }} transition-all duration-500">
                            <span class="{{ $letterClasses }}">{{ $cell['letter'] }}</span>
                        </div>
                    @endforeach
                </div>
            @endforeach

            {{-- Mevcut Tahmin (Harf Girişi) --}}
            @if (! $isFinished)
                <div class="{{ $rowClasses }}" style="{{ $rowStyle }}" wire:key="current-row">
                    @for ($i = 0; $i < $wordOfTheDay->length; $i++)
                        @php
                            $revealedLetter = $revealedPositions[$i] ?? '';
                        @endphp
                        <div
                            class="{{ $tileClasses }} border-2 transition-transform duration-100 {{ $revealedLetter ? 'border-green-500 text-green-500' : 'border-zinc-300 dark:border-zinc-700 dark:text-white' }}"
                            x-bind:class="{
                                'border-zinc-500 dark:border-zinc-400 text-zinc-900! dark:text-white! scale-105': letterAt({{ $i }}),
                                'border-blue-500! ring-2 ring-blue-200 dark:ring-blue-900': letters().length === {{ $i }},
                            }"
                        >
                            <span class="{{ $letterClasses }}" x-text="letterAt({{ $i }}) || @js($revealedLetter)">{{ $revealedLetter }}</span>
                            @if ($revealedLetter)
                                
                            @endif
                        </div>
                    @endfor
                </div>
            @endif

            {{-- Kalan Boş Satırlar --}}
            @for ($i = count($guesses) + ($isFinished ? 0 : 1); $i < $maxAttempts; $i++)
                <div class="{{ $rowClasses }}" style="{{ $rowStyle }}" wire:key="empty-row-{{ $i }}">
                    @for ($j = 0; $j < $wordOfTheDay->length; $j++)
                        <div class="aspect-square rounded-lg border-2 border-zinc-100 dark:border-zinc-800"></div>
                    @endfor
                </div>
            @endfor
        </div>

        {{-- Tordi'nin yardım kartı --}}
        @if (! $isFinished)
            @php
                $tordiUnlocksIn = max($this::TORDI_UNLOCK_ATTEMPTS - count($guesses), 0);
            @endphp

            <div class="-mt-3 mb-5 w-full max-w-md" data-tordi-state="{{ $tordiUsed ? 'used' : ($tordiUnlocksIn > 0 ? 'locked' : 'ready') }}">
                @if ($tordiUsed)
                    <div class="flex items-center gap-3 rounded-3xl bg-emerald-50 py-2 pe-4 ps-2 ring-1 ring-emerald-200 dark:bg-emerald-950/40 dark:ring-emerald-900">
                        <img src="{{ asset('images/tordi-800.png') }}" alt="" class="h-12 w-auto shrink-0 drop-shadow">
                        <p class="text-sm text-emerald-900 dark:text-emerald-100">
                            <span class="font-bold">Bir harfi fısıldadım!</span> Yeşil çerçeveli kutuya bak <x-tourdle.pixel-icon name="sparkle" />
                            <span class="block text-xs text-emerald-700/80 dark:text-emerald-300/80">Bilirsen kazancından {{ $this::TORDI_COST }} Shells ve {{ $this::TORDI_COST }} puan düşülecek.</span>
                        </p>
                    </div>
                @elseif ($tordiUnlocksIn > 0)
                    <div class="flex items-center gap-3 rounded-3xl bg-white py-2 pe-4 ps-2 shadow-sm ring-1 ring-zinc-200/80 dark:bg-zinc-900 dark:ring-zinc-800">
                        <img src="{{ asset('images/tordi-800.png') }}" alt="" class="h-12 w-auto shrink-0 opacity-80 saturate-50">
                        <p class="min-w-0 flex-1 text-sm text-zinc-600 dark:text-zinc-300">
                            <span class="font-bold text-zinc-800 dark:text-zinc-100">Tordi burada!</span>
                            {{ $tordiUnlocksIn }} tahmin sonra sana bir harf fısıldayabilirim.
                            <span class="whitespace-nowrap text-xs text-zinc-400">(-{{ $this::TORDI_COST }} Shells ve puan)</span>
                        </p>
                        <div class="flex shrink-0 gap-1" aria-label="{{ count($guesses) }} / {{ $this::TORDI_UNLOCK_ATTEMPTS }} tahmin">
                            @for ($i = 0; $i < $this::TORDI_UNLOCK_ATTEMPTS; $i++)
                                <span @class(['size-2.5 rounded-full', 'bg-emerald-500' => $i < count($guesses), 'bg-zinc-200 dark:bg-zinc-700' => $i >= count($guesses)])></span>
                            @endfor
                        </div>
                    </div>
                @else
                    <div class="relative flex items-center gap-2 overflow-hidden rounded-3xl bg-gradient-to-r from-emerald-500 via-emerald-500 to-teal-500 py-2 pe-2 ps-1 shadow-lg shadow-emerald-900/25 ring-1 ring-white/20 sm:gap-3">
                        <div class="pointer-events-none absolute -right-6 -top-8 size-24 rounded-full bg-white/15"></div>
                        <div class="pointer-events-none absolute -bottom-10 left-16 size-20 rounded-full bg-[#FFCC00]/20"></div>

                        <div class="relative shrink-0">
                            <img src="{{ asset('images/tordi-800.png') }}" alt="Tordi" class="h-16 w-auto drop-shadow-lg animate-tordi-wiggle">
                            <span class="absolute -right-1 -top-1 rounded-full bg-rose-500 px-1.5 py-0.5 text-[10px] font-black text-white shadow ring-2 ring-white">-{{ $this::TORDI_COST }}</span>
                        </div>

                        <div class="relative min-w-0 flex-1">
                            <div class="relative rounded-2xl rounded-bl-sm bg-white px-3 py-2 text-[13px] font-semibold leading-snug text-emerald-900 shadow-md sm:text-sm">
                                Takıldın mı? Sana bir harf fısıldayayım! <x-tourdle.pixel-icon name="speech" />
                            </div>
                        </div>

                        <button
                            type="button"
                            wire:click="useTordiHint"
                            wire:loading.attr="disabled"
                            wire:target="useTordiHint"
                            aria-label="Tordi'den bir harf iste!"
                            class="relative shrink-0 rounded-2xl bg-[#FFCC00] px-3 py-3 text-sm font-black text-[#002447] shadow-md transition hover:-translate-y-0.5 hover:bg-yellow-300 hover:shadow-lg disabled:opacity-60 sm:px-4"
                        >
                            <span wire:loading.remove wire:target="useTordiHint" class="flex flex-col items-center leading-tight">
                                <span class="inline-flex items-center gap-1"><x-tourdle.pixel-icon name="bulb" /> Harf iste</span>
                                <span class="mt-0.5 rounded-full bg-[#002447]/10 px-1.5 text-[10px] font-bold">-{{ $this::TORDI_COST }} Shells</span>
                            </span>
                            <span wire:loading wire:target="useTordiHint">Fısıldıyor…</span>
                        </button>
                    </div>
                @endif
            </div>
        @endif

        @if (! $isFinished)
            <div class="w-full max-w-sm">
                <flux:error name="currentGuess" class="mb-2 text-center" />

                <flux:button variant="primary" x-on:click="$wire.submitGuess()" class="h-12 w-full text-lg font-bold uppercase tracking-widest">
                    Yola Çık!
                </flux:button>
            </div>

            {{-- Ekran Klavyesi --}}
            <div class="mt-6 flex w-full max-w-lg flex-col gap-1.5 select-none">
                @foreach ($this::KEYBOARD_ROWS as $keyboardRow)
                    <div class="flex justify-center gap-1">
                        @if ($loop->last)
                            <button type="button" data-key="ENTER" x-on:click="submit()" x-bind:class="pressedKey === 'ENTER' && 'scale-90 brightness-90 ring-2 ring-[#FFCC00] dark:ring-[#FFCC00]'" class="h-12 rounded-md bg-zinc-200 px-2 text-xs font-bold transition duration-100 ease-out active:scale-90 active:brightness-90 dark:bg-zinc-700 dark:text-white">
                                GİR
                            </button>
                        @endif

                        @foreach ($keyboardRow as $key)
                            @php
                                $keyStatus = $this->keyboardStatuses[$key] ?? null;
                            @endphp
                            <button
                                type="button"
                                data-key="{{ $key }}"
                                x-on:click="press(@js($key))"
                                x-bind:class="pressedKey === @js($key) && 'scale-90 brightness-90 ring-2 ring-[#FFCC00] dark:ring-[#FFCC00]'"
                                class="h-12 min-w-0 flex-1 max-w-10 rounded-md text-sm font-bold transition duration-100 ease-out active:scale-90 active:brightness-90 {{ $keyStatus ? $tileStatusClasses[$keyStatus->value] : 'bg-zinc-200 dark:bg-zinc-700 dark:text-white' }}"
                            >
                                {{ $key }}
                            </button>
                        @endforeach

                        @if ($loop->last)
                            <button type="button" data-key="BACK" x-on:click="press('BACK')" x-bind:class="pressedKey === 'BACK' && 'scale-90 brightness-90 ring-2 ring-[#FFCC00] dark:ring-[#FFCC00]'" class="h-12 rounded-md bg-zinc-200 px-2 text-sm font-bold transition duration-100 ease-out active:scale-90 active:brightness-90 dark:bg-zinc-700 dark:text-white" aria-label="Sil">
                                <x-tourdle.pixel-icon name="backspace" :inline="false" />
                            </button>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    @endif

    {{-- Mesaj Paneli --}}
    @if ($message)
        <div class="mt-8 p-6 rounded-2xl text-center shadow-lg border {{ $status === 'won' ? 'bg-green-50 border-green-200 text-green-800 dark:bg-green-950 dark:border-green-800 dark:text-green-200' : ($status === 'lost' ? 'bg-red-50 border-red-200 text-red-800 dark:bg-red-950 dark:border-red-800 dark:text-red-200' : 'bg-blue-50 border-blue-200 text-blue-800 dark:bg-blue-950 dark:border-blue-800 dark:text-blue-200') }}">
            <div class="text-xl font-bold mb-1">{{ $message }}</div>
            <div class="text-sm opacity-75">Sıradaki tur için yarın gelmeyi unutma!</div>

            @if ($this->shareText)
                <div
                    class="mt-4"
                    x-data="{
                        copied: false,
                        text: @js($this->shareText),
                        async share() {
                            if (navigator.share && /Mobi|Android|iPhone/i.test(navigator.userAgent)) {
                                try { await navigator.share({ text: this.text }); return; } catch (error) { if (error.name === 'AbortError') return; }
                            }

                            if (navigator.clipboard && window.isSecureContext) {
                                await navigator.clipboard.writeText(this.text);
                            } else {
                                const field = document.createElement('textarea');
                                field.value = this.text;
                                field.style.position = 'fixed';
                                field.style.opacity = '0';
                                document.body.appendChild(field);
                                field.select();
                                document.execCommand('copy');
                                field.remove();
                            }

                            this.copied = true;
                            setTimeout(() => this.copied = false, 2500);
                        },
                    }"
                >
                    <pre class="mx-auto mb-3 inline-block rounded-xl bg-white/60 px-4 py-2 text-left font-sans text-lg leading-tight dark:bg-black/20">{{ $this->resultGrid }}</pre>
                    <div>
                        <button type="button" x-on:click="share()" class="inline-flex items-center gap-2 rounded-full bg-[#003366] px-5 py-2.5 text-sm font-bold text-white shadow-lg transition hover:-translate-y-0.5 hover:bg-[#0a4a8a] dark:bg-[#FFCC00] dark:text-[#002447]">
                            <span x-show="! copied"><x-tourdle.pixel-icon name="share" /> Sonucu paylaş</span>
                            <span x-show="copied" x-cloak><x-tourdle.pixel-icon name="check" /> Kopyalandı! WhatsApp'a yapıştır</span>
                        </button>
                    </div>
                </div>
            @endif
        </div>
    @endif

    {{-- Kelime Kartı (oyun bitince) --}}
    @if ($wordCard = $this->wordCard)
        <div
            class="mt-8 w-full max-w-md rounded-3xl bg-white px-6 py-7 text-center shadow-lg shadow-zinc-900/5 ring-1 ring-zinc-200 dark:bg-zinc-900 dark:ring-zinc-800"
            x-data="{
                speaking: null,
                speak(text, key) {
                    if (! ('speechSynthesis' in window)) return;
                    const utterance = new SpeechSynthesisUtterance(text);
                    utterance.lang = 'en-GB';
                    utterance.rate = 0.85;
                    utterance.onend = () => this.speaking = null;
                    this.speaking = key;
                    window.speechSynthesis.cancel();
                    window.speechSynthesis.speak(utterance);
                },
            }"
        >
            <div class="text-[11px] font-semibold uppercase tracking-[0.25em] text-zinc-400">Word Card · Kelime Kartı</div>

            {{-- Kelime ve anlamı --}}
            <div class="mt-5 text-4xl font-black tracking-tight text-zinc-900 break-words sm:text-5xl dark:text-white">{{ ucfirst(strtolower($wordCard['word'])) }}</div>

            @if ($wordCard['translation'])
                <div class="mt-2 text-lg text-zinc-500 dark:text-zinc-400">{{ $wordCard['translation'] }}</div>
            @endif

            <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
                <button
                    type="button"
                    x-on:click="speak(@js(strtolower($wordCard['word'])), 'word')"
                    class="inline-flex items-center gap-1.5 rounded-full bg-[#003366] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#0a4a8a]"
                    x-bind:class="speaking === 'word' && 'animate-pulse'"
                    aria-label="Kelimeyi dinle"
                ><x-tourdle.pixel-icon name="speaker" /> Dinle</button>
                @if ($wordCard['category'])
                    <span class="inline-flex items-center gap-1 rounded-full bg-zinc-100 px-3 py-2 text-sm text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300"><x-tourdle.pixel-icon :name="$wordCard['category']->icon()" /> {{ $wordCard['category']->value }}</span>
                @endif
            </div>

            {{-- Örnek cümle --}}
            @if ($wordCard['example'])
                <div class="mt-6 border-t border-zinc-100 pt-5 dark:border-zinc-800">
                    <p class="text-lg leading-relaxed text-zinc-700 dark:text-zinc-200">“{!! $wordCard['exampleHtml'] !!}”</p>
                    <button
                        type="button"
                        x-on:click="speak(@js($wordCard['example']), 'example')"
                        class="mt-2 text-sm font-medium text-zinc-400 transition hover:text-[#003366] dark:hover:text-[#FFCC00]"
                        x-bind:class="speaking === 'example' && 'animate-pulse'"
                    ><x-tourdle.pixel-icon name="speaker" /> Cümleyi dinle</button>
                </div>
            @endif

            <a href="{{ route('word-book') }}" wire:navigate class="mt-5 inline-block text-xs font-semibold uppercase tracking-widest text-green-600 hover:underline">
                <x-tourdle.pixel-icon name="check" /> Defterine eklendi
            </a>
        </div>
    @endif

    {{-- Cümle Tamamlama (tekrar oyunu) --}}
    @if ($isFinished && $wordOfTheDay && ! $isCatchUp)
        {{-- Kelime yeni bilindiyse 1,5 sn sonra belirir ve sayfa ona kayar --}}
        <div
            class="w-full max-w-md scroll-mt-24"
            x-data="{ visible: {{ $revealSentenceAfterWin ? 'false' : 'true' }} }"
            x-init="
                if (! visible) {
                    setTimeout(() => {
                        visible = true;
                        $nextTick(() => $el.scrollIntoView({ behavior: 'smooth', block: 'center' }));
                    }, 1500);
                }
            "
            x-show="visible"
            x-transition:enter="transition duration-500 ease-out"
            x-transition:enter-start="opacity-0 translate-y-4"
            x-transition:enter-end="opacity-100 translate-y-0"
            @if ($revealSentenceAfterWin) x-cloak @endif
            data-sentence-reveal="{{ $revealSentenceAfterWin ? 'delayed' : 'immediate' }}"
        >
            <livewire:sentence-challenge :key="'sentence-'.$wordOfTheDay->id" />
        </div>
    @endif

    {{-- İstatistikler --}}
    @if ($isFinished && $wordOfTheDay && ! $isCatchUp)
        <div class="mt-8 grid w-full max-w-md grid-cols-4 gap-2">
            @foreach ([
                ['Oynanan', $this->stats['played'], 'book'],
                ['Kazanma', '%'.$this->stats['winRate'], 'trophy'],
                ['Galibiyet', $this->stats['wins'], 'star'],
                ['Seri', $this->stats['streak'], 'fire'],
            ] as [$label, $value, $icon])
                <div class="rounded-2xl bg-white px-2 py-3 text-center shadow-sm ring-1 ring-zinc-200/80 dark:bg-zinc-900 dark:ring-zinc-800">
                    <div class="flex justify-center"><x-tourdle.pixel-icon :name="$icon" :inline="false" /></div>
                    <div class="text-xl font-black tabular-nums text-zinc-900 dark:text-white">{{ $value }}</div>
                    <div class="text-[10px] font-medium uppercase tracking-wider text-zinc-400">{{ $label }}</div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Kaçırılan Günler --}}
    @if ($this->missedDays->isNotEmpty())
        <div class="mt-8 w-full max-w-md rounded-3xl bg-white p-5 shadow-sm ring-1 ring-zinc-200/80 dark:bg-zinc-900 dark:ring-zinc-800">
            <div class="mb-1 font-bold text-zinc-900 dark:text-white"><span class="inline-flex items-center gap-1.5"><x-tourdle.pixel-icon name="clock" /> Kaçırdığın günler</span></div>
            <p class="mb-4 text-xs text-zinc-500">Son {{ $this::CATCH_UP_DAYS }} günün kelimelerini puansız oynayabilirsin. Öğrendiğin her kelime defterine eklenir.</p>

            <div class="space-y-2">
                @foreach ($this->missedDays as $missedWord)
                    <a
                        href="{{ route('catch-up', $missedWord) }}"
                        wire:navigate
                        wire:key="missed-{{ $missedWord->id }}"
                        class="group flex items-center gap-3 rounded-2xl bg-zinc-50 px-4 py-3 transition hover:-translate-y-0.5 hover:bg-violet-50 hover:shadow-sm dark:bg-zinc-800/60 dark:hover:bg-violet-950/50"
                    >
                        <div class="flex size-11 shrink-0 flex-col items-center justify-center rounded-xl bg-white text-center shadow-sm ring-1 ring-zinc-200 dark:bg-zinc-900 dark:ring-zinc-700">
                            <span class="text-base font-black leading-none text-zinc-900 dark:text-white">{{ $missedWord->publish_date->format('j') }}</span>
                            <span class="text-[9px] font-semibold uppercase text-zinc-400">{{ $missedWord->publish_date->translatedFormat('M') }}</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="text-sm font-semibold text-zinc-800 dark:text-zinc-100">{{ $missedWord->publish_date->translatedFormat('l') }}</div>
                            <div class="text-xs text-zinc-500">{{ $missedWord->length }} harf @if ($missedWord->category) · <x-tourdle.pixel-icon :name="$missedWord->category->icon()" /> {{ $missedWord->category->value }} @endif</div>
                        </div>
                        <span class="shrink-0 rounded-full bg-violet-600 px-3 py-1.5 text-xs font-bold text-white transition group-hover:bg-violet-700">Oyna →</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Alt Bar: Karakter, Shells ve Puan --}}
    <div class="mt-10 w-full max-w-md rounded-3xl bg-gradient-to-r from-[#002447] to-[#0b4f8a] p-2 text-white shadow-lg shadow-blue-950/20">
        <div class="flex items-center gap-2">
            <a href="{{ route('market') }}" wire:navigate class="shrink-0 rounded-2xl bg-gradient-to-b {{ auth()->user()->character()->backgroundClasses() }} p-1.5 transition hover:scale-105" title="Market'te karakterini değiştir">
                <x-tourdle.pixel-avatar :character="auth()->user()->character()" :size="64" />
            </a>
            <div class="flex min-w-0 flex-1 gap-2">
                <div class="min-w-0 flex-1 rounded-2xl bg-white/10 px-2 py-2 ring-1 ring-white/10 sm:px-3">
                    <div class="flex items-center gap-1 text-lg font-black leading-none tabular-nums"><x-tourdle.pixel-icon name="shell" :inline="false" /> {{ auth()->user()->total_shells }}</div>
                    <div class="mt-0.5 text-[10px] uppercase tracking-widest text-blue-100/70">Shells</div>
                </div>
                <div class="min-w-0 flex-1 rounded-2xl bg-white/10 px-2 py-2 ring-1 ring-white/10 sm:px-3">
                    <div class="flex items-center gap-1 text-lg font-black leading-none tabular-nums"><x-tourdle.pixel-icon name="star" :inline="false" /> {{ auth()->user()->total_points }}</div>
                    <div class="mt-0.5 text-[10px] uppercase tracking-widest text-blue-100/70">Puan</div>
                </div>
            </div>
            <a href="{{ route('market') }}" wire:navigate aria-label="Market" class="flex shrink-0 items-center gap-1 rounded-2xl bg-[#FFCC00] p-2 text-xs font-black text-[#002447] transition hover:bg-yellow-300 sm:px-3"><x-tourdle.pixel-icon name="bag" :inline="false" /><span class="hidden sm:inline">Market</span></a>
        </div>
        <div class="mt-2 truncate px-2 pb-1 text-xs text-blue-100/80">
            <x-tourdle.pixel-icon name="cap" />
            @if (auth()->user()->department)
                {{ auth()->user()->department->value }}
            @else
                <a href="{{ route('profile.edit') }}" wire:navigate class="font-bold text-[#FFCC00] hover:underline">Bölümünü seç →</a>
            @endif
        </div>
    </div>
</div>
