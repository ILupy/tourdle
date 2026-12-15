@php
    [$rangeFrom, $rangeTo] = $this->dateRange();
    $severityStyles = [
        'info' => ['Bilgi', 'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300'],
        'warning' => ['Dikkat', 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300'],
        'danger' => ['Kritik', 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-300'],
    ];
@endphp

<div class="mx-auto w-full max-w-6xl space-y-6">
    <x-tourdle.page-header icon="clipboard" title="Log" subtitle="Eklenen ve silinen kelimeler, yeni hesaplar, rol değişiklikleri ve oyunun akışını etkileyebilecek her şey. Kayıtlar {{ \App\Models\ActivityLog::KEEP_FOR_DAYS }} gün saklanır.">
        <x-slot:actions>
            <a href="{{ route('admin') }}" wire:navigate class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-4 py-2.5 text-sm font-semibold text-white ring-1 ring-white/20 transition hover:bg-white/20">← Admin Paneli</a>
        </x-slot:actions>
    </x-tourdle.page-header>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-tourdle.stat-card icon="clipboard" label="Kayıt" :value="$this->summary['total']" />
        <x-tourdle.stat-card icon="alert" label="Kritik olay" :value="$this->summary['important']" />
        <x-tourdle.stat-card icon="people" label="Yeni hesap" :value="$this->summary['newAccounts']" />
        <x-tourdle.stat-card icon="calendar" label="Kelime değişikliği" :value="$this->summary['wordChanges']" />
    </div>

    {{-- Filtreler --}}
    <div class="flex flex-wrap items-end gap-3">
        <div class="w-full sm:w-auto sm:min-w-56 sm:flex-1">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Kelime, isim, numara..." clearable />
        </div>
        <div class="min-w-0 flex-1 sm:w-48 sm:flex-none">
            <flux:select wire:model.live="category">
                <flux:select.option value="">Tüm olaylar</flux:select.option>
                @foreach (\App\Enums\ActivityEvent::categories() as $categoryKey => $categoryLabel)
                    <flux:select.option :value="$categoryKey">{{ $categoryLabel }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
        <flux:input type="date" label="Başlangıç" wire:model.live="from" :max="today()->toDateString()" />
        <flux:input type="date" label="Bitiş" wire:model.live="to" :max="today()->toDateString()" />
        <div class="pb-2">
            <flux:switch wire:model.live="onlyImportant" label="Sadece dikkat ve kritik" align="left" />
        </div>
    </div>

    <div class="overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-zinc-200/80 dark:bg-zinc-900 dark:ring-zinc-800">
        <div class="border-b border-zinc-100 px-5 py-3 text-xs text-zinc-500 dark:border-zinc-800">{{ $rangeFrom->translatedFormat('j F Y') }} – {{ $rangeTo->translatedFormat('j F Y') }}</div>

        @if ($this->logs->isEmpty())
            <div class="p-10 text-center text-sm text-zinc-500">
                Bu filtrelere uygun kayıt yok.
                <button type="button" wire:click="clearFilters" class="font-semibold text-[#003366] underline dark:text-[#FFCC00]">Filtreleri temizle</button>
            </div>
        @else
            <div class="divide-y divide-zinc-100 dark:divide-zinc-800">
                @foreach ($this->logs as $log)
                    @php [$severityLabel, $severityClasses] = $severityStyles[$log->event->severity()]; @endphp
                    <div wire:key="log-{{ $log->id }}" class="flex flex-wrap items-start gap-x-4 gap-y-1 px-5 py-3" data-log-event="{{ $log->event->value }}">
                        <div class="w-28 shrink-0 text-xs text-zinc-500">
                            <div class="font-semibold text-zinc-700 dark:text-zinc-300">{{ $log->created_at->translatedFormat('j M Y') }}</div>
                            <div>{{ $log->created_at->format('H:i:s') }}</div>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $severityClasses }}">{{ $severityLabel }}</span>
                                <span class="text-xs font-semibold text-zinc-700 dark:text-zinc-200">{{ $log->event->label() }}</span>
                                <span class="text-[11px] text-zinc-400">· {{ \App\Enums\ActivityEvent::categories()[$log->event->category()] }}</span>
                            </div>
                            <p class="mt-0.5 text-sm text-zinc-800 dark:text-zinc-100">{{ $log->description }}</p>
                        </div>
                        <div class="shrink-0 text-end text-xs text-zinc-500">
                            <div class="font-semibold text-zinc-700 dark:text-zinc-300">{{ $log->actorName() }}</div>
                            @if ($log->ip_address)
                                <div class="font-mono">{{ $log->ip_address }}</div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="px-5 pb-4">
                {{ $this->logs->links() }}
            </div>
        @endif
    </div>
</div>
