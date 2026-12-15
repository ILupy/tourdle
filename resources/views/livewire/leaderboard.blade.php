<div
    class="flex justify-end lg:block"
    x-data
    x-init="if (new URLSearchParams(location.search).has('siralama')) { history.replaceState(history.state, '', location.pathname); $nextTick(() => $flux.modal('leaderboard-modal').show()); }"
    {{-- Sıralama ilk kez (ve her açılışta) burada yüklenir; kapalıyken sayfaya hiç çizilmez --}}
    x-on:modal-show.document="if ($event.detail.name === 'leaderboard-modal') $wire.open()"
>
    <flux:modal.trigger name="leaderboard-modal">
        <flux:button variant="ghost" size="sm" icon="trophy" class="lg:fixed lg:right-4 lg:top-4 lg:z-50">Liderlik Tablosu</flux:button>
    </flux:modal.trigger>

    <flux:modal name="leaderboard-modal" variant="flyout" class="w-[min(24rem,94vw)]">
        @if (! $isOpen)
            <div class="flex min-h-64 items-center justify-center" data-leaderboard-loading>
                <x-tourdle.pixel-icon name="trophy" :size="32" :inline="false" class="animate-pulse" />
            </div>
        @else
        @php
            $podium = $this->topUsers->take(3);
            $others = $this->topUsers->slice(3);
            $podiumStyles = [
                ['order' => 'order-2', 'column' => 'h-36 from-[#FFCC00] to-amber-500 text-[#002447]', 'avatar' => 96, 'medal' => 'medal-gold'],
                ['order' => 'order-1', 'column' => 'h-28 from-zinc-200 to-zinc-400 text-zinc-800', 'avatar' => 64, 'medal' => 'medal-silver'],
                ['order' => 'order-3', 'column' => 'h-24 from-amber-200 to-amber-400 text-amber-950', 'avatar' => 64, 'medal' => 'medal-bronze'],
            ];
            $topDepartmentPoints = max(max($this->departmentStandings ?: [0]), 1);
        @endphp

        <div class="space-y-6">
            <div>
                <flux:heading size="xl" class="flex items-center gap-2"><x-tourdle.pixel-icon name="trophy" /> Ayvacık MYO'nun En İyileri</flux:heading>
                <flux:subheading>Sıralama <x-tourdle.pixel-icon name="star" /> puana göre. Karakterini Market'ten seçebilirsin!</flux:subheading>
                @if (auth()->user()->is_teacher)
                    <p class="mt-1 text-xs text-zinc-400">Öğretmen hesapları sıralamaya dahil değildir.</p>
                @elseif (auth()->user()->is_showcase)
                    <p class="mt-1 text-xs text-zinc-400">Demo hesaplar sıralamaya dahil değildir.</p>
                @elseif (! auth()->user()->isRanked())
                    <p class="mt-1 text-xs text-zinc-400">Sıralamada görünmüyorsun. Admin Paneli'nden kendini ekleyebilirsin.</p>
                @endif
            </div>

            {{-- Dönem: tüm zamanlar, bu ay, bu hafta --}}
            <div class="grid grid-cols-3 gap-1 rounded-xl bg-zinc-100 p-1 dark:bg-zinc-800" data-leaderboard-periods>
                @foreach (\App\Enums\LeaderboardPeriod::cases() as $periodOption)
                    <button
                        type="button"
                        wire:click="$set('period', '{{ $periodOption->value }}')"
                        wire:key="period-{{ $periodOption->value }}"
                        @class([
                            'rounded-lg px-2 py-1.5 text-xs font-semibold transition',
                            'bg-white text-zinc-900 shadow-sm dark:bg-zinc-700 dark:text-white' => $this->rankingPeriod() === $periodOption,
                            'text-zinc-500 hover:text-zinc-800 dark:text-zinc-400 dark:hover:text-white' => $this->rankingPeriod() !== $periodOption,
                        ])
                    >{{ $periodOption->label() }}</button>
                @endforeach
            </div>
            @if ($periodRange = $this->rankingPeriod()->range())
                <p class="-mt-3 text-center text-[11px] text-zinc-400">{{ $periodRange[0]->translatedFormat('j F') }} – {{ $periodRange[1]->translatedFormat('j F') }} arasında kazanılan puanlar</p>
            @endif

            @if ($podium->isEmpty())
                <p class="rounded-2xl bg-zinc-50 p-6 text-center text-sm text-zinc-500 dark:bg-zinc-800/60">Bu dönemde henüz puan kazanan yok. İlk sen ol!</p>
            @endif

            {{-- Kürsü --}}
            @if ($podium->isNotEmpty())
                <div class="relative overflow-hidden rounded-3xl bg-gradient-to-b from-[#002447] to-[#0b4f8a] px-3 pt-20">
                    <div class="pointer-events-none absolute inset-x-0 top-0 h-24 bg-[radial-gradient(ellipse_at_top,rgba(255,204,0,0.25),transparent_70%)]"></div>

                    <div class="relative grid grid-cols-3 items-end gap-2">
                        @foreach ($podium as $index => $user)
                            <div wire:key="podium-{{ $user->id }}" class="{{ $podiumStyles[$index]['order'] }} flex min-w-0 flex-col items-center text-center">
                                @if ($index === 0)
                                    @php($crown = $user->character()->crownOffset($podiumStyles[0]['avatar']))
                                    {{-- The crown sits on the head and bounces together with the character. --}}
                                    <div class="relative animate-[bounce_2.5s_ease-in-out_infinite] drop-shadow-[0_6px_6px_rgba(0,0,0,0.35)]">
                                        <x-tourdle.pixel-avatar :character="$user->character()" :size="$podiumStyles[0]['avatar']" />
                                        @if ($crown)
                                            <div class="pointer-events-none absolute left-0 top-0 leading-none" style="transform: translate({{ $crown['x'] }}px, {{ $crown['y'] }}px)">
                                                <x-tourdle.pixel-icon name="crown-hat" :size="$podiumStyles[0]['avatar']" :inline="false" @class(['animate-float' => $user->character()->crownFloats()]) />
                                            </div>
                                        @endif
                                    </div>
                                @else
                                    <x-tourdle.pixel-avatar :character="$user->character()" :size="$podiumStyles[$index]['avatar']" class="drop-shadow-[0_6px_6px_rgba(0,0,0,0.35)]" />
                                @endif

                                <div @class(['mt-1 w-full truncate text-xs font-bold', 'text-[#FFCC00]' => $user->id === auth()->id(), 'text-white' => $user->id !== auth()->id()])>{{ $user->name_surname }}</div>
                                <div class="text-[11px] font-semibold text-blue-100/80 tabular-nums"><x-tourdle.pixel-icon name="star" /> {{ $user->ranking_points }}</div>

                                <div class="mt-2 flex w-full {{ $podiumStyles[$index]['column'] }} flex-col items-center justify-start rounded-t-xl bg-gradient-to-b pt-1.5 shadow-inner">
                                    <x-tourdle.pixel-icon :name="$podiumStyles[$index]['medal']" :inline="false" />
                                    <span class="text-lg font-black">{{ $index + 1 }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Diğerleri --}}
            @if ($others->isNotEmpty() || ($this->currentUserRank ?? 0) > $this::LIMIT)
                <div class="space-y-1.5">
                    @foreach ($others as $index => $user)
                        <div wire:key="leaderboard-user-{{ $user->id }}" @class([
                            'flex items-center gap-3 rounded-2xl px-3 py-2',
                            'bg-[#003366]/5 ring-1 ring-[#003366]/20 dark:bg-[#FFCC00]/10 dark:ring-[#FFCC00]/30' => $user->id === auth()->id(),
                            'bg-zinc-50 dark:bg-zinc-800/60' => $user->id !== auth()->id(),
                        ])>
                            <span class="w-5 text-center text-sm font-bold text-zinc-400">{{ $index + 1 }}</span>
                            <div class="rounded-lg bg-gradient-to-b {{ $user->character()->backgroundClasses() }} p-1">
                                <x-tourdle.pixel-avatar :character="$user->character()" :size="32" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="truncate text-sm font-semibold dark:text-white">{{ $user->name_surname }}</div>
                                <div class="truncate text-[11px] text-zinc-500">{{ $user->department?->value ?? '—' }}</div>
                            </div>
                            <span class="text-sm font-black tabular-nums text-[#003366] dark:text-[#FFCC00]"><x-tourdle.pixel-icon name="star" /> {{ $user->ranking_points }}</span>
                        </div>
                    @endforeach

                    @if (($this->currentUserRank ?? 0) > $this::LIMIT)
                        <div class="flex items-center gap-3 rounded-2xl bg-[#003366]/5 px-3 py-2 ring-1 ring-[#003366]/20 dark:bg-[#FFCC00]/10 dark:ring-[#FFCC00]/30">
                            <span class="w-5 text-center text-xs font-bold text-zinc-400">#{{ $this->currentUserRank }}</span>
                            <div class="rounded-lg bg-gradient-to-b {{ auth()->user()->character()->backgroundClasses() }} p-1">
                                <x-tourdle.pixel-avatar :character="auth()->user()->character()" :size="32" />
                            </div>
                            <div class="flex-1 text-sm font-semibold dark:text-white">Sen</div>
                            <span class="text-sm font-black tabular-nums text-[#003366] dark:text-[#FFCC00]"><x-tourdle.pixel-icon name="star" /> {{ $this->currentUserPoints }}</span>
                        </div>
                    @endif
                </div>
            @endif

            <a href="{{ route('market') }}" wire:navigate class="flex items-center justify-between gap-3 rounded-2xl bg-[#FFCC00]/15 px-4 py-3 text-sm ring-1 ring-[#FFCC00]/40 transition hover:bg-[#FFCC00]/25">
                <span class="font-semibold text-zinc-800 dark:text-zinc-100"><x-tourdle.pixel-icon name="bag" /> Karakterini değiştirmek ister misin?</span>
                <span class="font-bold text-[#003366] dark:text-[#FFCC00]">Market →</span>
            </a>

            {{-- Bölüm Yarışı --}}
            <div class="rounded-2xl bg-zinc-50 p-4 dark:bg-zinc-800/60">
                <div class="mb-3 text-sm font-bold dark:text-white"><x-tourdle.pixel-icon name="cap" /> Bölüm Yarışı</div>
                <div class="space-y-2.5">
                    @foreach ($this->departmentStandings as $department => $points)
                        <div wire:key="department-{{ $loop->index }}">
                            <div class="flex items-baseline justify-between gap-2 text-xs">
                                <span class="truncate text-zinc-600 dark:text-zinc-300">{{ $department }}</span>
                                <span class="shrink-0 font-bold tabular-nums text-[#003366] dark:text-[#FFCC00]">{{ $points }}</span>
                            </div>
                            <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700">
                                <div class="h-full rounded-full bg-gradient-to-r from-[#003366] to-[#1d6fb8] dark:from-[#FFCC00] dark:to-amber-500" style="width: {{ $points / $topDepartmentPoints * 100 }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
        @endif
    </flux:modal>
</div>
