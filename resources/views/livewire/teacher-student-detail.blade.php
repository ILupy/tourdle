<div class="mx-auto w-full max-w-6xl space-y-6">
    <a href="{{ route('teacher.students') }}" wire:navigate class="-my-2 inline-flex items-center gap-1 py-2 pe-3 text-sm font-semibold text-zinc-500 hover:text-zinc-900 dark:hover:text-white">← Öğrenciler</a>

    {{-- Öğrenci kartı --}}
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#002447] via-[#003366] to-[#0b4f8a] p-6 text-white shadow-xl sm:p-8">
        <div class="pointer-events-none absolute -right-16 -top-20 size-64 rounded-full bg-white/5"></div>
        <div class="relative flex flex-wrap items-center gap-5">
            <div class="shrink-0 rounded-2xl bg-gradient-to-b {{ $student->character()->backgroundClasses() }} p-2 ring-1 ring-white/20">
                <x-tourdle.pixel-avatar :character="$student->character()" :size="64" />
            </div>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-2xl font-black tracking-tight sm:text-3xl">{{ $student->name_surname }}</h1>
                    @if ($student->is_admin)
                        <span class="rounded-full bg-[#FFCC00] px-2 py-0.5 text-xs font-bold text-[#002447]">Admin</span>
                    @elseif ($student->is_teacher)
                        <span class="rounded-full bg-[#FFCC00] px-2 py-0.5 text-xs font-bold text-[#002447]">Öğretmen</span>
                    @endif
                    @if ($student->is_showcase)
                        <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-bold text-amber-800">Demo hesap</span>
                    @endif
                    @if ($student->is_demo)
                        <span class="rounded-full bg-white/15 px-2 py-0.5 text-xs font-bold">Demo</span>
                    @endif
                    @if ($student->isDisabled())
                        <span class="rounded-full bg-red-500 px-2 py-0.5 text-xs font-bold text-white">Devre dışı</span>
                    @endif
                </div>
                <div class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-sm text-blue-100/80">
                    <span class="font-mono">#{{ $student->student_no }}</span>
                    <span><x-tourdle.pixel-icon name="cap" /> {{ $student->department?->value ?? 'Bölüm seçilmemiş' }}</span>
                    <span><x-tourdle.pixel-icon name="calendar" /> Kayıt: {{ $student->created_at->translatedFormat('j F Y') }}</span>
                </div>
            </div>
            <div class="flex gap-2">
                <div class="rounded-2xl bg-white/10 px-5 py-3 text-center ring-1 ring-white/15">
                    <div class="text-3xl font-black tabular-nums">{{ $student->total_points }}</div>
                    <div class="text-[11px] uppercase tracking-widest text-blue-100/70"><x-tourdle.pixel-icon name="star" /> Puan</div>
                </div>
                <div class="rounded-2xl bg-white/10 px-5 py-3 text-center ring-1 ring-white/15">
                    <div class="text-3xl font-black tabular-nums">{{ $student->total_shells }}</div>
                    <div class="text-[11px] uppercase tracking-widest text-blue-100/70"><x-tourdle.pixel-icon name="shell" /> Shells</div>
                </div>
            </div>
        </div>

        <div class="relative mt-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="mb-1.5 text-[11px] uppercase tracking-widest text-blue-100/70">Son 14 gün</div>
                <div class="flex gap-1">
                    @foreach ($this->activity as $date => $played)
                        <div title="{{ \Illuminate\Support\Carbon::parse($date)->translatedFormat('j M') }}{{ $played ? ' · oynadı' : '' }}" @class(['size-4 rounded', 'bg-[#FFCC00]' => $played, 'bg-white/15' => ! $played])></div>
                    @endforeach
                </div>
            </div>
            <div class="text-sm text-blue-100/80">
                Son giriş:
                <span class="font-semibold text-white">{{ $student->last_login_at ? $student->last_login_at->translatedFormat('j F Y, H:i').' ('.$student->last_login_at->diffForHumans().')' : 'kayıt yok' }}</span>
            </div>
        </div>
    </div>

    {{-- İstatistikler --}}
    <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
        <x-tourdle.stat-card icon="gamepad" label="Oynanan" :value="$this->stats['played']" />
        <x-tourdle.stat-card icon="trophy" label="Başarı" :value="'%'.$this->stats['winRate'].' ('.$this->stats['wins'].')'" />
        <x-tourdle.stat-card icon="target" label="Ort. deneme" :value="$this->stats['averageAttempts'] ?: '—'" />
        <x-tourdle.stat-card icon="fire" label="Güncel seri" :value="$this->stats['streak'].' gün'" />
        <x-tourdle.stat-card icon="speech" label="Cümle başarısı" :value="'%'.$this->stats['sentenceRate'].' ('.$this->stats['sentences'].')'" />
        <x-tourdle.stat-card icon="tordi" label="Tordi kullanımı" :value="$this->stats['tordi']" />
        <x-tourdle.stat-card icon="unlock" label="Giriş sayısı" :value="$student->loginActivities()->count()" />
        <div class="flex items-center justify-center rounded-2xl bg-white p-3 shadow-sm ring-1 ring-zinc-200/80 dark:bg-zinc-900 dark:ring-zinc-800">
            @if ($issuedCode)
                <div class="text-center">
                    <div class="font-mono text-2xl font-black tracking-[0.25em] text-[#003366] dark:text-[#FFCC00]">{{ $issuedCode }}</div>
                    <div class="text-[11px] text-zinc-500">Şifre kodu · 24 saat geçerli</div>
                </div>
            @else
                <flux:button size="sm" icon="key" wire:click="issuePasswordCode" wire:confirm="{{ $student->name_surname }} için yeni şifre kodu oluşturulsun mu?">Şifre kodu oluştur</flux:button>
            @endif
        </div>
    </div>

    {{-- Kelime takibi: seçilen günlerde hangi kelimeleri yaptı, hangilerini atladı --}}
    @php
        [$rangeFrom, $rangeTo] = $this->dateRange();
        $tracking = $this->wordTracking;
    @endphp
    <section class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-zinc-200/80 dark:bg-zinc-900 dark:ring-zinc-800" data-word-tracking>
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h2 class="font-bold text-zinc-900 dark:text-white"><x-tourdle.pixel-icon name="calendar" /> Kelime takibi</h2>
                <p class="text-xs text-zinc-500">{{ $rangeFrom->translatedFormat('j F Y') }} – {{ $rangeTo->translatedFormat('j F Y') }} arasındaki günlerin kelimeleri</p>
            </div>
            <div class="flex flex-wrap items-end gap-2">
                <flux:input type="date" size="sm" label="Başlangıç" wire:model.live="from" :max="today()->toDateString()" />
                <flux:input type="date" size="sm" label="Bitiş" wire:model.live="to" :max="today()->toDateString()" />
                @foreach ([7 => 'Son 7 gün', 30 => 'Son 30 gün', 90 => 'Son 90 gün'] as $days => $rangeLabel)
                    <flux:button size="sm" variant="ghost" wire:click="lastDays({{ $days }})">{{ $rangeLabel }}</flux:button>
                @endforeach
            </div>
        </div>

        <div class="mt-4 flex flex-wrap gap-2">
            @foreach (\App\Enums\WordProgress::cases() as $progress)
                @continue($tracking['counts'][$progress->value] === 0 && $progress === \App\Enums\WordProgress::NotRegistered)
                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-black/5 {{ $progress->cellClasses() }}">
                    <x-tourdle.pixel-icon :name="$progress->icon()" /> {{ $progress->label() }}: {{ $tracking['counts'][$progress->value] }}
                </span>
            @endforeach
        </div>

        @if ($tracking['rows']->isEmpty())
            <p class="mt-4 rounded-2xl bg-zinc-50 p-6 text-center text-sm text-zinc-500 dark:bg-zinc-800/60">Bu tarihlerde yayınlanmış kelime yok.</p>
        @else
            <div class="mt-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($tracking['rows'] as $row)
                    <div wire:key="tracking-{{ $row['word']->id }}" class="flex items-center gap-3 rounded-2xl px-3 py-2.5 ring-1 ring-black/5 {{ $row['progress']->cellClasses() }}">
                        <x-tourdle.pixel-icon :name="$row['progress']->icon()" :inline="false" :size="16" />
                        <div class="min-w-0 flex-1">
                            <div class="truncate font-bold tracking-wide">{{ $row['word']->word }}</div>
                            <div class="truncate text-xs opacity-80">
                                {{ $row['word']->publish_date->translatedFormat('j M Y, D') }} · {{ $row['progress']->label() }}
                                @if ($row['progress'] === \App\Enums\WordProgress::Won) ({{ $row['gameLog']->attempts }}. deneme) @endif
                                @if ($row['gameLog']?->is_catch_up) · telafi @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <div class="grid gap-6 lg:grid-cols-5">
        {{-- Oyun geçmişi --}}
        <div class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-zinc-200/80 lg:col-span-3 dark:bg-zinc-900 dark:ring-zinc-800">
            <h2 class="mb-4 font-bold text-zinc-900 dark:text-white"><x-tourdle.pixel-icon name="gamepad" /> Oyun geçmişi <span class="text-xs font-normal text-zinc-400">(son 30)</span></h2>

            <div class="space-y-1.5">
                @forelse ($this->games as $game)
                    <div wire:key="game-{{ $game->id }}" class="flex items-center gap-3 rounded-2xl px-3 py-2.5 hover:bg-zinc-50 dark:hover:bg-zinc-800/60">
                        <div @class([
                            'flex size-9 shrink-0 items-center justify-center rounded-xl text-sm',
                            'bg-emerald-100 dark:bg-emerald-950' => $game->status === \App\Enums\GameStatus::Won,
                            'bg-red-100 dark:bg-red-950' => $game->status === \App\Enums\GameStatus::Lost,
                            'bg-zinc-100 dark:bg-zinc-800' => $game->status === \App\Enums\GameStatus::InProgress,
                        ])><x-tourdle.pixel-icon :name="match ($game->status) { \App\Enums\GameStatus::Won => 'check', \App\Enums\GameStatus::Lost => 'cross', default => 'hourglass' }" :inline="false" :size="16" /></div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1.5 truncate font-bold tracking-wide text-zinc-900 dark:text-white">
                                {{ $game->word?->word ?? '—' }}
                                @if ($game->is_catch_up)
                                    <span class="rounded-full bg-blue-100 px-1.5 py-0.5 text-[10px] font-semibold tracking-normal text-blue-700 dark:bg-blue-950 dark:text-blue-300"><x-tourdle.pixel-icon name="clock" /> telafi</span>
                                @endif
                            </div>
                            <div class="truncate text-xs text-zinc-500">
                                {{ $game->game_date->translatedFormat('j M Y') }}
                                · {{ $game->status === \App\Enums\GameStatus::Won ? $game->attempts.'. denemede' : ($game->status === \App\Enums\GameStatus::Lost ? 'bulamadı' : 'devam ediyor ('.$game->attempts.'/6)') }}
                                @if ($game->tordi_used) · <x-tourdle.pixel-icon name="tordi" /> @endif
                                @if ($game->sentenceWord)
                                    · <x-tourdle.pixel-icon name="speech" /> {{ $game->sentenceWord->word }} @if ($game->sentence_correct === null) (cevaplamadı) @else<x-tourdle.pixel-icon :name="$game->sentence_correct ? 'check' : 'cross'" />@endif
                                @endif
                            </div>
                        </div>
                        <div class="shrink-0 text-sm font-bold tabular-nums text-[#003366] dark:text-[#FFCC00]">+{{ $game->totalShells() }}</div>
                    </div>
                @empty
                    <p class="rounded-2xl bg-zinc-50 p-6 text-center text-sm text-zinc-500 dark:bg-zinc-800/60">Henüz oyun yok.</p>
                @endforelse
            </div>
        </div>

        {{-- Giriş geçmişi --}}
        <div class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-zinc-200/80 lg:col-span-2 dark:bg-zinc-900 dark:ring-zinc-800">
            <h2 class="font-bold text-zinc-900 dark:text-white"><x-tourdle.pixel-icon name="unlock" /> Giriş geçmişi</h2>
            <p class="mb-4 text-xs text-zinc-400">Son 20 giriş · kayıtlar {{ \App\Models\LoginActivity::KEEP_FOR_DAYS }} gün saklanır</p>

            <div class="space-y-1.5">
                @forelse ($this->logins as $login)
                    <div wire:key="login-{{ $login->id }}" class="flex items-center gap-3 rounded-2xl px-3 py-2 hover:bg-zinc-50 dark:hover:bg-zinc-800/60">
                        <div class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-zinc-100 text-base dark:bg-zinc-800"><x-tourdle.pixel-icon :name="$login->isMobile() ? 'phone' : 'laptop'" :inline="false" :size="16" /></div>
                        <div class="min-w-0 flex-1">
                            <div class="text-sm font-medium text-zinc-800 dark:text-zinc-200">{{ $login->logged_in_at->translatedFormat('j M Y, H:i') }}</div>
                            <div class="truncate text-xs text-zinc-500">{{ $login->device() }} · {{ $login->ip_address ?? '—' }}{{ $login->remembered ? ' · otomatik' : '' }}</div>
                        </div>
                        <div class="shrink-0 text-xs text-zinc-400">{{ $login->logged_in_at->diffForHumans(short: true) }}</div>
                    </div>
                @empty
                    <p class="rounded-2xl bg-zinc-50 p-6 text-center text-sm text-zinc-500 dark:bg-zinc-800/60">Henüz giriş kaydı yok. Giriş kayıtları bu özellik eklendikten sonra tutulmaya başlandı.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
