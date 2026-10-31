<div
    class="flex flex-col items-center justify-start min-h-[80vh] px-0 py-4 sm:justify-center sm:p-4 relative"
    x-data="{
        maxLength: {{ $wordOfTheDay?->length ?? 0 }},
        pressedKey: null,
        shaking: false,
        rejection: '',
        rejectionTimer: null,
        reject(message, sticky = false) {
            this.shaking = false;
            requestAnimationFrame(() => this.shaking = true);
            setTimeout(() => this.shaking = false, 500);
            this.rejection = message;
            clearTimeout(this.rejectionTimer);
            if (! sticky) this.rejectionTimer = setTimeout(() => this.rejection = '', 2400);
        },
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
        typeFromDevice(input) {
            const letters = Array.from(input.value.replace(/[ıİ]/g, 'I').toUpperCase().replace(/[^A-Z]/g, '')).slice(0, this.maxLength);
            const typed = letters.join('');

            if (letters.length > this.letters().length) {
                this.flash(letters[letters.length - 1]);
            }

            if (input.value !== typed) {
                input.value = typed;
            }

            $wire.currentGuess = typed;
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
    x-on:guess-rejected.window="reject($event.detail.message, $event.detail.sticky)"
>
    @php
        $tileStatusClasses = [
            'correct' => 'bg-emerald-500 border-emerald-600 text-white',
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
        // The guessed row turns over tile by tile; a won row then jumps in a wave.
        $revealStepMs = 250;
        $revealMs = $wordLength * $revealStepMs + 250;
        $winWaveMs = $revealMs + 250 + $wordLength * 100 + 600;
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
        <div class="mb-6 flex w-full max-w-md items-center gap-3 rounded-2xl bg-blue-50 px-4 py-3 ring-1 ring-blue-200 dark:bg-blue-950/50 dark:ring-blue-900">
            <div><x-tourdle.pixel-icon name="clock" :inline="false" /></div>
            <div class="min-w-0 flex-1">
                <div class="text-sm font-bold text-blue-900 dark:text-blue-100">Kaçırılan gün · {{ $wordOfTheDay->publish_date->translatedFormat('j F l') }}</div>
                <div class="text-xs text-blue-800/80 dark:text-blue-200/80">Telafi oyunu: Shells kazanılmaz ve seriye sayılmaz, ama kelime defterine eklenir.</div>
            </div>
            <a href="{{ route('dashboard') }}" wire:navigate class="shrink-0 text-xs font-semibold text-blue-700 hover:underline dark:text-blue-300">Bugüne dön</a>
        </div>
    @endif

    {{-- Seri uyarısı: akşam olmuş ve bugünün kelimesi henüz bitmemişse --}}
    @if ($streakAtRisk = $this->streakAtRisk)
        <div
            class="mb-6 flex w-full max-w-md items-center gap-3 rounded-2xl bg-gradient-to-r from-amber-100 to-[#FFCC00]/30 px-4 py-3 ring-1 ring-amber-300/70 dark:from-amber-950/60 dark:to-amber-900/30 dark:ring-amber-800"
            x-data="{
                left: '',
                tick() {
                    const midnight = new Date();
                    midnight.setHours(24, 0, 0, 0);
                    const minutes = Math.max(0, Math.floor((midnight - new Date()) / 60000));
                    this.left = minutes >= 60 ? `${Math.floor(minutes / 60)} sa ${minutes % 60} dk` : `${minutes} dk`;
                },
            }"
            x-init="tick(); setInterval(() => tick(), 30000)"
            data-streak-warning
        >
            <x-tourdle.pixel-icon name="fire" :size="32" :inline="false" class="shrink-0" />
            <div class="min-w-0 text-sm">
                <div class="font-black text-amber-950 dark:text-amber-100">{{ $streakAtRisk }} günlük serin bitmek üzere!</div>
                <div class="text-amber-900/80 dark:text-amber-200/80">Gece yarısına <strong x-text="left"></strong> kaldı. Bugünün kelimesini bul, serin devam etsin.</div>
            </div>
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

        <div class="relative mb-8 grid w-full gap-1.5 sm:gap-2" style="{{ $boardStyle }}">
            {{-- Kutucuklara dokununca telefonun kendi klavyesi açılır (hangisi olacağı kullanıcıya kalmış) --}}
            @if (! $isFinished)
                <input
                    type="text"
                    wire:key="device-keyboard-input"
                    aria-label="Tahminini yaz"
                    autocomplete="off"
                    autocorrect="off"
                    autocapitalize="characters"
                    spellcheck="false"
                    enterkeyhint="go"
                    maxlength="{{ $wordOfTheDay->length }}"
                    class="absolute inset-0 z-10 size-full cursor-pointer bg-transparent text-base text-transparent caret-transparent opacity-0 outline-none"
                    x-effect="if ($el.value !== letters().join('')) $el.value = letters().join('')"
                    x-on:input="typeFromDevice($el)"
                    x-on:keydown.enter.prevent="submit()"
                    data-device-keyboard
                >
            @endif

            {{-- Önceki Tahminler --}}
            @foreach ($this->rows as $rowIndex => $row)
                @php
                    $revealing = $rowIndex === $revealRowIndex;
                    $winningRow = $revealing && $status === 'won';
                @endphp
                <div class="{{ $rowClasses }}" style="{{ $rowStyle }}" wire:key="guess-row-{{ $rowIndex }}" @if ($revealing) data-revealing-row @endif>
                    @foreach ($row as $cell)
                        <div
                            @class([$tileClasses, 'border-b-4', $tileStatusClasses[$cell['status']->value], 'tile-reveal' => $revealing, 'tile-win' => $winningRow])
                            data-tile="{{ $cell['status']->value }}"
                            @if ($revealing) style="--reveal-delay: {{ $loop->index * $revealStepMs }}ms; --win-delay: {{ $revealMs + 250 + $loop->index * 100 }}ms" @endif
                        >
                            <span class="{{ $letterClasses }}">{{ $cell['letter'] }}</span>
                        </div>
                    @endforeach
                </div>
            @endforeach

            {{-- Mevcut Tahmin (Harf Girişi) --}}
            @if (! $isFinished)
                <div class="{{ $rowClasses }} relative" style="{{ $rowStyle }}" wire:key="current-row" data-current-row x-bind:class="shaking && 'animate-shake'">
                    {{-- Geçersiz tahmin: satır sallanır, uyarı kutucukların hemen üstünde belirir --}}
                    <div
                        x-show="rejection"
                        x-cloak
                        x-transition:enter="transition duration-200 ease-out"
                        x-transition:enter-start="opacity-0 translate-y-1"
                        x-transition:leave="transition duration-300 ease-in"
                        x-transition:leave-end="opacity-0"
                        class="pointer-events-none absolute bottom-full left-1/2 z-20 mb-2 w-max max-w-[min(18rem,90vw)] -translate-x-1/2 rounded-xl bg-zinc-900 px-3 py-2 text-center text-sm font-bold text-white shadow-lg dark:bg-white dark:text-zinc-900"
                        role="alert"
                        x-text="rejection"
                        data-guess-rejection
                    ></div>
                    @for ($i = 0; $i < $wordOfTheDay->length; $i++)
                        @php
                            $revealedLetter = $revealedPositions[$i] ?? '';
                        @endphp
                        <div
                            class="{{ $tileClasses }} border-2 transition-transform duration-100 {{ $revealedLetter ? 'border-blue-500 text-blue-500' : 'border-zinc-300 dark:border-zinc-700 dark:text-white' }}"
                            x-bind:class="{
                                'border-zinc-500 dark:border-zinc-400 text-zinc-900! dark:text-white! scale-105': letterAt({{ $i }}),
                                'border-emerald-500! ring-2 ring-emerald-200 dark:ring-emerald-900': letters().length === {{ $i }},
                            }"
                        >
                            <span class="{{ $letterClasses }}" x-text="letterAt({{ $i }}) || @js($revealedLetter)">{{ $revealedLetter }}</span>
                            @if ($revealedLetter)
                                
                            @endif
                        </div>
                    @endfor
                </div>
            @endif

            {{-- Sıradaki boş satır: tahta tahmin ettikçe büyür, klavye de yavaşça aşağı iner --}}
            @for ($i = count($guesses) + 1; ! $isFinished && $i < min(count($guesses) + 2, $maxAttempts); $i++)
                <div class="{{ $rowClasses }} overflow-hidden motion-safe:animate-row-in" style="{{ $rowStyle }}" wire:key="empty-row-{{ $i }}" data-empty-row>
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
                    <div class="flex items-center gap-3 rounded-3xl bg-blue-50 py-2 pe-4 ps-2 ring-1 ring-blue-200 dark:bg-blue-950/40 dark:ring-blue-900">
                        <img src="{{ asset('images/tordi-800.png') }}" alt="" class="h-12 w-auto shrink-0 drop-shadow">
                        <p class="text-sm text-blue-900 dark:text-blue-100">
                            <span class="font-bold">Bir harfi fısıldadım!</span> Mavi çerçeveli kutuya bak <x-tourdle.pixel-icon name="sparkle" />
                            <span class="block text-xs text-blue-700/80 dark:text-blue-300/80">Bilirsen kazancından {{ $this::TORDI_COST }} Shells ve {{ $this::TORDI_COST }} puan düşülecek.</span>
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
                    <div class="relative flex items-center gap-2 overflow-hidden rounded-3xl bg-gradient-to-r from-blue-800 via-blue-700 to-blue-600 py-2 pe-2 ps-1 shadow-lg shadow-blue-900/25 ring-1 ring-white/20 sm:gap-3">
                        <div class="pointer-events-none absolute -right-6 -top-8 size-24 rounded-full bg-white/15"></div>
                        <div class="pointer-events-none absolute -bottom-10 left-16 size-20 rounded-full bg-[#FFCC00]/20"></div>

                        <div class="relative shrink-0">
                            <img src="{{ asset('images/tordi-800.png') }}" alt="Tordi" class="h-16 w-auto drop-shadow-lg animate-tordi-wiggle">
                            <span class="absolute -right-1 -top-1 rounded-full bg-red-500 px-1.5 py-0.5 text-[10px] font-black text-white shadow ring-2 ring-white">-{{ $this::TORDI_COST }}</span>
                        </div>

                        <div class="relative min-w-0 flex-1">
                            <div class="relative rounded-2xl rounded-bl-sm bg-white px-3 py-2 text-[13px] font-semibold leading-snug text-blue-900 shadow-md sm:text-sm">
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
                                <span class="mt-0.5 whitespace-nowrap rounded-full bg-[#002447]/10 px-1.5 text-[10px] font-bold">-{{ $this::TORDI_COST }} Shells &amp; Puan</span>
                            </span>
                            <span wire:loading wire:target="useTordiHint">Fısıldıyor…</span>
                        </button>
                    </div>
                @endif
            </div>
        @endif

        @if (! $isFinished)
            <div class="w-full max-w-sm">

                <flux:button variant="primary" x-on:click="$wire.submitGuess()" class="h-12 w-full text-lg font-bold uppercase tracking-widest">
                    Yola Çık!
                </flux:button>
            </div>

            {{-- Ekran Klavyesi --}}
            {{-- Yeni satır açılınca (satır animasyonu bitince) sayfa klavyeyi ekranın alt ortasına getirir;
                 telefonun kendi klavyesi açıksa yazılan satırı ortalar. --}}
            <div
                class="mt-6 flex w-full max-w-lg scroll-mb-[calc(5.5rem+env(safe-area-inset-bottom))] lg:scroll-mb-4 flex-col gap-1.5 select-none"
                data-game-keyboard
                x-data="{
                    follow() {
                        setTimeout(() => {
                            const behavior = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';
                            const typingOnDevice = document.activeElement?.matches('[data-device-keyboard]');
                            const target = typingOnDevice ? document.querySelector('[data-current-row]') : this.$el;

                            target?.scrollIntoView({ behavior, block: typingOnDevice ? 'center' : 'end' });
                        }, 650);
                    },
                }"
                x-on:guess-added.window="follow()"
            >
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
                                @class([
                                    'h-12 min-w-0 flex-1 max-w-10 rounded-md text-sm font-bold transition duration-100 ease-out active:scale-90 active:brightness-90',
                                    $keyStatus ? $tileStatusClasses[$keyStatus->value] : 'bg-zinc-200 dark:bg-zinc-700 dark:text-white',
                                    'key-after-reveal' => $revealRowIndex !== null,
                                ])
                                style="--key-delay: {{ $revealMs }}ms"
                                @if ($keyStatus) data-tile="{{ $keyStatus->value }}" @endif
                            >
                                {{ $key }}
                            </button>
                        @endforeach

                        @if ($loop->last)
                            <button type="button" data-key="BACK" x-on:click="press('BACK')" x-bind:class="pressedKey === 'BACK' && 'scale-90 brightness-90 ring-2 ring-[#FFCC00] dark:ring-[#FFCC00]'" class="h-12 rounded-md bg-zinc-200 px-2 text-sm font-bold transition duration-100 ease-out active:scale-90 active:brightness-90 dark:bg-zinc-700 dark:text-white" aria-label="Sil">
                                <x-tourdle.pixel-icon name="backspace" :inline="false" :size="16" />
                            </button>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    @endif

    {{-- Sonuç Kartı --}}
    @if ($message)
        @php
            $won = $status === 'won';
            $finishedGame = $isFinished && $wordOfTheDay && $guesses !== [];
            $results = $this->classResults;
            $tileColors = [
                \App\Enums\LetterStatus::Correct->value => 'bg-emerald-500',
                \App\Enums\LetterStatus::Present->value => 'bg-amber-400',
                \App\Enums\LetterStatus::Absent->value => 'bg-white/25',
            ];
        @endphp

        <div class="mt-8 w-full max-w-md overflow-hidden rounded-[2rem] bg-gradient-to-br from-blue-900 via-blue-800 to-blue-700 text-white shadow-xl shadow-blue-950/20 ring-1 ring-white/10" data-result-card>
            <div class="relative px-6 pb-5 pt-6 text-center">
                <div class="pointer-events-none absolute -right-10 -top-12 size-40 rounded-full bg-white/5"></div>
                <div class="pointer-events-none absolute -bottom-16 -left-8 size-36 rounded-full bg-[#FFCC00]/10"></div>

                @if ($finishedGame)
                    <div class="relative mx-auto mb-3 w-fit">
                        <x-tourdle.pixel-avatar :character="auth()->user()->character()" :size="64" @class(['drop-shadow-[0_6px_6px_rgba(0,0,0,0.35)]', 'animate-pop-in' => $won]) />
                        <x-tourdle.pixel-icon :name="$won ? 'sparkle' : 'heart'" :inline="false" class="absolute -right-4 -top-2 animate-float" />
                    </div>

                    <div class="relative text-[11px] font-bold uppercase tracking-[0.25em] text-blue-200/80">
                        {{ $won ? count($guesses) : 'X' }}/{{ $this::MAX_ATTEMPTS }} · {{ $wordOfTheDay->publish_date->translatedFormat('j F') }}{{ $isCatchUp ? ' · telafi' : '' }}
                    </div>
                    <h2 class="relative mt-1 text-2xl font-black tracking-tight">{{ $this->resultTitle }}</h2>
                @endif

                <p class="relative mt-1 text-sm text-blue-100/85">{{ $message }}</p>

                @if ($finishedGame && ! $isCatchUp)
                    <div class="relative mt-4 flex flex-wrap justify-center gap-2 text-xs font-bold">
                        @if ($won)
                            <span class="inline-flex items-center gap-1 rounded-full bg-[#FFCC00] px-3 py-1.5 text-[#002447]"><x-tourdle.pixel-icon name="shell" /> +{{ $shellsEarned }} Shells</span>
                            <span class="inline-flex items-center gap-1 rounded-full bg-white/15 px-3 py-1.5 ring-1 ring-white/20"><x-tourdle.pixel-icon name="star" /> +{{ $shellsEarned }} puan</span>
                        @endif
                        @if ($tordiUsed)
                            <span class="inline-flex items-center gap-1 rounded-full bg-white/15 px-3 py-1.5 ring-1 ring-white/20"><x-tourdle.pixel-icon name="tordi" /> Tordi -{{ $this::TORDI_COST }}</span>
                        @endif
                        @if ($this->stats['streak'] > 0)
                            <span class="inline-flex items-center gap-1 rounded-full bg-white/15 px-3 py-1.5 ring-1 ring-white/20"><x-tourdle.pixel-icon name="fire" /> {{ $this->stats['streak'] }} gün seri</span>
                        @endif
                    </div>
                @endif

                @if ($finishedGame)
                    {{-- Renkli sonuç ızgarası (harfler gizli) --}}
                    <div class="relative mx-auto mt-5 flex w-fit flex-col gap-1" aria-label="Sonuç ızgarası">
                        @foreach ($this->rows as $row)
                            <div class="flex gap-1">
                                @foreach ($row as $cell)
                                    <span class="size-4 rounded-[4px] {{ $tileColors[$cell['status']->value] }}" data-tile="{{ $cell['status']->value }}"></span>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Bugün sınıf nasıl yaptı? --}}
            @if ($results && $results['played'] > 0)
                @php($maxBar = max(1, max($results['distribution'])))
                <div class="border-t border-white/10 bg-black/10 px-6 py-5" data-class-results>
                    <div class="flex items-center justify-between gap-3">
                        <h3 class="flex items-center gap-2 text-sm font-black"><x-tourdle.pixel-icon name="chart" /> Bugün sınıf nasıl yaptı?</h3>
                        <span class="text-[11px] text-blue-100/70">{{ $results['played'] }} kişi oynadı</span>
                    </div>

                    <div class="mt-3 grid grid-cols-3 gap-2 text-center">
                        <div class="rounded-xl bg-white/10 px-2 py-2">
                            <div class="text-lg font-black tabular-nums">{{ $results['won'] }}</div>
                            <div class="text-[10px] uppercase tracking-wider text-blue-100/70">buldu</div>
                        </div>
                        <div class="rounded-xl bg-white/10 px-2 py-2">
                            <div class="text-lg font-black tabular-nums">%{{ (int) round($results['won'] / $results['played'] * 100) }}</div>
                            <div class="text-[10px] uppercase tracking-wider text-blue-100/70">başarı</div>
                        </div>
                        <div class="rounded-xl bg-white/10 px-2 py-2">
                            <div class="text-lg font-black tabular-nums">{{ $results['won'] > 0 ? $results['average'] : '—' }}</div>
                            <div class="text-[10px] uppercase tracking-wider text-blue-100/70">ort. deneme</div>
                        </div>
                    </div>

                    <div class="mt-4 space-y-1.5">
                        @foreach ($results['distribution'] as $attempt => $count)
                            @php($isMine = (string) $results['mine'] === (string) $attempt)
                            <div class="flex items-center gap-2 text-xs">
                                <span class="w-3 text-right font-bold tabular-nums text-blue-100/80">{{ $attempt }}</span>
                                <div class="h-5 flex-1 rounded-md bg-white/5">
                                    <div
                                        @class([
                                            'flex h-5 min-w-6 items-center justify-end rounded-md px-1.5 text-[11px] font-black tabular-nums transition-all duration-700',
                                            'bg-[#FFCC00] text-[#002447]' => $isMine,
                                            'bg-white/25' => ! $isMine && $count > 0,
                                            'bg-white/10 text-blue-100/60' => $count === 0,
                                        ])
                                        style="width: {{ max(8, (int) round($count / $maxBar * 100)) }}%"
                                    >{{ $count }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if ($results['topPercent'])
                        <p class="mt-3 text-center text-xs font-semibold text-[#FFCC00]">Bugün oynayanlar arasında ilk %{{ $results['topPercent'] }}'lik dilimdesin!</p>
                    @endif
                </div>
            @endif

            {{-- Paylaş + sonraki kelime --}}
            <div class="flex flex-col items-center gap-3 border-t border-white/10 px-6 py-5">
                @if ($this->shareText)
                    <div
                        class="relative"
                        x-data="{
                            open: false,
                            copied: false,
                            saving: false,
                            saved: false,
                            // Renk körü modunda paylaşılan kareler de turuncu/mavi olur.
                            text: window.tourdleShareText(@js($this->shareText)),
                            card: @js($this->shareCardData),
                            async shareText() {
                                this.open = false;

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
                            async shareImage() {
                                this.open = false;
                                this.saving = true;

                                try {
                                    const result = await window.shareResultCard(this.card);
                                    this.saved = result !== 'cancelled';
                                    setTimeout(() => this.saved = false, 2500);
                                } finally {
                                    this.saving = false;
                                }
                            },
                        }"
                        x-on:click.outside="open = false"
                        x-on:keydown.escape.window="open = false"
                    >
                        <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" class="inline-flex items-center gap-2 rounded-2xl bg-[#FFCC00] px-6 py-3 text-sm font-black text-[#002447] shadow-lg transition hover:-translate-y-0.5 hover:bg-yellow-300">
                            <span x-show="! copied && ! saving && ! saved" class="inline-flex items-center gap-2"><x-tourdle.pixel-icon name="share" /> Sonucu paylaş</span>
                            <span x-show="saving" x-cloak class="inline-flex items-center gap-2"><x-tourdle.pixel-icon name="hourglass" /> Resim hazırlanıyor…</span>
                            <span x-show="saved" x-cloak class="inline-flex items-center gap-2"><x-tourdle.pixel-icon name="check" /> Kart resmi hazır!</span>
                            <span x-show="copied" x-cloak class="inline-flex items-center gap-2"><x-tourdle.pixel-icon name="check" /> Kopyalandı! WhatsApp'a yapıştır</span>
                        </button>

                        <div
                            x-show="open"
                            x-cloak
                            x-transition.origin.bottom
                            class="absolute bottom-full left-1/2 z-10 mb-2 w-64 -translate-x-1/2 overflow-hidden rounded-2xl bg-white p-1.5 text-left text-sm text-zinc-800 shadow-2xl ring-1 ring-black/10 dark:bg-zinc-900 dark:text-zinc-100 dark:ring-white/10"
                            role="menu"
                        >
                            <button type="button" role="menuitem" x-on:click="shareText()" class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 transition hover:bg-zinc-100 dark:hover:bg-zinc-800">
                                <x-tourdle.pixel-icon name="tiles" :inline="false" />
                                <span><span class="block font-bold">Kutucukları paylaş</span><span class="block text-xs text-zinc-500">Renkli kareler, metin olarak</span></span>
                            </button>
                            <button type="button" role="menuitem" x-on:click="shareImage()" class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 transition hover:bg-zinc-100 dark:hover:bg-zinc-800">
                                <x-tourdle.pixel-icon name="cards" :inline="false" />
                                <span><span class="block font-bold">Kartı resim olarak kaydet</span><span class="block text-xs text-zinc-500">Bu kartın PNG resmi</span></span>
                            </button>
                        </div>
                    </div>
                @endif

                @unless ($isCatchUp)
                    <div
                        class="flex items-center gap-2 text-xs text-blue-100/80"
                        x-data="{
                            secondsLeft: {{ $this->secondsUntilNextWord }},
                            init() { setInterval(() => { if (this.secondsLeft > 0) this.secondsLeft--; }, 1000); },
                            get countdown() {
                                const pad = (value) => String(value).padStart(2, '0');

                                return `${pad(Math.floor(this.secondsLeft / 3600))}:${pad(Math.floor(this.secondsLeft % 3600 / 60))}:${pad(this.secondsLeft % 60)}`;
                            },
                        }"
                    >
                        <x-tourdle.pixel-icon name="clock" />
                        <span>Yeni kelime <span class="font-mono font-bold text-white" x-text="countdown">{{ gmdate('H:i:s', $this->secondsUntilNextWord) }}</span> sonra</span>
                    </div>
                @endunless
            </div>
        </div>
    @endif

    {{-- Kelime Kartı (oyun bitince) --}}
    @if ($wordCard = $this->wordCard)
        <div
            class="mt-8 w-full max-w-md rounded-3xl bg-white px-6 py-7 text-center shadow-lg shadow-zinc-900/5 ring-1 ring-zinc-200 dark:bg-zinc-900 dark:ring-zinc-800"
            x-data="{
                speaking: null,
                speak(text, key) {
                    if (window.tourdleSpeak(text, { onEnd: () => this.speaking = null })) this.speaking = key;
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
                        class="mt-1 inline-flex min-h-11 items-center gap-1 px-2 text-sm font-medium text-zinc-400 transition hover:text-[#003366] dark:hover:text-[#FFCC00]"
                        x-bind:class="speaking === 'example' && 'animate-pulse'"
                    ><x-tourdle.pixel-icon name="speaker" /> Cümleyi dinle</button>
                </div>
            @endif

            <a href="{{ route('word-book') }}" wire:navigate class="mt-3 inline-flex min-h-11 items-center gap-1 px-2 text-xs font-semibold uppercase tracking-widest text-blue-600 hover:underline">
                <x-tourdle.pixel-icon name="check" /> Defterine eklendi
            </a>
        </div>
    @endif

    {{-- Cümle Tamamlama (tekrar oyunu) --}}
    @if ($isFinished && $wordOfTheDay && ! $isCatchUp)
        {{-- Kelime yeni bilindiyse: kutucuklar dönüp zıpladıktan 0,8 sn sonra sonuç kartına kayar, kartta 0,8 sn durur, sonra cümle belirir ve ona kayar --}}
        <div
            class="w-full max-w-md scroll-mt-24"
            data-result-pause="800"
            data-result-wait="{{ $winWaveMs + 800 }}"
            x-data="{ visible: {{ $revealSentenceAfterWin ? 'false' : 'true' }} }"
            x-init="
                if (! visible) {
                    const pause = Number($el.dataset.resultPause);
                    const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));
                    const behavior = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';
                    const scrollTo = (element) => new Promise((resolve) => {
                        if (! element) return resolve();
                        let done = false;
                        const finish = () => { if (done) return; done = true; window.removeEventListener('scrollend', finish); resolve(); };
                        window.addEventListener('scrollend', finish);
                        element.scrollIntoView({ behavior, block: 'center' });
                        setTimeout(finish, 900);
                    });

                    (async () => {
                        await wait(window.matchMedia('(prefers-reduced-motion: reduce)').matches ? pause : Number($el.dataset.resultWait));
                        await scrollTo(document.querySelector('[data-result-card]'));
                        await wait(pause);
                        visible = true;
                        await $nextTick();
                        scrollTo($el);
                    })();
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

    {{-- Kaçırılan Günler: boşluk doldurma cevaplanınca ya da bir telafi oyunu bitince 0,8 sn sonra sayfa buraya kayar --}}
    @if ($this->missedDays->isNotEmpty())
        <div
            class="mt-8 w-full max-w-md scroll-mt-24 rounded-3xl bg-white p-5 shadow-sm ring-1 ring-zinc-200/80 dark:bg-zinc-900 dark:ring-zinc-800"
            data-missed-days
            x-data="{ scrollHere() { setTimeout(() => this.$el.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'center' }), 800); } }"
            x-on:sentence-answered.window="scrollHere()"
            x-on:catch-up-finished.window="scrollHere()"
        >
            <div class="mb-1 font-bold text-zinc-900 dark:text-white"><span class="inline-flex items-center gap-1.5"><x-tourdle.pixel-icon name="clock" /> Kaçırdığın günler</span></div>
            <p class="mb-4 text-xs text-zinc-500">Son {{ $this::CATCH_UP_DAYS }} günün kelimelerini puansız oynayabilirsin. Öğrendiğin her kelime defterine eklenir.</p>

            <div class="space-y-2">
                @foreach ($this->missedDays as $missedWord)
                    <a
                        href="{{ route('catch-up', $missedWord) }}"
                        wire:navigate
                        wire:key="missed-{{ $missedWord->id }}"
                        class="group flex items-center gap-3 rounded-2xl bg-zinc-50 px-4 py-3 transition hover:-translate-y-0.5 hover:bg-blue-50 hover:shadow-sm dark:bg-zinc-800/60 dark:hover:bg-blue-950/50"
                    >
                        <div class="flex size-11 shrink-0 flex-col items-center justify-center rounded-xl bg-white text-center shadow-sm ring-1 ring-zinc-200 dark:bg-zinc-900 dark:ring-zinc-700">
                            <span class="text-base font-black leading-none text-zinc-900 dark:text-white">{{ $missedWord->publish_date->format('j') }}</span>
                            <span class="text-[9px] font-semibold uppercase text-zinc-400">{{ $missedWord->publish_date->translatedFormat('M') }}</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="text-sm font-semibold text-zinc-800 dark:text-zinc-100">{{ $missedWord->publish_date->translatedFormat('l') }}</div>
                            <div class="text-xs text-zinc-500">{{ $missedWord->length }} harf @if ($missedWord->category) · <x-tourdle.pixel-icon :name="$missedWord->category->icon()" /> {{ $missedWord->category->value }} @endif</div>
                        </div>
                        <span class="shrink-0 rounded-full bg-blue-600 px-3 py-1.5 text-xs font-bold text-white transition group-hover:bg-blue-700">Oyna →</span>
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
                    <div class="flex items-center gap-1 text-lg font-black leading-none tabular-nums"><x-tourdle.pixel-icon name="shell" :inline="false" :size="16" /> {{ auth()->user()->total_shells }}</div>
                    <div class="mt-0.5 text-[10px] uppercase tracking-widest text-blue-100/70">Shells</div>
                </div>
                <div class="min-w-0 flex-1 rounded-2xl bg-white/10 px-2 py-2 ring-1 ring-white/10 sm:px-3">
                    <div class="flex items-center gap-1 text-lg font-black leading-none tabular-nums"><x-tourdle.pixel-icon name="star" :inline="false" :size="16" /> {{ auth()->user()->total_points }}</div>
                    <div class="mt-0.5 text-[10px] uppercase tracking-widest text-blue-100/70">Puan</div>
                </div>
            </div>
            <a href="{{ route('market') }}" wire:navigate aria-label="Market" class="flex shrink-0 items-center gap-1 rounded-2xl bg-[#FFCC00] p-2 text-xs font-black text-[#002447] transition hover:bg-yellow-300 sm:px-3"><x-tourdle.pixel-icon name="bag" :inline="false" :size="16" /><span class="hidden sm:inline">Market</span></a>
        </div>
        <div class="mt-2 truncate px-2 pb-1 text-xs text-blue-100/80">
            <x-tourdle.pixel-icon name="cap" />
            @if (auth()->user()->department)
                {{ auth()->user()->department->value }}
            @else
                <a href="{{ route('profile.edit') }}" wire:navigate class="-my-3 inline-block py-3 font-bold text-[#FFCC00] hover:underline">Bölümünü seç →</a>
            @endif
        </div>
    </div>
</div>
