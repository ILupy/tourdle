@php
    $todayBox = $this->todayBox;
    $tier = $this->tier;
    $golden = $tier === 'gold';
    $every = \App\Models\GiftBox::GOLDEN_EVERY;
    $silverDay = \App\Models\GiftBox::SILVER_DAY;
    $tierOfDay = fn (int $day): string => \App\Models\GiftBox::tierForStreak($day);
    $barClasses = [
        'card' => [
            'normal' => ['done' => 'bg-white', 'waiting' => 'bg-white/25'],
            'silver' => ['done' => 'bg-gradient-to-r from-zinc-100 to-zinc-300', 'waiting' => 'bg-zinc-300/60'],
            'gold' => ['done' => 'bg-gradient-to-r from-yellow-200 to-amber-400', 'waiting' => 'bg-[#FFCC00]/60'],
        ],
        'plain' => [
            'normal' => ['done' => 'bg-zinc-700 dark:bg-zinc-300', 'waiting' => 'bg-zinc-200 dark:bg-zinc-700'],
            'silver' => ['done' => 'bg-gradient-to-r from-zinc-300 to-zinc-500', 'waiting' => 'bg-zinc-300/60 dark:bg-zinc-500/40'],
            'gold' => ['done' => 'bg-gradient-to-r from-yellow-300 to-amber-500', 'waiting' => 'bg-amber-300/60 dark:bg-amber-500/40'],
        ],
    ];
    $cardClasses = [
        'gold' => 'bg-gradient-to-r from-amber-500 via-yellow-500 to-amber-500 shadow-amber-900/20 ring-white/30',
        'silver' => 'bg-gradient-to-r from-zinc-500 via-zinc-400 to-zinc-500 shadow-zinc-900/20 ring-white/40',
        'normal' => 'bg-gradient-to-r from-[#002447] via-[#0b4f8a] to-[#1d6fb8] shadow-blue-950/20 ring-white/10',
    ];
    $modalClasses = [
        'gold' => 'bg-gradient-to-b from-amber-400 via-yellow-500 to-amber-500 ring-white/40',
        'silver' => 'bg-gradient-to-b from-zinc-400 via-zinc-500 to-zinc-600 ring-white/40',
        'normal' => 'bg-gradient-to-b from-[#002447] via-[#0b4f8a] to-[#1d6fb8] ring-white/15',
    ];
    $streak = $todayBox ? $this->streak : $this->streak + 1;
@endphp

<div
    class="mx-auto w-full max-w-md"
    data-gift-state="{{ $todayBox ? 'done' : 'ready' }}"
    data-gift-tier="{{ $tier }}"
    x-data="{
        state: @js($todayBox ? 'done' : 'ready'),
        modal: false,
        backdrop: false,
        closing: false,
        inlineVisible: @js((bool) $todayBox),
        shells: {{ $todayBox?->shells ?? 0 }},
        shown: {{ $todayBox?->shells ?? 0 }},
        golden: @js($golden),
        tier: @js($tier),
        streak: {{ $streak }},
        every: {{ $every }},
        secondsLeft: {{ $this->secondsUntilNextBox }},
        init() {
            if (this.state === 'ready') {
                setTimeout(() => this.openModal(), 350);
            }

            setInterval(() => { if (this.secondsLeft > 0) this.secondsLeft--; }, 1000);
        },
        get countdown() {
            const pad = (value) => String(value).padStart(2, '0');

            return `${pad(Math.floor(this.secondsLeft / 3600))}:${pad(Math.floor(this.secondsLeft % 3600 / 60))}:${pad(this.secondsLeft % 60)}`;
        },
        get dayInWeek() {
            return ((this.streak - 1) % this.every) + 1;
        },
        openModal() {
            this.modal = true;
            this.$nextTick(() => this.backdrop = true);
        },
        async openBox() {
            if (this.state !== 'ready') return;

            this.state = 'shaking';
            const [result] = await Promise.all([$wire.open(), new Promise((resolve) => setTimeout(resolve, 1100))]);

            this.shells = result.shells;
            this.golden = result.golden;
            this.tier = result.tier;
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
        close() {
            if (! this.modal || this.closing || this.state === 'shaking' || this.state === 'opening') return;

            this.closing = true;
            const panel = this.$refs.panel;
            const target = this.$refs.inline;
            const from = panel.getBoundingClientRect();
            const to = target.getBoundingClientRect();
            const finish = () => {
                if (this.state === 'opened') this.state = 'done';
                this.modal = false;
                this.closing = false;
                this.inlineVisible = true;
            };

            this.backdrop = false;

            if (! panel.animate || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                finish();

                return;
            }

            this.pour(panel, target, from, to, finish);
        },
        {{--
            Sıvı efekti: pencere tek bir sıvı damlasına dönüşür, U çizerek akarken gittiği yöne
            doğru uzar ve dalgalanır, kartın yerinde yayılıp kartın şeklini alır. Sadece tek bir
            elemanın transform/border-radius değerleri canlandırılır, filtre veya parçacık yok.
        --}}
        pour(panel, target, from, to, finish) {
            const size = 96;
            const [light, deep] = {
                normal: ['#38bdf8', '#0b4f8a'],
                silver: ['#f1f5f9', '#94a3b8'],
                gold: ['#ffe066', '#f59e0b'],
            }[this.tier] ?? ['#38bdf8', '#0b4f8a'];
            const drop = document.createElement('div');
            const startX = from.left + from.width / 2;
            const startY = from.top + from.height / 2;
            const endX = to.left + to.width / 2;
            const endY = to.top + to.height / 2;

            drop.dataset.giftLiquid = '';
            drop.style.cssText = `position:fixed;left:${startX - size / 2}px;top:${startY - size / 2}px;width:${size}px;height:${size}px;z-index:80;pointer-events:none;will-change:transform;background:radial-gradient(ellipse 28% 20% at 32% 26%, rgba(255,255,255,.95), rgba(255,255,255,0) 70%), radial-gradient(ellipse 30% 14% at 62% 82%, rgba(255,255,255,.45), rgba(255,255,255,0) 70%), linear-gradient(140deg, ${light} 0%, ${deep} 100%);box-shadow:inset -10px -14px 22px ${deep}cc, inset 8px 10px 16px rgba(255,255,255,.45), 0 22px 32px -12px ${deep}99`;
            document.body.appendChild(drop);

            const dip = Math.max(140, Math.abs(endY - startY) * 0.35);
            const c1 = { x: startX - (endX - startX) * 0.25, y: Math.max(startY, endY) + dip };
            const c2 = { x: endX + (endX - startX) * 0.25, y: Math.max(startY, endY) + dip };
            const curve = (t) => {
                const u = 1 - t;

                return {
                    x: u * u * u * startX + 3 * u * u * t * c1.x + 3 * u * t * t * c2.x + t * t * t * endX,
                    y: u * u * u * startY + 3 * u * u * t * c1.y + 3 * u * t * t * c2.y + t * t * t * endY,
                };
            };
            const ease = (t) => t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2;
            const radius = (x, y) => `${x}% / ${y}%`;
            const blobs = ['55% 45% 52% 48% / 48% 55% 45% 52%', '45% 55% 48% 52% / 55% 45% 52% 48%'];
            const frames = [
                { offset: 0, transform: `translate(0px, 0px) rotate(0deg) scale(${from.width / size}, ${from.height / size})`, borderRadius: radius(32 / from.width * 100, 32 / from.height * 100), opacity: 0 },
                { offset: 0.08, transform: `translate(0px, 0px) rotate(0deg) scale(${from.width / size}, ${from.height / size})`, borderRadius: radius(32 / from.width * 100, 32 / from.height * 100), opacity: 1 },
                { offset: 0.2, transform: `translate(0px, -10px) rotate(0deg) scale(${from.width * 0.7 / size}, ${from.height * 0.55 / size})`, borderRadius: '45%', opacity: 1 },
                { offset: 0.3, transform: 'translate(0px, 6px) rotate(0deg) scale(1.25, 0.85)', borderRadius: '50%', opacity: 1 },
            ];

            {{-- Yol boyunca: hıza göre uzama, yöne göre dönme, kenarlarda hafif dalgalanma. --}}
            const steps = 18;
            let previous = curve(0);
            let angle = 0;
            let lastAngle = null;

            for (let step = 1; step <= steps; step++) {
                const t = ease(step / steps);
                const point = curve(t);
                const vx = point.x - previous.x;
                const vy = point.y - previous.y;
                const speed = Math.min(Math.hypot(vx, vy) / 60, 1);
                let heading = Math.atan2(vy, vx) * 180 / Math.PI;

                if (lastAngle !== null) {
                    while (heading - lastAngle > 180) heading -= 360;
                    while (heading - lastAngle < -180) heading += 360;
                }

                lastAngle = heading;
                angle = heading;

                const settle = step / steps > 0.85 ? 1 - (step / steps - 0.85) / 0.15 : 1;
                const stretch = 1 + speed * 0.75 * settle;
                const wave = Math.sin(step * 1.3) * 0.05;

                frames.push({
                    offset: 0.3 + 0.5 * (step / steps),
                    transform: `translate(${point.x - startX}px, ${point.y - startY}px) rotate(${angle}deg) scale(${stretch + wave}, ${1 / Math.sqrt(stretch) - wave})`,
                    borderRadius: blobs[step % 2],
                    opacity: 1,
                });

                previous = point;
            }

            {{-- Kartın yerinde yayılma: önce yassılaşır, sonra dalgalanıp kartın şeklini alır. --}}
            const sx = to.width / size;
            const sy = to.height / size;
            const turn = Math.round(angle / 360) * 360;
            const cardRadius = radius(24 / to.width * 100, 24 / to.height * 100);
            const dx = endX - startX;
            const dy = endY - startY;

            frames.push(
                { offset: 0.86, transform: `translate(${dx}px, ${dy}px) rotate(${turn}deg) scale(${sx * 0.6}, ${sy * 0.7})`, borderRadius: '45% 55% 50% 50% / 60% 60% 40% 40%', opacity: 1 },
                { offset: 0.92, transform: `translate(${dx}px, ${dy}px) rotate(${turn}deg) scale(${sx * 1.05}, ${sy * 0.9})`, borderRadius: '30%', opacity: 1 },
                { offset: 0.97, transform: `translate(${dx}px, ${dy}px) rotate(${turn}deg) scale(${sx * 0.99}, ${sy * 1.03})`, borderRadius: cardRadius, opacity: 1 },
                { offset: 1, transform: `translate(${dx}px, ${dy}px) rotate(${turn}deg) scale(${sx}, ${sy})`, borderRadius: cardRadius, opacity: 1 },
            );

            const duration = 1300;
            panel.animate([{ opacity: 1 }, { opacity: 0 }], { duration: 160, delay: 80, fill: 'forwards' });

            const flow = drop.animate(frames, { duration, easing: 'linear', fill: 'forwards' });

            {{-- Damlanın arkasında WebGL sıvı simülasyonuyla gerçekçi bir akıntı izi (desteklenmezse sadece damla). --}}
            const trail = window.createLiquidTrail?.(light, { opacity: 0.45 }) ?? null;

            if (trail) {
                let last = null;
                const follow = (now) => {
                    if (flow.playState !== 'running') return;

                    const rect = drop.getBoundingClientRect();
                    const x = rect.left + rect.width / 2;
                    const y = rect.top + rect.height / 2;

                    if (last) {
                        const seconds = Math.max((now - last.time) / 1000, 1 / 120);
                        const vx = (x - last.x) / seconds;
                        const vy = (y - last.y) / seconds;

                        const radius = Math.min(rect.width, rect.height) * 0.45;
                        const pieces = Math.min(Math.ceil(Math.hypot(x - last.x, y - last.y) / (radius * 0.5)), 6);

                        if (Math.hypot(vx, vy) > 40) {
                            for (let piece = 1; piece <= pieces; piece++) {
                                const ratio = piece / pieces;
                                trail.splat(last.x + (x - last.x) * ratio, last.y + (y - last.y) * ratio, vx * 0.35 / pieces, vy * 0.35 / pieces, radius * 0.6);
                            }
                        }
                    }

                    last = { x, y, time: now };
                    requestAnimationFrame(follow);
                };

                requestAnimationFrame(follow);
            }

            flow.finished.then(() => {
                trail?.stop();
                finish();
                drop.animate([{ opacity: 1 }, { opacity: 0 }], { duration: 280, easing: 'ease-out', fill: 'forwards' })
                    .finished.then(() => drop.remove());
                target.animate([
                    { transform: 'scale(1.02, 0.97)' },
                    { transform: 'scale(0.99, 1.02)', offset: 0.5 },
                    { transform: 'scale(1, 1)' },
                ], { duration: 450, easing: 'ease-out' });

                this.$nextTick(() => panel.getAnimations().forEach((animation) => animation.cancel()));
            });
        },
    }"
    x-on:keydown.escape.window="close()"
>
    {{-- ================= Kart (kelime oyununun üstünde) ================= --}}
    <div x-ref="inline" class="transition duration-500" x-bind:class="inlineVisible ? 'opacity-100 animate-pop-in' : 'opacity-0'">
        {{-- Açılmamış --}}
        <button
            type="button"
            x-show="state !== 'done'"
            x-on:click="openModal()"
            class="group relative flex w-full items-center gap-4 overflow-hidden rounded-3xl p-4 text-left text-white shadow-xl ring-1 transition hover:-translate-y-0.5 {{ $cardClasses[$tier] }}"
        >
            <span class="pointer-events-none absolute inset-y-0 left-0 w-1/3 animate-shimmer bg-gradient-to-r from-transparent via-white/25 to-transparent"></span>
            <span class="relative grid size-16 shrink-0 place-items-center rounded-2xl bg-white/15 ring-1 ring-white/20 transition group-hover:scale-110">
                <x-tourdle.pixel-gift :tier="$tier" class="animate-float" />
            </span>
            <span class="relative min-w-0 flex-1">
                <span class="block text-[11px] font-bold uppercase tracking-[0.2em] text-white/70">{{ match ($tier) { 'gold' => 'Altın kutu · Shells + puan', 'silver' => 'Gümüş kutu · Bol Shells', default => 'Günlük hediye' } }}</span>
                <span class="block text-base font-black leading-tight">Hediyen seni bekliyor!</span>
                <span class="mt-2 flex gap-1">
                    @for ($day = 1; $day <= $every; $day++)
                        <span class="h-1.5 flex-1 rounded-full" x-bind:class="dayInWeek >= {{ $day }} ? @js($barClasses['card'][$tierOfDay($day)]['done']) : @js($barClasses['card'][$tierOfDay($day)]['waiting'])"></span>
                    @endfor
                </span>
            </span>
            <span class="relative shrink-0 rounded-xl bg-white px-3 py-2 text-sm font-black text-[#002447] shadow-lg transition group-hover:scale-105">Aç <x-tourdle.pixel-icon name="sparkle" /></span>
        </button>

        {{-- Açılmış --}}
        <div x-show="state === 'done'" x-cloak class="relative overflow-hidden rounded-3xl bg-white p-4 shadow-sm ring-1 ring-zinc-200/80 dark:bg-zinc-900 dark:ring-zinc-800">
            <div class="pointer-events-none absolute -right-8 -top-10 size-32 rounded-full bg-[#FFCC00]/15 blur-2xl"></div>
            <div class="relative flex items-center gap-4">
                <div class="grid size-16 shrink-0 place-items-center rounded-2xl ring-1" x-bind:class="{ gold: 'bg-amber-100 ring-amber-200 dark:bg-amber-950 dark:ring-amber-900', silver: 'bg-zinc-100 ring-zinc-300 dark:bg-zinc-800 dark:ring-zinc-600', normal: 'bg-blue-50 ring-blue-200 dark:bg-blue-950 dark:ring-blue-900' }[tier]">
                    @foreach (['normal', 'silver', 'gold'] as $pixelTier)
                        <span x-show="tier === '{{ $pixelTier }}'" @if ($pixelTier !== $tier) x-cloak @endif>
                            <x-tourdle.pixel-gift :tier="$pixelTier" />
                        </span>
                    @endforeach
                </div>
                <div class="min-w-0 flex-1">
                    <div class="text-[11px] font-bold uppercase tracking-[0.2em] text-zinc-400">Bugünkü hediyen</div>
                    <div class="text-2xl font-black tabular-nums text-zinc-900 dark:text-white">
                        +<span x-text="shells">{{ $todayBox?->shells ?? 0 }}</span> <x-tourdle.pixel-icon name="shell" :size="32" /><span x-show="golden" x-cloak> <x-tourdle.pixel-icon name="star" :size="32" /></span>
                    </div>
                    <div class="text-xs text-zinc-500">Yeni kutu <span class="font-mono font-bold text-zinc-700 dark:text-zinc-200" x-text="countdown"></span> sonra</div>
                </div>
            </div>
            <div class="relative mt-3 flex gap-1">
                @for ($day = 1; $day <= $every; $day++)
                    <span class="h-1.5 flex-1 rounded-full" x-bind:class="dayInWeek >= {{ $day }} ? @js($barClasses['plain'][$tierOfDay($day)]['done']) : @js($barClasses['plain'][$tierOfDay($day)]['waiting'])"></span>
                @endfor
            </div>
        </div>
    </div>

    {{-- ================= Açılış penceresi ================= --}}
    @teleport('body')
        <div x-show="modal" x-cloak class="fixed inset-0 z-[70] flex items-center justify-center p-4" data-gift-modal>
            <div
                class="absolute inset-0 bg-zinc-950/70 backdrop-blur-sm transition-opacity duration-500"
                x-bind:class="backdrop ? 'opacity-100' : 'opacity-0'"
                x-on:click="close()"
            ></div>

            <div
                x-ref="panel"
                x-show="modal"
                x-transition:enter="transition duration-500 ease-[cubic-bezier(0.34,1.56,0.64,1)]"
                x-transition:enter-start="opacity-0 scale-50 translate-y-10"
                x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                class="relative w-[min(26rem,100%)] overflow-hidden rounded-[2rem] p-6 pt-8 text-center text-white shadow-2xl ring-1 {{ $modalClasses[$tier] }}"
            >
                <div class="pointer-events-none absolute left-1/2 top-[42%] size-[34rem] -translate-x-1/2 -translate-y-1/2 animate-spin-slow bg-[repeating-conic-gradient(rgba(255,255,255,0.16)_0deg_12deg,transparent_12deg_30deg)] transition-opacity duration-700" x-bind:class="state === 'ready' || state === 'shaking' ? 'opacity-40' : 'opacity-100'"></div>
                <div class="pointer-events-none absolute -left-16 -top-16 size-48 rounded-full bg-white/10 blur-2xl"></div>
                <button type="button" x-on:click="close()" class="absolute right-4 top-4 z-10 grid size-9 place-items-center rounded-full bg-white/15 text-lg transition hover:rotate-90 hover:bg-white/25" aria-label="Kapat"><x-tourdle.pixel-icon name="close" :inline="false" :size="16" /></button>

                <div class="relative">
                    <div class="text-xs font-bold uppercase tracking-[0.25em] text-white/70" x-text="{ gold: '7. gün · Altın kutu', silver: '3. gün · Gümüş kutu', normal: 'Günlük hediye' }[tier]"></div>
                    <h2 class="mt-2 text-2xl font-black" x-text="state === 'opened' ? ({ gold: 'Altın ödül!', silver: 'Gümüş ödül!', normal: 'Tebrikler!' }[tier]) : 'Tordi sana bir hediye getirdi!'">Tordi sana bir hediye getirdi!</h2>

                    <button type="button" x-on:click="openBox()" x-bind:disabled="state !== 'ready'" class="relative mx-auto mt-8 flex h-40 w-40 items-center justify-center focus:outline-none disabled:cursor-default" aria-label="Hediye kutusunu aç">
                        <x-tourdle.gift-box-visual :tier="$tier" class="scale-110" />
                    </button>

                    <div x-show="state === 'ready' || state === 'shaking'" class="mt-6">
                        <button type="button" x-on:click="openBox()" x-bind:disabled="state !== 'ready'" class="rounded-2xl bg-white px-6 py-3 text-base font-black text-[#002447] shadow-xl transition hover:-translate-y-0.5 hover:shadow-2xl disabled:opacity-80">
                            <span x-show="state === 'ready'">Kutuyu aç <x-tourdle.pixel-icon name="sparkle" /></span>
                            <span x-show="state === 'shaking'" x-cloak>Açılıyor…</span>
                        </button>
                        <p class="mt-3 text-xs text-white/70">
                            <x-tourdle.pixel-icon name="fire" /> Seri: <span x-text="dayInWeek"></span>/{{ $every }}
                            @if ($golden)
                                · Bugün Shells + puan!
                            @elseif ($tier === 'silver')
                                · Bugün bol Shells!
                            @else
                                · {{ $silverDay }}. gün gümüş, {{ $every }}. gün altın kutu
                            @endif
                        </p>
                    </div>

                    <div x-show="state === 'opening' || state === 'opened'" x-cloak x-transition:enter="transition duration-500 delay-200" x-transition:enter-start="opacity-0 translate-y-3" class="mt-6">
                        <div class="text-5xl font-black tabular-nums drop-shadow-lg">+<span x-text="shown"></span> <x-tourdle.pixel-icon name="shell" :size="32" /><span x-show="golden" x-cloak> <x-tourdle.pixel-icon name="star" :size="32" /></span></div>
                        <p class="mt-2 text-sm text-white/80" x-text="golden ? 'Shells ve puan olarak eklendi. Harika seri!' : 'Shells cüzdanına eklendi. Yarın yine gel!'"></p>
                        <button type="button" x-on:click="close()" class="mt-5 rounded-2xl bg-white/15 px-6 py-2.5 text-sm font-bold ring-1 ring-white/30 transition hover:bg-white/25">Harika, devam et →</button>
                    </div>
                </div>
            </div>
        </div>
    @endteleport
</div>
