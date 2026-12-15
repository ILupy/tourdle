@php
    [$rangeFrom, $rangeTo] = $this->dateRange();
    $progress = $this->progress;
@endphp

<div class="mx-auto w-full max-w-7xl space-y-6">
    <x-tourdle.page-header icon="calendar" title="Kelime Takibi" subtitle="Hangi öğrenci hangi gün kelimeyi yaptı, hangisini atladı. En fazla {{ $this::PER_PAGE }} öğrenci ve 31 gün bir arada görünür.">
        <x-slot:actions>
            <a href="{{ route('teacher.students') }}" wire:navigate class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-4 py-2.5 text-sm font-semibold text-white ring-1 ring-white/20 transition hover:bg-white/20">← Öğrenciler</a>
        </x-slot:actions>
    </x-tourdle.page-header>

    {{-- Filtreler --}}
    <div class="flex flex-wrap items-end gap-3">
        <div class="w-full sm:w-auto sm:min-w-56 sm:flex-1">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="İsim ya da öğrenci numarası..." clearable />
        </div>
        <div class="min-w-0 flex-1 sm:w-56 sm:flex-none">
            <flux:select wire:model.live="department">
                <flux:select.option value="">Tüm bölümler</flux:select.option>
                @foreach (\App\Enums\Department::cases() as $departmentOption)
                    <flux:select.option :value="$departmentOption->value">{{ $departmentOption->value }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
        <flux:input type="date" label="Başlangıç" wire:model.live="from" :max="today()->toDateString()" />
        <flux:input type="date" label="Bitiş" wire:model.live="to" :max="today()->toDateString()" />
        @foreach ([7 => 'Son 7 gün', 14 => 'Son 14 gün', 31 => 'Son 31 gün'] as $days => $rangeLabel)
            <flux:button variant="ghost" wire:click="lastDays({{ $days }})">{{ $rangeLabel }}</flux:button>
        @endforeach
    </div>

    {{-- Açıklama --}}
    <div class="flex flex-wrap items-center gap-2 text-xs">
        <span class="font-semibold text-zinc-600 dark:text-zinc-300">{{ $rangeFrom->translatedFormat('j F Y') }} – {{ $rangeTo->translatedFormat('j F Y') }}</span>
        <flux:spacer />
        @foreach (\App\Enums\WordProgress::cases() as $legend)
            <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 font-semibold ring-1 ring-black/5 {{ $legend->cellClasses() }}"><x-tourdle.pixel-icon :name="$legend->icon()" /> {{ $legend->label() }}</span>
        @endforeach
    </div>

    <div class="overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-zinc-200/80 dark:bg-zinc-900 dark:ring-zinc-800">
        @if ($this->words->isEmpty())
            <p class="p-10 text-center text-sm text-zinc-500">Bu tarihlerde yayınlanmış kelime yok.</p>
        @elseif ($this->students->isEmpty())
            <p class="p-10 text-center text-sm text-zinc-500">Aramana uygun öğrenci yok.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm" data-word-tracking-table>
                    <thead>
                        <tr class="border-b border-zinc-100 dark:border-zinc-800">
                            <th class="sticky left-0 z-10 bg-white px-4 py-3 text-start font-semibold text-zinc-700 dark:bg-zinc-900 dark:text-zinc-200">Öğrenci</th>
                            <th class="px-2 py-3 text-center font-semibold text-emerald-700 dark:text-emerald-300" title="Yaptığı kelime sayısı">Yaptı</th>
                            <th class="px-2 py-3 text-center font-semibold text-zinc-500" title="Atladığı kelime sayısı">Atladı</th>
                            @foreach ($this->words as $word)
                                <th wire:key="head-{{ $word->id }}" class="px-1 py-2 text-center align-bottom">
                                    <div class="text-[10px] font-medium uppercase text-zinc-400">{{ $word->publish_date->translatedFormat('D') }}</div>
                                    <div class="font-bold text-zinc-800 dark:text-zinc-100">{{ $word->publish_date->format('j.m') }}</div>
                                    <div class="mt-0.5 font-mono text-[10px] font-semibold tracking-wider text-zinc-500">{{ $word->word }}</div>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($this->students as $student)
                            @php
                                $studentProgress = collect($progress[$student->id] ?? []);
                            @endphp
                            <tr wire:key="student-{{ $student->id }}" class="group border-b border-zinc-50 last:border-0 hover:bg-zinc-50 dark:border-zinc-800/60 dark:hover:bg-zinc-800/40">
                                <td class="sticky left-0 z-10 bg-white px-4 py-2 group-hover:bg-zinc-50 dark:bg-zinc-900 dark:group-hover:bg-zinc-800">
                                    <a href="{{ route('teacher.students.show', ['user' => $student, 'from' => $rangeFrom->toDateString(), 'to' => $rangeTo->toDateString()]) }}" wire:navigate class="block min-w-40">
                                        <div class="truncate font-semibold text-zinc-900 hover:underline dark:text-white">{{ $student->name_surname }}</div>
                                        <div class="font-mono text-xs text-zinc-500">{{ $student->student_no }}</div>
                                    </a>
                                </td>
                                <td class="px-2 py-2 text-center font-bold tabular-nums text-emerald-700 dark:text-emerald-300">{{ $studentProgress->filter(fn ($value) => $value->isDone())->count() }}</td>
                                <td class="px-2 py-2 text-center font-bold tabular-nums text-zinc-500">{{ $studentProgress->filter(fn ($value) => $value === \App\Enums\WordProgress::Skipped)->count() }}</td>
                                @foreach ($this->words as $word)
                                    @php $cell = $progress[$student->id][$word->id]; @endphp
                                    <td wire:key="cell-{{ $student->id }}-{{ $word->id }}" class="px-1 py-1.5 text-center">
                                        <span class="inline-flex size-8 items-center justify-center rounded-lg {{ $cell->cellClasses() }}" title="{{ $word->word }} · {{ $word->publish_date->translatedFormat('j F') }} · {{ $cell->label() }}" data-progress="{{ $cell->value }}">
                                            <x-tourdle.pixel-icon :name="$cell->icon()" :inline="false" :size="16" />
                                        </span>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="border-t border-zinc-100 bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-800/40">
                            <td class="sticky left-0 z-10 bg-zinc-50 px-4 py-2 text-xs font-semibold text-zinc-500 dark:bg-zinc-800" colspan="3">Yapan öğrenci (tüm sınıf)</td>
                            @foreach ($this->words as $word)
                                <td class="px-1 py-2 text-center text-xs font-bold tabular-nums text-zinc-700 dark:text-zinc-200">{{ $this->doneByWord[$word->id] }}</td>
                            @endforeach
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="px-4 pb-4">
                {{ $this->students->links() }}
            </div>
        @endif
    </div>
</div>
