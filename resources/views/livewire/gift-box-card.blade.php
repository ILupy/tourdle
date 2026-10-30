@php
    $todayBox = $this->todayBox;
    $golden = $todayBox?->is_golden ?? $this->nextIsGolden;
    $streak = $this->streak;
    $streakInWeek = $todayBox ? (($streak - 1) % \App\Models\GiftBox::GOLDEN_EVERY) + 1 : $streak % \App\Models\GiftBox::GOLDEN_EVERY;
    $ribbon = $golden ? 'bg-rose-500' : 'bg-[#FFCC00]';
    $bow = $golden ? 'border-rose-500' : 'border-[#FFCC00]';
    $bursts = [['-130px', '-90px', '-40deg'], ['130px', '-90px', '30deg'], ['-160px', '10px', '-80deg'], ['160px', '20px', '70deg'], ['-90px', '-150px', '15deg'], ['90px', '-150px', '-15deg'], ['-60px', '90px', '45deg'], ['70px', '95px', '-45deg'], ['0px', '-170px', '0deg'], ['-180px', '-60px', '20deg'], ['180px', '-50px', '-20deg'], ['10px', '120px', '90deg']];
@endphp

<div
    class="mx-auto w-full max-w-md"
    x-data="{
        state: @js($todayBox ? 'done' : 'ready'),
        shells: {{ $todayBox?->shells ?? 0 }},
        shown: {{ $todayBox?->shells ?? 0 }},
        golden: @js($golden),
        streak: {{ $todayBox ? $streak : $streak + 1 }},
        async open() {
            if (this.state !== 'ready') return;

            this.state = 'shaking';
            const [result] = await Promise.all([$wire.open(), new Promise((resolve) => setTimeout(resolve, 1100))]);

            this.shells = result.shells;
            this.golden = result.golden;
            this.streak = result.streak;
            this.state = 'opening';

            setTimeout(() => {
                this.state = 'opened';
                const started = performance.now();
                const tick = (now) => {
                    const progress = Math.min((now - started) / 900, 1);
                    this.shown = Math.round(this.shells * (1 - Math.pow(1 - progress, 3)));
                    if (progress < 1) requestAnimationFrame(tick);
                };
                requestAnimationFrame(tick);
            }, 450);
        },
    }"
    data-gift-state="{{ $todayBox ? 'done' : 'ready' }}"
>
    {{-- Kapalı kutu ve açılış --}}
    <div
        x-show="state !== 'done'"
        x-transition:leave="transition duration-300"
        x-transition:leave-end="opacity-0 scale-95"
        @class([
            'relative overflow-hidden rounded-3xl p-5 text-white shadow-xl ring-1',
            'bg-gradient-to-br from-amber-500 via-yellow-500 to-orange-500 shadow-amber-900/25 ring-white/30' => $golden,
            'bg-gradient-to-br from-[#002447] via-[#0b4f8a] to-[#1d6fb8] shadow-blue-950/25 ring-white/10' => ! $golden,
        ])
    >
        {{-- Işık huzmeleri --}}
        <div class="pointer-events-none absolute left-1/2 top-[55%] size-[30rem] -translate-x-1/2 -translate-y-1/2 animate-spin-slow opacity-0 transition-opacity duration-500 bg-[repeating-conic-gradient(rgba(255,255,255,0.18)_0deg_12deg,transparent_12deg_30deg)]" x-bind:class="state === 'opening' || state === 'opened' ? 'opacity-100' : ''"></div>

        <div class="relative flex items-center gap-4">
            {{-- Kutu --}}
            <button
                type="button"
                x-on:click="open()"
                x-bind:disabled="state !== 'ready'"
                class="group relative flex size-28 shrink-0 cursor-pointer items-end justify-center focus:outline-none disabled:cursor-default"
                aria-label="Hediye kutusunu aç"
            >
                <div class="relative h-24 w-24" x-bind:class="{ 'animate-float': state === 'ready', 'animate-gift-shake': state === 'shaking' }">
                    {{-- Kapak --}}
                    <div
                        class="absolute -left-1 top-3 z-10 h-6 w-[6.5rem] rounded-lg bg-gradient-to-b shadow-md transition-all duration-500 ease-out {{ $golden ? 'from-yellow-200 to-amber-400' : 'from-rose-400 to-rose-500' }}"
                        x-bind:class="state === 'opening' || state === 'opened' ? '-translate-y-12 -rotate-[25deg] opacity-0' : ''"
                    >
                        <div class="absolute inset-y-0 left-1/2 w-4 -translate-x-1/2 {{ $ribbon }}"></div>
                        {{-- Fiyonk --}}
                        <div class="absolute -top-4 left-1/2 flex -translate-x-1/2 gap-0.5">
                            <span class="size-5 rotate-[-30deg] rounded-full rounded-br-none border-4 {{ $bow }}"></span>
                            <span class="size-5 rotate-[30deg] rounded-full rounded-bl-none border-4 {{ $bow }}"></span>
                        </div>
                    </div>
                    {{-- Gövde --}}
                    <div class="absolute bottom-0 left-0 h-16 w-24 rounded-b-xl rounded-t-md bg-gradient-to-b shadow-lg {{ $golden ? 'from-amber-300 to-amber-500' : 'from-rose-500 to-rose-600' }}">
                        <div class="absolute inset-y-0 left-1/2 w-4 -translate-x-1/2 {{ $ribbon }}"></div>
                        <div class="absolute inset-x-2 top-1 h-1 rounded-full bg-white/30"></div>
                    </div>
                </div>

                {{-- Saçılan deniz kabukları --}}
                <template x-if="state === 'opening' || state === 'opened'">
                    <div class="pointer-events-none absolute left-1/2 top-1/2">
                        @foreach ($bursts as $index => [$x, $y, $r])
                            <span class="absolute left-0 top-0 animate-burst text-2xl" style="--x: {{ $x }}; --y: {{ $y }}; --r: {{ $r }}; animation-delay: {{ $index * 0.03 }}s">{{ $index % 3 === 2 ? '✨' : '🐚' }}</span>
                        @endforeach
                    </div>
                </template>
            </button>

            {{-- Yazılar --}}
            <div class="relative min-w-0 flex-1">
                <div x-show="state === 'ready' || state === 'shaking'">
                    <div class="text-xs font-bold uppercase tracking-[0.2em] text-white/70">{{ $golden ? '🌟 Altın kutu' : '🎁 Günlük hediye' }}</div>
                    <div class="mt-1 text-xl font-black leading-tight">Tordi sana bir hediye getirdi!</div>
                    @if ($golden)
                        <div class="mt-1 text-xs font-semibold text-white/90">7 günlük seri ödülü: Shells + ⭐ puan!</div>
                    @endif
                    <button type="button" x-on:click="open()" x-bind:disabled="state !== 'ready'" class="mt-3 rounded-xl bg-white px-4 py-2 text-sm font-black text-[#002447] shadow-lg transition hover:-translate-y-0.5 disabled:opacity-80">
                        <span x-show="state === 'ready'">Kutuyu aç ✨</span>
                        <span x-show="state === 'shaking'" x-cloak>Açılıyor…</span>
                    </button>
                </div>

                <div x-show="state === 'opening' || state === 'opened'" x-cloak x-transition:enter="transition duration-500" x-transition:enter-start="opacity-0 translate-y-2">
                    <div class="text-xs font-bold uppercase tracking-[0.2em] text-white/70" x-text="golden ? '🌟 Altın kutu!' : '🎉 Tebrikler!'"></div>
                    <div class="mt-1 text-4xl font-black tabular-nums drop-shadow">+<span x-text="shown"></span> 🐚<span x-show="golden" x-cloak> ⭐</span></div>
                    <div class="mt-1 text-sm text-white/80" x-text="golden ? 'Shells ve puan olarak eklendi. Harika seri! 🔥' : 'Shells cüzdanına eklendi. Yarın yine gel!'"></div>
                </div>
            </div>
        </div>

        {{-- Seri --}}
        <div class="relative mt-4 flex items-center gap-1.5" aria-label="Hediye serisi">
            @for ($day = 1; $day <= \App\Models\GiftBox::GOLDEN_EVERY; $day++)
                <div
                    class="h-1.5 flex-1 rounded-full transition-colors duration-500"
                    x-bind:class="((streak - 1) % {{ \App\Models\GiftBox::GOLDEN_EVERY }}) + 1 >= {{ $day }} ? 'bg-white' : 'bg-white/25'"
                ></div>
            @endfor
            <span class="ms-1 text-[11px] font-bold text-white/80">🌟</span>
        </div>
    </div>

    {{-- Açılmış kutu (küçük hatırlatma) --}}
    <div
        x-show="state === 'done'"
        x-cloak
        class="flex items-center gap-3 rounded-2xl bg-white px-4 py-2.5 text-sm shadow-sm ring-1 ring-zinc-200/80 dark:bg-zinc-900 dark:ring-zinc-800"
    >
        <span class="text-xl">{{ $todayBox?->is_golden ? '🌟' : '🎁' }}</span>
        <span class="min-w-0 flex-1 text-zinc-600 dark:text-zinc-300">
            Bugünkü hediyen: <strong class="text-zinc-900 dark:text-white">+{{ $todayBox?->shells ?? 0 }} 🐚{{ $todayBox?->is_golden ? ' ⭐' : '' }}</strong>
            <span class="text-zinc-400">· Yarın yeni kutu!</span>
        </span>
        <span class="shrink-0 text-xs font-semibold text-zinc-500">🔥 {{ $streakInWeek }}/{{ \App\Models\GiftBox::GOLDEN_EVERY }}</span>
    </div>
</div>
