<div class="grid gap-6 lg:grid-cols-5">
    <div class="space-y-6 lg:col-span-3">
        {{-- Oluşturulan kod (bir kez gösterilir) --}}
        @if ($issuedCode)
            <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#002447] to-[#0b4f8a] p-6 text-white shadow-xl">
                <button type="button" wire:click="closeIssuedCode" class="absolute right-4 top-4 rounded-full bg-white/10 px-2.5 py-1 text-xs hover:bg-white/20" aria-label="Kapat"><x-tourdle.pixel-icon name="close" :inline="false" :size="16" /></button>
                <div class="text-xs font-semibold uppercase tracking-[0.2em] text-blue-100/70">Tek kullanımlık kod</div>
                <div class="mt-1 text-sm text-blue-100">{{ $issuedCode['name'] }} · {{ $issuedCode['studentNo'] }}</div>
                <div class="mt-4 font-mono text-5xl font-black tracking-[0.3em] text-[#FFCC00]">{{ $issuedCode['code'] }}</div>
                <p class="mt-4 text-sm text-blue-100/80">
                    Bu kodu öğrenciye ilet. Kod <strong class="text-white">{{ $issuedCode['expiresAt'] }}</strong> tarihine kadar geçerli ve tek kullanımlık.
                    Kod bir daha gösterilmeyecek; kaybolursa yenisini oluşturabilirsin.
                </p>
            </div>
        @endif

        {{-- Bekleyen talepler --}}
        <div class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-zinc-200/80 dark:bg-zinc-900 dark:ring-zinc-800">
            <div class="mb-4 flex items-center justify-between gap-2">
                <div>
                    <h2 class="font-bold text-zinc-900 dark:text-white"><x-tourdle.pixel-icon name="key" /> Bekleyen talepler</h2>
                    <p class="text-xs text-zinc-500">Öğrencinin kim olduğundan emin olduktan sonra kod oluştur.</p>
                </div>
                @if ($this->pendingRequests->isNotEmpty())
                    <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-bold text-amber-700 dark:bg-amber-950 dark:text-amber-300">{{ $this->pendingRequests->count() }}</span>
                @endif
            </div>

            <div class="space-y-2">
                @forelse ($this->pendingRequests as $request)
                    <div wire:key="request-{{ $request->id }}" class="flex flex-wrap items-center gap-3 rounded-2xl bg-zinc-50 px-4 py-3 dark:bg-zinc-800/60">
                        <flux:avatar size="sm" :name="$request->user->name_surname" :initials="$request->user->initials()" />
                        <div class="min-w-0 flex-1">
                            <div class="truncate text-sm font-semibold text-zinc-900 dark:text-white">{{ $request->user->name_surname }}</div>
                            <div class="truncate text-xs text-zinc-500">{{ $request->user->student_no }} · {{ $request->user->department?->value ?? 'Bölüm yok' }} · {{ $request->created_at->diffForHumans() }}</div>
                        </div>
                        <div class="flex gap-2">
                            <flux:button size="sm" variant="ghost" wire:click="dismiss({{ $request->id }})" wire:confirm="Talep reddedilsin mi?">Reddet</flux:button>
                            <flux:button size="sm" variant="primary" icon="key" wire:click="issueForRequest({{ $request->id }})">Kod oluştur</flux:button>
                        </div>
                    </div>
                @empty
                    <p class="rounded-2xl bg-zinc-50 p-6 text-center text-sm text-zinc-500 dark:bg-zinc-800/60">Bekleyen talep yok <x-tourdle.pixel-icon name="party" /></p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="space-y-6 lg:col-span-2">
        {{-- Talep olmadan kod --}}
        <div class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-zinc-200/80 dark:bg-zinc-900 dark:ring-zinc-800">
            <h2 class="font-bold text-zinc-900 dark:text-white">Talep olmadan kod oluştur</h2>
            <p class="mb-4 text-xs text-zinc-500">Öğrenci yanındaysa numarasını yazman yeterli.</p>
            <form wire:submit="issueForStudentNo" class="flex items-start gap-2">
                <div class="flex-1">
                    <flux:input wire:model="studentNo" placeholder="Öğrenci numarası" inputmode="numeric" />
                    <flux:error name="studentNo" />
                </div>
                <flux:button type="submit" variant="primary" icon="key">Oluştur</flux:button>
            </form>
        </div>

        {{-- Son kodlar --}}
        <div class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-zinc-200/80 dark:bg-zinc-900 dark:ring-zinc-800">
            <h2 class="font-bold text-zinc-900 dark:text-white">Son oluşturulan kodlar</h2>
            <p class="mb-3 text-xs text-zinc-500">Son {{ \App\Models\PasswordResetCode::KEEP_FOR_HOURS }} saat. Kodu görmek için <x-tourdle.pixel-icon name="eye" /> simgesine tıkla; kodlar {{ \App\Models\PasswordResetCode::KEEP_FOR_HOURS }} saat sonra tamamen silinir.</p>
            <div class="space-y-2">
                @forelse ($this->recentCodes as $recentCode)
                    @php
                        [$label, $classes] = match (true) {
                            $recentCode->wasUsedByStudent() => ['Kullanıldı', 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300'],
                            $recentCode->used_at !== null => ['Kapandı', 'bg-zinc-100 text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400'],
                            $recentCode->failed_attempts >= \App\Models\PasswordResetCode::MAX_FAILED_ATTEMPTS => ['Kilitlendi', 'bg-red-100 text-red-700 dark:bg-red-950 dark:text-red-300'],
                            $recentCode->expires_at->isPast() => ['Süresi doldu', 'bg-zinc-100 text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400'],
                            default => ['Bekliyor', 'bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300'],
                        };
                    @endphp
                    <div wire:key="code-{{ $recentCode->id }}" class="flex items-center gap-2 rounded-xl px-2 py-2 text-sm hover:bg-zinc-50 dark:hover:bg-zinc-800/60">
                        <div class="min-w-0 flex-1">
                            <div class="truncate font-medium text-zinc-800 dark:text-zinc-200">{{ $recentCode->user->name_surname }}</div>
                            <div class="truncate text-xs text-zinc-400">{{ $recentCode->user->student_no }} · {{ $recentCode->issued_at->diffForHumans() }} · {{ $recentCode->issuer?->name_surname ?? '—' }}</div>
                        </div>

                        <button
                            type="button"
                            wire:click="toggleCode({{ $recentCode->id }})"
                            class="flex shrink-0 items-center gap-1.5 rounded-lg bg-zinc-100 px-2 py-1 font-mono text-sm font-bold tracking-widest text-zinc-700 transition hover:bg-zinc-200 dark:bg-zinc-800 dark:text-zinc-200 dark:hover:bg-zinc-700"
                            title="{{ isset($revealedCodes[$recentCode->id]) ? 'Kodu gizle' : 'Kodu göster' }}"
                            aria-label="{{ isset($revealedCodes[$recentCode->id]) ? 'Kodu gizle' : 'Kodu göster' }}"
                        >
                            <span>{{ filled($revealedCodes[$recentCode->id] ?? null) ? $revealedCodes[$recentCode->id] : '••••••' }}</span>
                            <x-tourdle.pixel-icon :name="isset($revealedCodes[$recentCode->id]) ? 'eye-off' : 'eye'" :inline="false" :size="16" />
                        </button>

                        <span class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $classes }}">{{ $label }}</span>
                    </div>

                    @if (($revealedCodes[$recentCode->id] ?? null) === '')
                        <div wire:key="code-missing-{{ $recentCode->id }}" class="-mt-1 mb-1 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-amber-50 px-3 py-2 text-xs text-amber-800 dark:bg-amber-950/50 dark:text-amber-200">
                            <span>Bu kod, kodları saklama özelliği eklenmeden önce oluşturulduğu için gösterilemiyor.</span>
                            <flux:button size="xs" variant="primary" icon="key" wire:click="reissue({{ $recentCode->id }})">Yeni kod oluştur</flux:button>
                        </div>
                    @endif
                @empty
                    <p class="text-sm text-zinc-500">Henüz kod oluşturulmadı.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
