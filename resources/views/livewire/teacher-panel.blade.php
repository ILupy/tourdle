<div class="mx-auto w-full max-w-6xl space-y-6">
    <x-tourdle.page-header icon="board" title="Öğretmen Paneli" subtitle="Kelime takvimini yönet, sınıfların nerede zorlandığını gör.">
        <x-slot:actions>
            <a href="{{ route('teacher.students') }}" wire:navigate class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-4 py-2.5 text-sm font-semibold text-white ring-1 ring-white/20 transition hover:bg-white/20"><x-tourdle.pixel-icon name="people" /> Öğrenciler</a>
            <button type="button" wire:click="create" class="inline-flex items-center gap-2 rounded-xl bg-[#FFCC00] px-4 py-2.5 text-sm font-bold text-[#002447] shadow-lg shadow-black/10 transition hover:-translate-y-0.5 hover:bg-yellow-300">
                ＋ Yeni Kelime
            </button>
        </x-slot:actions>
    </x-tourdle.page-header>

    {{-- Takvim uyarısı --}}
    @if (! $this->calendarStatus['hasToday'])
        <div class="flex flex-wrap items-center gap-4 rounded-3xl bg-red-50 p-5 ring-1 ring-red-200 dark:bg-red-950/50 dark:ring-red-900">
            <div class="text-3xl"><x-tourdle.pixel-icon name="alert" /></div>
            <div class="min-w-0 flex-1">
                <div class="font-bold text-red-900 dark:text-red-100">Bugün için kelime yok!</div>
                <div class="text-sm text-red-800/80 dark:text-red-200/80">Öğrenciler şu an oynayamıyor. Hemen bugüne bir kelime ekle.</div>
            </div>
            <flux:button variant="danger" icon="plus" wire:click="create">Kelime ekle</flux:button>
        </div>
    @elseif ($this->calendarStatus['daysLeft'] < $this::CALENDAR_WARNING_DAYS)
        <div class="flex flex-wrap items-center gap-4 rounded-3xl bg-amber-50 p-5 ring-1 ring-amber-200 dark:bg-amber-950/50 dark:ring-amber-900">
            <div class="text-3xl"><x-tourdle.pixel-icon name="hourglass" /></div>
            <div class="min-w-0 flex-1">
                <div class="font-bold text-amber-900 dark:text-amber-100">Takvimde sadece {{ $this->calendarStatus['daysLeft'] }} gün kelime kaldı</div>
                <div class="text-sm text-amber-800/80 dark:text-amber-200/80">Kesintisiz kelime {{ today()->addDays($this->calendarStatus['daysLeft'] - 1)->translatedFormat('j F') }} tarihine kadar var. Öğrenciler boş güne denk gelmesin diye yeni kelimeler ekle.</div>
            </div>
            <flux:button icon="plus" wire:click="create">Kelime ekle</flux:button>
        </div>
    @endif

    {{-- Genel Bakış --}}
    <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
        <x-tourdle.stat-card icon="cap" label="Öğrenci" :value="$this->overview['students']" />
        <x-tourdle.stat-card icon="fire" label="Bugün oynayan" :value="$this->overview['activeToday']" />
        <x-tourdle.stat-card icon="gamepad" label="Toplam oyun" :value="$this->overview['games']" />
        <x-tourdle.stat-card icon="trophy" label="Başarı oranı" :value="'%'.$this->overview['winRate']" />
        <x-tourdle.stat-card icon="target" label="Ort. deneme" :value="$this->overview['averageAttempts']" />
        <x-tourdle.stat-card icon="speech" label="Cümle başarısı" :value="'%'.$this->overview['sentenceRate']" />
    </div>

    {{-- Risk altındaki öğrenciler: son günlerde hiç oynamayanlar --}}
    @if ($this->inactiveStudents['count'] > 0)
        <section class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-zinc-200/80 dark:bg-zinc-900 dark:ring-zinc-800" data-inactive-students>
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="flex items-center gap-2 font-bold text-zinc-900 dark:text-white"><x-tourdle.pixel-icon name="alert" /> Risk altındaki öğrenciler <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs text-amber-800 dark:bg-amber-950 dark:text-amber-300">{{ $this->inactiveStudents['count'] }}</span></h2>
                    <p class="mt-1 text-xs text-zinc-500">Son {{ $this::INACTIVE_DAYS }} gündür (bugün dahil) hiç oynamayanlar. Hiç oynamamış ya da en uzun süredir ara verenler üstte.</p>
                </div>
                <a href="{{ route('teacher.tracking') }}" wire:navigate class="text-sm font-semibold text-[#003366] hover:underline dark:text-[#FFCC00]">Kelime takibinde gör →</a>
            </div>

            <div class="mt-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($this->inactiveStudents['students'] as $inactiveStudent)
                    <a href="{{ route('teacher.students.show', $inactiveStudent) }}" wire:navigate wire:key="inactive-{{ $inactiveStudent->id }}" class="flex items-center gap-3 rounded-2xl bg-zinc-50 px-3 py-2.5 transition hover:bg-amber-50 dark:bg-zinc-800/60 dark:hover:bg-amber-950/40">
                        <x-tourdle.pixel-avatar :character="$inactiveStudent->character()" :size="32" />
                        <div class="min-w-0 flex-1">
                            <div class="truncate text-sm font-semibold text-zinc-900 dark:text-white">{{ $inactiveStudent->name_surname }}</div>
                            <div class="truncate text-xs text-zinc-500">
                                {{ $inactiveStudent->last_played_on ? 'Son oyun: '.\Illuminate\Support\Carbon::parse($inactiveStudent->last_played_on)->translatedFormat('j M') . ' ('.(int) \Illuminate\Support\Carbon::parse($inactiveStudent->last_played_on)->diffInDays(today()).' gün önce)' : 'Hiç oynamadı' }}
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>

            @if ($this->inactiveStudents['count'] > $this::INACTIVE_LIST_LIMIT)
                <p class="mt-3 text-xs text-zinc-500">ve {{ $this->inactiveStudents['count'] - $this::INACTIVE_LIST_LIMIT }} öğrenci daha.</p>
            @endif
        </section>
    @endif

    {{-- Sekmeler --}}
    <div class="inline-flex max-w-full overflow-x-auto rounded-xl bg-zinc-100 p-1 dark:bg-zinc-800">
        @foreach (['calendar' => ['calendar', 'Kelime Takvimi'], 'sentences' => ['speech', 'Cümleler'], 'passwords' => ['key', 'Şifre Talepleri'], 'stats' => ['chart', 'İstatistikler']] as $key => [$tabIcon, $label])
            <button
                type="button"
                wire:click="$set('tab', '{{ $key }}')"
                @class([
                    'rounded-lg px-4 py-2 text-sm font-semibold whitespace-nowrap transition',
                    'bg-white text-zinc-900 shadow-sm dark:bg-zinc-700 dark:text-white' => $tab === $key,
                    'text-zinc-500 hover:text-zinc-800 dark:text-zinc-400 dark:hover:text-white' => $tab !== $key,
                ])
            >
                <x-tourdle.pixel-icon :name="$tabIcon" /> {{ $label }}
                @if ($key === 'passwords' && $this->pendingPasswordRequests > 0)
                    <span class="ms-1 rounded-full bg-amber-500 px-1.5 py-0.5 text-[10px] font-bold text-white">{{ $this->pendingPasswordRequests }}</span>
                @endif
            </button>
        @endforeach
    </div>

    @if ($tab === 'calendar')
        {{-- Bu Hafta --}}
        @if (! $showPast && $this->upcomingWeek->isNotEmpty())
            <div>
                <h2 class="mb-3 text-sm font-bold uppercase tracking-widest text-zinc-500">Bu Hafta</h2>
                <div class="-mx-1 flex gap-3 overflow-x-auto px-1 pb-2">
                    @foreach ($this->upcomingWeek as $weekWord)
                        <button
                            type="button"
                            wire:key="week-{{ $weekWord->id }}"
                            wire:click="edit({{ $weekWord->id }})"
                            @class([
                                'flex w-36 shrink-0 flex-col rounded-2xl p-4 text-left ring-1 transition hover:-translate-y-0.5 hover:shadow-lg',
                                'bg-[#003366] text-white ring-[#003366]' => $weekWord->publish_date->isToday(),
                                'bg-white ring-zinc-200 dark:bg-zinc-900 dark:ring-zinc-800' => ! $weekWord->publish_date->isToday(),
                            ])
                        >
                            <span @class(['text-[11px] font-semibold uppercase tracking-wider', 'text-[#FFCC00]' => $weekWord->publish_date->isToday(), 'text-zinc-400' => ! $weekWord->publish_date->isToday()])>
                                {{ $weekWord->publish_date->isToday() ? 'Bugün' : $weekWord->publish_date->translatedFormat('D, j M') }}
                            </span>
                            <span @class(['mt-2 truncate text-lg font-black tracking-wide', 'text-zinc-900 dark:text-white' => ! $weekWord->publish_date->isToday()])>{{ $weekWord->word }}</span>
                            <span @class(['truncate text-xs', 'text-blue-100' => $weekWord->publish_date->isToday(), 'text-zinc-500' => ! $weekWord->publish_date->isToday()])>
                                @if ($weekWord->category)<x-tourdle.pixel-icon :name="$weekWord->category->icon()" />@endif {{ $weekWord->translation }}
                            </span>
                        </button>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-zinc-200/80 dark:bg-zinc-900 dark:ring-zinc-800">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-100 px-5 py-4 dark:border-zinc-800">
                <div>
                    <h2 class="font-bold text-zinc-900 dark:text-white">{{ $showPast ? 'Geçmiş kelimeler' : 'Takvim' }}</h2>
                    <p class="text-xs text-zinc-500">{{ $showPast ? 'Yeniden eskiye' : 'Bugün ve sonraki günler · sırayı değiştirmek için satırın başındaki tutamaçtan sürükle' }}</p>
                </div>
                <flux:switch wire:model.live="showPast" label="Geçmişi göster" align="left" />
            </div>

            <div class="px-2 pb-2 sm:px-4">
                <flux:table :paginate="$this->calendar">
                    <flux:table.columns>
                        <flux:table.column>Tarih</flux:table.column>
                        <flux:table.column>Kelime</flux:table.column>
                        <flux:table.column class="hidden md:table-cell">Kategori</flux:table.column>
                        <flux:table.column class="hidden lg:table-cell">İpucu</flux:table.column>
                        <flux:table.column>Oynayan</flux:table.column>
                        <flux:table.column></flux:table.column>
                    </flux:table.columns>

                    @php
                        // Bugünden sonraki, oynanmamış kelimeler sürüklenerek yer değiştirir; diğerleri sabit kalır.
                        [$movableWords, $fixedWords] = $this->calendar->getCollection()->partition(fn ($word) => ! $showPast && $word->isMovable());
                    @endphp

                    @foreach ([[$fixedWords, false], [$movableWords, true]] as [$calendarWords, $sortable])
                        @continue($calendarWords->isEmpty())
                        <flux:table.rows :wire:sort="$sortable ? 'sortWord' : null">
                            @foreach ($calendarWords as $calendarWord)
                                <flux:table.row :key="$calendarWord->id" :wire:sort:item="$sortable ? $calendarWord->id : null">
                                    <flux:table.cell class="whitespace-nowrap">
                                        <div class="flex items-center gap-2">
                                            @if ($sortable)
                                                <span wire:sort:handle class="cursor-grab touch-none text-zinc-300 hover:text-zinc-500 active:cursor-grabbing dark:text-zinc-600 dark:hover:text-zinc-400" title="Sürükleyerek sırasını değiştir"><flux:icon.bars-3 variant="micro" /></span>
                                            @endif
                                            <div>
                                                <div class="font-medium text-zinc-800 dark:text-zinc-200">{{ $calendarWord->publish_date->translatedFormat('j M') }}</div>
                                                <div class="text-xs text-zinc-400">{{ $calendarWord->publish_date->isToday() ? 'Bugün' : $calendarWord->publish_date->translatedFormat('l') }}</div>
                                            </div>
                                        </div>
                                    </flux:table.cell>
                                    <flux:table.cell variant="strong">
                                        <div class="tracking-wider">{{ $calendarWord->word }}</div>
                                        <div class="text-xs font-normal text-zinc-500">{{ $calendarWord->translation }}</div>
                                    </flux:table.cell>
                                    <flux:table.cell class="hidden md:table-cell">
                                        @if ($calendarWord->category)
                                            <span class="whitespace-nowrap rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $calendarWord->category->badgeClasses() }}"><x-tourdle.pixel-icon :name="$calendarWord->category->icon()" /> {{ $calendarWord->category->value }}</span>
                                        @endif
                                    </flux:table.cell>
                                    <flux:table.cell class="hidden max-w-xs truncate lg:table-cell">{{ $calendarWord->hint }}</flux:table.cell>
                                    <flux:table.cell>
                                        <span class="inline-flex min-w-8 justify-center rounded-full bg-zinc-100 px-2 py-0.5 text-xs font-bold tabular-nums dark:bg-zinc-800">{{ $calendarWord->plays_count }}</span>
                                    </flux:table.cell>
                                    <flux:table.cell class="whitespace-nowrap text-end">
                                        <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="edit({{ $calendarWord->id }})" aria-label="Düzenle" />
                                        @if ($calendarWord->plays_count === 0)
                                            <flux:button size="sm" variant="ghost" icon="trash" wire:click="delete({{ $calendarWord->id }})" wire:confirm="{{ $calendarWord->word }} silinsin mi? Sonraki kelimeler birer gün öne kayarak boşluğu dolduracak." aria-label="Sil" />
                                        @endif
                                    </flux:table.cell>
                                </flux:table.row>
                            @endforeach
                        </flux:table.rows>
                    @endforeach
                </flux:table>
            </div>
        </div>
    @elseif ($tab === 'sentences')
        <livewire:sentence-manager />
    @elseif ($tab === 'passwords')
        <livewire:password-requests />
    @else
        <div class="grid gap-6 lg:grid-cols-5">
            {{-- En Zorlanılan Kelimeler --}}
            <div class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-zinc-200/80 lg:col-span-3 dark:bg-zinc-900 dark:ring-zinc-800">
                <h2 class="font-bold text-zinc-900 dark:text-white"><x-tourdle.pixel-icon name="mountain" /> En çok zorlanılan kelimeler</h2>
                <p class="mb-4 text-xs text-zinc-500">Başarı oranı en düşükten yükseğe. Bu kelimeleri derste tekrar etmek iyi olabilir.</p>

                @if ($this->hardestWords->isEmpty())
                    <p class="rounded-2xl bg-zinc-50 p-6 text-center text-sm text-zinc-500 dark:bg-zinc-800">Henüz oynanmış kelime yok.</p>
                @else
                    <div class="space-y-2">
                        @foreach ($this->hardestWords as $hardWord)
                            <div wire:key="hard-{{ $hardWord->id }}" class="flex items-center gap-3 rounded-2xl p-3 transition hover:bg-zinc-50 dark:hover:bg-zinc-800/60">
                                <div class="w-28 shrink-0 sm:w-36">
                                    <div class="truncate font-black tracking-wide text-zinc-900 dark:text-white">{{ $hardWord->word }}</div>
                                    <div class="text-xs text-zinc-400">{{ $hardWord->publish_date->translatedFormat('j M Y') }}</div>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="h-2.5 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                                        <div @class(['h-full rounded-full', 'bg-red-500' => $hardWord->win_rate < 50, 'bg-amber-500' => $hardWord->win_rate >= 50 && $hardWord->win_rate < 80, 'bg-emerald-500' => $hardWord->win_rate >= 80]) style="width: {{ max($hardWord->win_rate, 3) }}%"></div>
                                    </div>
                                    <div class="mt-1 flex flex-wrap gap-x-3 text-[11px] text-zinc-500">
                                        <span>{{ $hardWord->plays_count }} oyun</span>
                                        <span>ort. {{ $hardWord->average_attempts ? number_format($hardWord->average_attempts, 1) : '—' }} deneme</span>
                                        <span><x-tourdle.pixel-icon name="tordi" /> {{ $hardWord->tordi_count }}</span>
                                    </div>
                                </div>
                                <div class="w-12 shrink-0 text-right text-sm font-black tabular-nums text-zinc-800 dark:text-zinc-100">%{{ $hardWord->win_rate }}</div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Bölümler --}}
            <div class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-zinc-200/80 lg:col-span-2 dark:bg-zinc-900 dark:ring-zinc-800">
                <h2 class="font-bold text-zinc-900 dark:text-white"><x-tourdle.pixel-icon name="cap" /> Bölüm yarışı</h2>
                <p class="mb-4 text-xs text-zinc-500">Toplam puan ve öğrenci başına ortalama.</p>

                @php($topShells = max($this->departmentStats->max('shells'), 1))
                <div class="space-y-3">
                    @foreach ($this->departmentStats->sortByDesc('shells') as $departmentStat)
                        <div wire:key="department-stat-{{ $loop->index }}">
                            <div class="flex items-baseline justify-between gap-2 text-sm">
                                <span class="truncate font-medium text-zinc-800 dark:text-zinc-200">{{ $departmentStat['department'] }}</span>
                                <span class="shrink-0 font-bold tabular-nums text-[#003366] dark:text-[#FFCC00]">{{ $departmentStat['shells'] }}</span>
                            </div>
                            <div class="mt-1 h-2 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                                <div class="h-full rounded-full bg-gradient-to-r from-[#003366] to-[#1d6fb8] dark:from-[#FFCC00] dark:to-amber-500" style="width: {{ $departmentStat['shells'] / $topShells * 100 }}%"></div>
                            </div>
                            <div class="mt-0.5 text-[11px] text-zinc-400">{{ $departmentStat['students'] }} öğrenci · ort. {{ $departmentStat['averageShells'] }} puan</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    {{-- Kelime Formu --}}
    <flux:modal name="word-form" class="w-full max-w-lg">
        <form wire:submit="save" class="space-y-4">
            <flux:heading size="lg">{{ $editingWordId ? 'Kelimeyi düzenle' : 'Yeni kelime' }}</flux:heading>

            @if ($editingPlayedWord)
                <flux:callout icon="information-circle" color="amber" heading="Bu kelime oynandı; kelime ve tarih değiştirilemez." />
            @endif

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="word" label="Kelime (İngilizce)" placeholder="RECEPTION" class="uppercase" :disabled="$editingPlayedWord" />
                <flux:input wire:model="publishDate" type="date" label="Yayın tarihi" :disabled="$editingPlayedWord" />
            </div>

            <flux:select wire:model="category" label="Kategori">
                <flux:select.option value="">Kategori yok</flux:select.option>
                @foreach (\App\Enums\WordCategory::cases() as $wordCategory)
                    <flux:select.option :value="$wordCategory->value">{{ $wordCategory->value }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:input wire:model="hint" label="İpucu (basit İngilizce)" placeholder="The front desk of a hotel." />
            <flux:input wire:model="translation" label="Türkçesi" placeholder="resepsiyon" />
            <flux:textarea wire:model="example" label="Örnek cümle (kelimeyi içermeli)" rows="2" placeholder="Please leave your key at reception." />

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="ghost">Vazgeç</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary">Kaydet</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
