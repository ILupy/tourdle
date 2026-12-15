<div class="mx-auto w-full max-w-7xl space-y-6">
    <x-tourdle.page-header icon="trophy" title="Liderlik Tablosu" subtitle="Sıralamadaki herkes; tüm zamanlar, bu ay ya da bu hafta. Öğretmen ve demo hesaplar dahil değildir.">
        <x-slot:actions>
            <a href="{{ route('teacher.students') }}" wire:navigate class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-4 py-2.5 text-sm font-semibold text-white ring-1 ring-white/20 transition hover:bg-white/20">← Öğrenciler</a>
        </x-slot:actions>
    </x-tourdle.page-header>

    <div class="flex flex-wrap items-center gap-3">
        <div class="inline-flex rounded-xl bg-zinc-100 p-1 dark:bg-zinc-800">
            @foreach (\App\Enums\LeaderboardPeriod::cases() as $periodOption)
                <button
                    type="button"
                    wire:click="$set('period', '{{ $periodOption->value }}')"
                    wire:key="period-{{ $periodOption->value }}"
                    @class([
                        'rounded-lg px-3 py-1.5 text-sm font-semibold transition',
                        'bg-white text-zinc-900 shadow-sm dark:bg-zinc-700 dark:text-white' => $this->rankingPeriod() === $periodOption,
                        'text-zinc-500 hover:text-zinc-800 dark:text-zinc-400 dark:hover:text-white' => $this->rankingPeriod() !== $periodOption,
                    ])
                >{{ $periodOption->label() }}</button>
            @endforeach
        </div>
        <div class="w-full sm:w-auto sm:min-w-64 sm:flex-1">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="İsim ya da öğrenci numarası..." clearable />
        </div>
        <div class="min-w-0 flex-1 sm:w-64 sm:flex-none">
            <flux:select wire:model.live="department">
                <flux:select.option value="">Tüm bölümler</flux:select.option>
                @foreach (\App\Enums\Department::cases() as $departmentOption)
                    <flux:select.option :value="$departmentOption->value">{{ $departmentOption->value }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
    </div>

    <div class="overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-zinc-200/80 dark:bg-zinc-900 dark:ring-zinc-800">
        @if ($this->players->isEmpty())
            <p class="p-10 text-center text-sm text-zinc-500">Sıralamada aramana uygun kimse yok.</p>
        @else
            <div class="px-2 pb-2 sm:px-4">
                <flux:table :paginate="$this->players">
                    <flux:table.columns>
                        <flux:table.column class="w-16">Sıra</flux:table.column>
                        <flux:table.column>Öğrenci</flux:table.column>
                        <flux:table.column class="hidden md:table-cell">Bölüm</flux:table.column>
                        <flux:table.column align="end"><x-tourdle.pixel-icon name="star" /> {{ $this->rankingPeriod() === \App\Enums\LeaderboardPeriod::AllTime ? 'Puan' : $this->rankingPeriod()->label() }}</flux:table.column>
                        @if ($this->rankingPeriod() !== \App\Enums\LeaderboardPeriod::AllTime)
                            <flux:table.column align="end" class="hidden sm:table-cell">Toplam puan</flux:table.column>
                        @endif
                        <flux:table.column align="end" class="hidden sm:table-cell"><x-tourdle.pixel-icon name="shell" /> Shells</flux:table.column>
                        <flux:table.column align="end" class="hidden sm:table-cell">Oyun</flux:table.column>
                        <flux:table.column align="end" class="hidden lg:table-cell">Bulduğu</flux:table.column>
                        <flux:table.column align="end" class="hidden lg:table-cell">Başarı</flux:table.column>
                        <flux:table.column class="hidden xl:table-cell">Son oyun</flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @foreach ($this->players as $player)
                            @php $rank = $this->ranks[$player->id] ?? null; @endphp
                            <flux:table.row :key="$player->id">
                                <flux:table.cell>
                                    @if ($rank !== null && $rank <= 3)
                                        <x-tourdle.pixel-icon :name="['medal-gold', 'medal-silver', 'medal-bronze'][$rank - 1]" />
                                    @endif
                                    <span class="font-black tabular-nums text-zinc-900 dark:text-white">{{ $rank ?? '—' }}</span>
                                </flux:table.cell>
                                <flux:table.cell>
                                    <a href="{{ route('teacher.students.show', $player) }}" wire:navigate class="flex items-center gap-3">
                                        <div class="rounded-lg bg-gradient-to-b {{ $player->character()->backgroundClasses() }} p-1">
                                            <x-tourdle.pixel-avatar :character="$player->character()" :size="32" />
                                        </div>
                                        <div class="min-w-0">
                                            <div class="truncate font-semibold text-zinc-900 hover:underline dark:text-white">{{ $player->name_surname }}</div>
                                            <div class="font-mono text-xs text-zinc-500">{{ $player->student_no }}</div>
                                        </div>
                                    </a>
                                </flux:table.cell>
                                <flux:table.cell class="hidden max-w-56 truncate md:table-cell">{{ $player->department?->value ?? '—' }}</flux:table.cell>
                                <flux:table.cell align="end" class="font-black tabular-nums text-[#003366] dark:text-[#FFCC00]">{{ $player->ranking_points }}</flux:table.cell>
                                @if ($this->rankingPeriod() !== \App\Enums\LeaderboardPeriod::AllTime)
                                    <flux:table.cell align="end" class="hidden tabular-nums text-zinc-500 sm:table-cell">{{ $player->total_points }}</flux:table.cell>
                                @endif
                                <flux:table.cell align="end" class="hidden tabular-nums sm:table-cell">{{ $player->total_shells }}</flux:table.cell>
                                <flux:table.cell align="end" class="hidden tabular-nums sm:table-cell">{{ $player->games_count }}</flux:table.cell>
                                <flux:table.cell align="end" class="hidden tabular-nums lg:table-cell">{{ $player->wins_count }}</flux:table.cell>
                                <flux:table.cell align="end" class="hidden tabular-nums lg:table-cell">{{ $player->games_count > 0 ? '%'.(int) round($player->wins_count / $player->games_count * 100) : '—' }}</flux:table.cell>
                                <flux:table.cell class="hidden whitespace-nowrap text-sm text-zinc-500 xl:table-cell">
                                    {{ $player->last_played_on ? \Illuminate\Support\Carbon::parse($player->last_played_on)->translatedFormat('j M Y') : '—' }}
                                </flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>
            </div>
        @endif
    </div>
</div>
