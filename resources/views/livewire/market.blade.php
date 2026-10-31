<div class="mx-auto w-full max-w-6xl space-y-6">
    @php
        $user = auth()->user();
    @endphp

    <x-tourdle.page-header icon="bag" title="Market" subtitle="Topladığın Shells ile karakter al, liderlik tablosunda göster!">
        <x-slot:footer>
            <div class="flex flex-wrap items-center gap-4">
                <div class="flex items-center gap-4 rounded-2xl bg-white/10 px-4 py-3 ring-1 ring-white/15">
                    <div class="rounded-xl bg-gradient-to-b {{ $user->character()->backgroundClasses() }} p-1.5">
                        <x-tourdle.pixel-avatar :character="$user->character()" :size="64" />
                    </div>
                    <div>
                        <div class="text-[11px] uppercase tracking-widest text-blue-100/70">Karakterin</div>
                        <div class="text-lg font-black">{{ $user->character()->label() }}</div>
                    </div>
                </div>
                <div class="rounded-2xl bg-white/10 px-5 py-3 ring-1 ring-white/15">
                    <div class="text-[11px] uppercase tracking-widest text-blue-100/70">Bakiyen</div>
                    <div class="text-2xl font-black tabular-nums"><x-tourdle.pixel-icon name="shell" :size="32" /> {{ $user->total_shells }}</div>
                </div>
                <div class="rounded-2xl bg-white/10 px-5 py-3 ring-1 ring-white/15">
                    <div class="text-[11px] uppercase tracking-widest text-blue-100/70">Puanın</div>
                    <div class="text-2xl font-black tabular-nums"><x-tourdle.pixel-icon name="star" :size="32" /> {{ $user->total_points }}</div>
                </div>
            </div>
        </x-slot:footer>
    </x-tourdle.page-header>

    <p class="rounded-2xl bg-zinc-50 px-4 py-3 text-sm text-zinc-600 dark:bg-zinc-900 dark:text-zinc-300">
        <x-tourdle.pixel-icon name="bulb" /> <strong>Shells</strong> harcanabilir para birimin; <strong>Puan</strong> ise sıralaman. Karakter almak puanını düşürmez, istediğin gibi harca!
    </p>

    @error('character')
        <flux:callout variant="danger" icon="exclamation-triangle" :heading="$message" />
    @enderror

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach (\App\Enums\Character::cases() as $character)
            @php
                $isOwned = isset($this->ownedCharacters[$character->value]);
                $isWorn = $user->character() === $character;
                $canAfford = $user->total_shells >= $character->price();
            @endphp

            <div wire:key="character-{{ $character->value }}" @class([
                'group flex flex-col overflow-hidden rounded-3xl bg-white shadow-sm ring-1 transition duration-200 hover:-translate-y-1 hover:shadow-xl dark:bg-zinc-900',
                'ring-2 ring-[#FFCC00]' => $isWorn,
                'ring-zinc-200/80 dark:ring-zinc-800' => ! $isWorn,
            ])>
                <div class="relative flex items-center justify-center bg-gradient-to-b {{ $character->backgroundClasses() }} py-6">
                    <span class="absolute left-3 top-3 rounded-full px-2 py-0.5 text-[10px] font-bold {{ $character->rarityClasses() }}">{{ $character->rarity() }}</span>
                    @if ($isWorn)
                        <span class="absolute right-3 top-3 rounded-full bg-[#003366] px-2 py-0.5 text-[10px] font-bold text-white"><x-tourdle.pixel-icon name="check" /> Kuşanıldı</span>
                    @endif
                    <x-tourdle.pixel-avatar :character="$character" size="96" @class(['drop-shadow-md transition duration-300 group-hover:scale-110', 'grayscale opacity-60' => ! $isOwned && ! $canAfford]) />
                </div>

                <div class="flex flex-1 flex-col p-4">
                    <h3 class="text-lg font-black text-zinc-900 dark:text-white">{{ $character->label() }}</h3>
                    <p class="mt-1 flex-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $character->description() }}</p>

                    <div class="mt-4">
                        @if ($isWorn)
                            <div class="rounded-xl bg-zinc-100 py-2.5 text-center text-sm font-semibold text-zinc-500 dark:bg-zinc-800">Şu an bu karakterdesin</div>
                        @elseif ($isOwned)
                            <button type="button" wire:click="wear('{{ $character->value }}')" class="w-full rounded-xl bg-[#003366] py-2.5 text-sm font-bold text-white transition hover:bg-[#0a4a8a] dark:bg-[#FFCC00] dark:text-[#002447]">Kuşan</button>
                        @else
                            <button
                                type="button"
                                wire:click="buy('{{ $character->value }}')"
                                wire:confirm="{{ $character->label() }} için {{ $character->price() }} Shells harcansın mı?"
                                @disabled(! $canAfford)
                                @class([
                                    'flex w-full items-center justify-center gap-1.5 rounded-xl py-2.5 text-sm font-bold transition',
                                    'bg-[#FFCC00] text-[#002447] hover:bg-yellow-300' => $canAfford,
                                    'cursor-not-allowed bg-zinc-100 text-zinc-400 dark:bg-zinc-800 dark:text-zinc-500' => ! $canAfford,
                                ])
                            >
                                <x-tourdle.pixel-icon name="shell" /> {{ $character->price() }}
                                <span class="font-semibold">{{ $canAfford ? '· Satın al' : '· '.($character->price() - $user->total_shells).' eksik' }}</span>
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
