@php
    $simulator = app(\App\Actions\SimulateDemoPlayer::class);
    $activeCount = $this->demoPlayers->whereNull('disabled_at')->count();
@endphp

<div class="mx-auto w-full max-w-6xl space-y-6">
    <x-tourdle.page-header icon="tools" title="Admin Paneli" subtitle="Rol ver, demo oyuncuları yönet, test araçlarını kullan. Sadece admin görebilir." />

    {{-- Liderlik tablosunda görünme --}}
    <section class="flex flex-wrap items-center justify-between gap-4 rounded-3xl bg-white p-5 shadow-sm ring-1 ring-zinc-200/80 dark:bg-zinc-900 dark:ring-zinc-800">
        <div class="flex items-center gap-3">
            <x-tourdle.pixel-avatar :character="auth()->user()->character()" :size="32" />
            <div>
                <h2 class="flex items-center gap-2 font-bold text-zinc-900 dark:text-white"><x-tourdle.pixel-icon name="trophy" /> Liderlik tablosunda görün</h2>
                <p class="text-xs text-zinc-500">
                    {{ auth()->user()->admin_on_leaderboard ? 'Şu an sıralamada '.auth()->user()->total_points.' puanla görünüyorsun.' : 'Şu an sıralamada görünmüyorsun; öğrenciler seni listede görmez.' }}
                </p>
            </div>
        </div>
        <flux:button size="sm" :variant="auth()->user()->admin_on_leaderboard ? 'ghost' : 'primary'" wire:click="toggleLeaderboard">
            {{ auth()->user()->admin_on_leaderboard ? 'Sıralamadan çık' : 'Sıralamaya ekle' }}
        </flux:button>
    </section>

    {{-- Kullanıcılar ve roller --}}
    <section class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-zinc-200/80 dark:bg-zinc-900 dark:ring-zinc-800">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="flex items-center gap-2 font-bold text-zinc-900 dark:text-white"><x-tourdle.pixel-icon name="people" /> Kullanıcılar ve roller</h2>
                <p class="mt-1 max-w-2xl text-xs text-zinc-500">
                    <strong>Öğretmen</strong> öğretmen paneline girer: öğrencileri görür, kelimeleri ekler, siler ve sıralar.
                    <strong>Demo</strong> hesap giriş yapıp oynar ama sıralamada ve sınıf istatistiklerinde görünmez (tanıtım ve deneme için).
                </p>
            </div>
            <div class="w-full sm:w-72">
                <flux:input wire:model.live.debounce.300ms="accountSearch" icon="magnifying-glass" placeholder="İsim ya da numara..." clearable />
            </div>
        </div>

        @if ($this->accounts->isEmpty())
            <p class="mt-4 rounded-2xl bg-zinc-50 p-6 text-center text-sm text-zinc-500 dark:bg-zinc-800/60">Aramana uygun kullanıcı yok.</p>
        @else
            <div class="mt-4 divide-y divide-zinc-100 dark:divide-zinc-800">
                @foreach ($this->accounts as $account)
                    <div wire:key="account-{{ $account->id }}" class="flex flex-wrap items-center gap-3 py-3">
                        <x-tourdle.pixel-avatar :character="$account->character()" :size="32" />
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-1.5 text-sm font-semibold text-zinc-900 dark:text-white">
                                <span class="truncate">{{ $account->name_surname }}</span>
                                @if ($account->is_admin)
                                    <span class="rounded-full bg-[#003366] px-1.5 py-0.5 text-[10px] font-bold text-white dark:bg-[#FFCC00] dark:text-[#002447]">Admin</span>
                                @endif
                                @if ($account->is_teacher)
                                    <span class="rounded-full bg-[#003366] px-1.5 py-0.5 text-[10px] font-bold text-white dark:bg-[#FFCC00] dark:text-[#002447]">Öğretmen</span>
                                @endif
                                @if ($account->is_showcase)
                                    <span class="rounded-full bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold text-amber-800 dark:bg-amber-950 dark:text-amber-300">Demo hesap</span>
                                @endif
                            </div>
                            <div class="font-mono text-xs text-zinc-500">{{ $account->student_no }}</div>
                        </div>
                        @if ($account->is_admin)
                            <span class="text-xs text-zinc-400">Admin rolü komutla değişir</span>
                        @else
                            <div class="flex gap-2">
                                <flux:button size="sm" :variant="$account->is_teacher ? 'primary' : 'ghost'" icon="academic-cap" wire:click="toggleTeacher({{ $account->id }})" wire:confirm="{{ $account->is_teacher ? $account->name_surname.' için öğretmen rolü kaldırılsın mı? Öğretmen paneline giremez ve sıralamaya geri döner.' : $account->name_surname.' öğretmen yapılsın mı? Öğrencileri görür, kelimeleri ekler, siler ve sıralar; sıralamadan çıkar.' }}">
                                    {{ $account->is_teacher ? 'Öğretmenliği kaldır' : 'Öğretmen yap' }}
                                </flux:button>
                                <flux:button size="sm" :variant="$account->is_showcase ? 'primary' : 'ghost'" icon="eye" wire:click="toggleShowcase({{ $account->id }})" wire:confirm="{{ $account->is_showcase ? $account->name_surname.' için demo rolü kaldırılsın mı? Sıralamaya ve istatistiklere geri döner.' : $account->name_surname.' demo hesap yapılsın mı? Oynamaya devam eder ama sıralamada ve istatistiklerde görünmez.' }}">
                                    {{ $account->is_showcase ? 'Demo rolünü kaldır' : 'Demo yap' }}
                                </flux:button>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="mt-2">
                {{ $this->accounts->links() }}
            </div>
        @endif
    </section>

    {{-- Rol geçmişi --}}
    <section class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-zinc-200/80 dark:bg-zinc-900 dark:ring-zinc-800" data-role-history>
        <h2 class="flex items-center gap-2 font-bold text-zinc-900 dark:text-white"><x-tourdle.pixel-icon name="clipboard" /> Rol geçmişi</h2>
        <div class="mt-1 flex flex-wrap items-center justify-between gap-2">
            <p class="text-xs text-zinc-500">Kim, kime, ne zaman rol verdi ya da geri aldı. Son {{ $this::ROLE_HISTORY_LIMIT }} değişiklik.</p>
            <a href="{{ route('admin.logs') }}" wire:navigate class="text-sm font-semibold text-[#003366] hover:underline dark:text-[#FFCC00]">Tüm log →</a>
        </div>

        @if ($this->roleHistory->isEmpty())
            <p class="mt-4 rounded-2xl bg-zinc-50 p-6 text-center text-sm text-zinc-500 dark:bg-zinc-800/60">Henüz rol değişikliği yok.</p>
        @else
            <div class="mt-4 divide-y divide-zinc-100 dark:divide-zinc-800">
                @foreach ($this->roleHistory as $roleChange)
                    <div wire:key="role-change-{{ $roleChange->id }}" class="flex flex-wrap items-center gap-x-3 gap-y-1 py-2.5 text-sm">
                        <span @class([
                            'rounded-full px-2 py-0.5 text-[11px] font-bold',
                            'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300' => $roleChange->event === \App\Enums\ActivityEvent::RoleGranted,
                            'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-300' => $roleChange->event === \App\Enums\ActivityEvent::RoleRevoked,
                        ])>{{ $roleChange->event === \App\Enums\ActivityEvent::RoleGranted ? 'Verildi' : 'Geri alındı' }}</span>
                        <span class="min-w-0 flex-1 text-zinc-700 dark:text-zinc-200">{{ $roleChange->description }}</span>
                        <span class="text-xs text-zinc-500">{{ $roleChange->actorName() }}</span>
                        <span class="text-xs text-zinc-400">{{ $roleChange->created_at->translatedFormat('j M Y, H:i') }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Demo oyuncular --}}
    <section class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-zinc-200/80 dark:bg-zinc-900 dark:ring-zinc-800">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="flex items-center gap-2 font-bold text-zinc-900 dark:text-white"><x-tourdle.pixel-icon name="people" /> Demo oyuncular</h2>
                <p class="mt-1 max-w-2xl text-xs text-zinc-500">
                    Gerçek bir öğrenci gibi her gün kendi saatinde (08:00–23:00) bugünün kelimesini oynar, boşluk doldurmayı cevaplar, hediye kutusunu açar ve karakter alır.
                    Zamanlayıcı 5 dakikada bir çalışır. Durdurulan oyuncu oynamaz ve sıralamadan çıkar. Demo hesaplara giriş yapılamaz.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <flux:button size="sm" icon="user-plus" wire:click="createDemoPlayers">Demo oyuncu ekle</flux:button>
                <flux:button size="sm" variant="primary" icon="play" wire:click="playNow">Şimdi bir tur oynat</flux:button>
            </div>
        </div>

        <div class="mt-4 flex flex-wrap items-center gap-2 rounded-2xl bg-zinc-50 p-3 text-sm dark:bg-zinc-800/60">
            <span class="font-semibold text-zinc-800 dark:text-zinc-100">{{ $activeCount }} aktif · {{ $this->demoPlayers->count() - $activeCount }} durdurulmuş</span>
            <flux:spacer />
            <flux:button size="sm" icon="pause" wire:click="disableAll" :disabled="$activeCount === 0">Hepsini durdur</flux:button>
            <flux:button size="sm" icon="play" wire:click="enableAll" :disabled="$activeCount === $this->demoPlayers->count()">Hepsini etkinleştir</flux:button>
            <flux:button size="sm" variant="danger" icon="trash" wire:click="deleteAll" wire:confirm="Bütün demo oyuncular ve oyunları kalıcı olarak silinsin mi?" :disabled="$this->demoPlayers->isEmpty()">Hepsini sil</flux:button>
        </div>

        @if ($this->demoPlayers->isEmpty())
            <p class="mt-4 rounded-2xl bg-zinc-50 p-6 text-center text-sm text-zinc-500 dark:bg-zinc-800/60">Henüz demo oyuncu yok. "Demo oyuncu ekle" ile oluştur.</p>
        @else
            <div class="mt-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($this->demoPlayers as $player)
                    @php
                        $played = isset($this->playedToday[$player->id]);
                        $status = match (true) {
                            $player->isDisabled() => 'Durduruldu',
                            $played => 'Bugün oynadı',
                            ! $simulator->playsToday($player) => 'Bugün girmeyecek',
                            default => 'Saat '.$simulator->playTime($player)->format('H:i').' civarı oynayacak',
                        };
                    @endphp
                    <div wire:key="demo-{{ $player->id }}" @class([
                        'flex items-center gap-3 rounded-2xl p-3 ring-1',
                        'bg-white ring-zinc-200 dark:bg-zinc-900 dark:ring-zinc-700' => ! $player->isDisabled(),
                        'bg-zinc-50 opacity-60 ring-zinc-200 dark:bg-zinc-800/50 dark:ring-zinc-800' => $player->isDisabled(),
                    ])>
                        <x-tourdle.pixel-avatar :character="$player->character()" :size="32" />
                        <div class="min-w-0 flex-1">
                            <div class="truncate text-sm font-semibold text-zinc-900 dark:text-white">{{ $player->name_surname }}</div>
                            <div class="truncate text-xs text-zinc-500">{{ \App\Actions\SimulateDemoPlayer::SKILLS[$simulator->skill($player)] }} · {{ $player->total_points }} puan</div>
                            <div @class(['truncate text-[11px] font-semibold', 'text-emerald-600' => $played && ! $player->isDisabled(), 'text-zinc-400' => ! $played || $player->isDisabled()])>{{ $status }}</div>
                        </div>
                        <flux:button size="sm" :variant="$player->isDisabled() ? 'primary' : 'ghost'" wire:click="toggle({{ $player->id }})">
                            {{ $player->isDisabled() ? 'Etkinleştir' : 'Durdur' }}
                        </flux:button>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <livewire:test-tools />
</div>
