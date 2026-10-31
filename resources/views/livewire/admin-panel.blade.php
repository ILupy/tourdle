@php
    $simulator = app(\App\Actions\SimulateDemoPlayer::class);
    $activeCount = $this->demoPlayers->whereNull('disabled_at')->count();
@endphp

<div class="mx-auto w-full max-w-6xl space-y-6">
    <x-tourdle.page-header icon="tools" title="Admin Paneli" subtitle="Demo oyuncuları yönet, test araçlarını kullan. Sadece admin görebilir." />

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
