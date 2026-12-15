<div class="mx-auto w-full max-w-6xl space-y-6">
    <x-tourdle.page-header icon="people" title="Öğrenciler" subtitle="Kayıtlı öğrencileri, giriş zamanlarını ve ilerlemelerini incele.">
        <x-slot:actions>
            <a href="{{ route('teacher.tracking') }}" wire:navigate class="inline-flex items-center gap-2 rounded-xl bg-[#FFCC00] px-4 py-2.5 text-sm font-bold text-[#002447] transition hover:bg-yellow-300"><x-tourdle.pixel-icon name="calendar" /> Kelime takibi</a>
            <a href="{{ route('teacher.leaderboard') }}" wire:navigate class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-4 py-2.5 text-sm font-semibold text-white ring-1 ring-white/20 transition hover:bg-white/20"><x-tourdle.pixel-icon name="trophy" /> Liderlik tablosu</a>
            <a href="{{ route('teacher.panel') }}" wire:navigate class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-4 py-2.5 text-sm font-semibold text-white ring-1 ring-white/20 transition hover:bg-white/20">← Öğretmen Paneli</a>
        </x-slot:actions>
    </x-tourdle.page-header>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-tourdle.stat-card icon="people" label="Kayıtlı kullanıcı" :value="$this->summary['total']" />
        <x-tourdle.stat-card icon="unlock" label="Bugün giriş yapan" :value="$this->summary['loggedInToday']" />
        <x-tourdle.stat-card icon="gamepad" label="Bu hafta oynayan" :value="$this->summary['playedThisWeek']" />
        <x-tourdle.stat-card icon="moon" label="Hiç giriş kaydı yok" :value="$this->summary['neverLoggedIn']" />
    </div>

    {{-- Filtreler --}}
    <div class="flex flex-wrap items-center gap-3">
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
        <div class="min-w-0 flex-1 sm:w-48 sm:flex-none">
            <flux:select wire:model.live="sort">
                @foreach ($this::SORTS as $sortKey => $sortLabel)
                    <flux:select.option :value="$sortKey">↕ {{ $sortLabel }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
    </div>

    {{-- Liste --}}
    <div class="overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-zinc-200/80 dark:bg-zinc-900 dark:ring-zinc-800">
        @if ($this->students->isEmpty())
            <div class="p-10 text-center text-sm text-zinc-500">
                Aramana uygun öğrenci yok.
                <button type="button" wire:click="clearFilters" class="font-semibold text-[#003366] underline dark:text-[#FFCC00]">Filtreleri temizle</button>
            </div>
        @else
            <div class="px-2 pb-2 sm:px-4">
                <flux:table :paginate="$this->students">
                    <flux:table.columns>
                        <flux:table.column>Öğrenci</flux:table.column>
                        <flux:table.column class="hidden md:table-cell">Bölüm</flux:table.column>
                        <flux:table.column><x-tourdle.pixel-icon name="star" /> / <x-tourdle.pixel-icon name="shell" /></flux:table.column>
                        <flux:table.column class="hidden sm:table-cell">Oyun</flux:table.column>
                        <flux:table.column class="hidden lg:table-cell">Son oyun</flux:table.column>
                        <flux:table.column>Son giriş</flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @foreach ($this->students as $student)
                            <flux:table.row :key="$student->id">
                                <flux:table.cell>
                                    <a href="{{ route('teacher.students.show', $student) }}" wire:navigate class="flex items-center gap-3">
                                        <div class="rounded-lg bg-gradient-to-b {{ $student->character()->backgroundClasses() }} p-1">
                                            <x-tourdle.pixel-avatar :character="$student->character()" :size="32" />
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5 truncate font-semibold text-zinc-900 hover:underline dark:text-white">
                                                {{ $student->name_surname }}
                                                @if ($student->is_admin)
                                                    <span class="rounded-full bg-[#003366] px-1.5 py-0.5 text-[10px] font-bold text-white dark:bg-[#FFCC00] dark:text-[#002447]">Admin</span>
                                                @elseif ($student->is_teacher)
                                                    <span class="rounded-full bg-[#003366] px-1.5 py-0.5 text-[10px] font-bold text-white dark:bg-[#FFCC00] dark:text-[#002447]">Öğretmen</span>
                                                @endif
                                                @if ($student->is_showcase)
                                                    <span class="rounded-full bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold text-amber-800 dark:bg-amber-950 dark:text-amber-300">Demo hesap</span>
                                                @endif
                                                @if ($student->is_demo)
                                                    <span class="rounded-full bg-zinc-200 px-1.5 py-0.5 text-[10px] font-bold text-zinc-700 dark:bg-zinc-700 dark:text-zinc-200">Demo</span>
                                                @endif
                                                @if ($student->isDisabled())
                                                    <span class="rounded-full bg-red-100 px-1.5 py-0.5 text-[10px] font-bold text-red-700 dark:bg-red-950 dark:text-red-300">Devre dışı</span>
                                                @endif
                                            </div>
                                            <div class="font-mono text-xs text-zinc-500">{{ $student->student_no }}</div>
                                        </div>
                                    </a>
                                </flux:table.cell>
                                <flux:table.cell class="hidden max-w-56 truncate md:table-cell">{{ $student->department?->value ?? '—' }}</flux:table.cell>
                                <flux:table.cell class="whitespace-nowrap tabular-nums">
                                    <span class="font-bold">{{ $student->total_points }}</span>
                                    <span class="text-xs text-zinc-400">/ {{ $student->total_shells }}</span>
                                </flux:table.cell>
                                <flux:table.cell class="hidden tabular-nums sm:table-cell">
                                    {{ $student->games_count }}
                                    @if ($student->games_count > 0)
                                        <span class="text-xs text-zinc-400">· %{{ (int) round($student->wins_count / $student->games_count * 100) }}</span>
                                    @endif
                                </flux:table.cell>
                                <flux:table.cell class="hidden whitespace-nowrap text-sm text-zinc-500 lg:table-cell">
                                    {{ $student->last_played_at ? \Illuminate\Support\Carbon::parse($student->last_played_at)->diffForHumans() : '—' }}
                                </flux:table.cell>
                                <flux:table.cell class="whitespace-nowrap">
                                    @if ($student->last_login_at)
                                        <div @class(['text-sm', 'font-semibold text-emerald-600' => $student->last_login_at->isToday(), 'text-zinc-700 dark:text-zinc-300' => ! $student->last_login_at->isToday()])>{{ $student->last_login_at->diffForHumans() }}</div>
                                        <div class="text-xs text-zinc-400">{{ $student->last_login_at->translatedFormat('j M, H:i') }}</div>
                                    @else
                                        <span class="text-sm text-zinc-400">Kayıt yok</span>
                                    @endif
                                </flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>
            </div>
        @endif
    </div>
</div>
