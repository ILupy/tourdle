<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading class="sr-only">{{ __('Appearance settings') }}</flux:heading>

    <x-settings.layout :heading="__('Appearance')" :subheading=" __('Update the appearance settings for your account')">
        <flux:radio.group x-data variant="segmented" x-model="$flux.appearance">
            <flux:radio value="light" icon="sun">{{ __('Light') }}</flux:radio>
            <flux:radio value="dark" icon="moon">{{ __('Dark') }}</flux:radio>
            <flux:radio value="system" icon="computer-desktop">{{ __('System') }}</flux:radio>
        </flux:radio.group>

        {{-- Renk körü modu: bu cihazda saklanır --}}
        <div
            class="mt-8 rounded-2xl bg-zinc-50 p-4 ring-1 ring-zinc-200/80 dark:bg-zinc-800/60 dark:ring-zinc-700"
            x-data="{ colorblind: document.documentElement.classList.contains('colorblind') }"
            x-init="$watch('colorblind', (enabled) => window.tourdleSetColorblind(enabled))"
            data-colorblind-setting
        >
            <div class="flex items-start justify-between gap-4">
                <div>
                    <div id="colorblind-label" class="text-sm font-semibold text-zinc-800 dark:text-white">Renk körü modu</div>
                    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Yeşil ve sarı yerine turuncu ve mavi kullanılır. Bu cihazda saklanır.</p>
                </div>
                <button
                    type="button"
                    role="switch"
                    aria-labelledby="colorblind-label"
                    x-bind:aria-checked="colorblind.toString()"
                    x-on:click="colorblind = ! colorblind"
                    class="relative inline-flex h-7 w-12 shrink-0 items-center rounded-full bg-zinc-300 transition-colors dark:bg-zinc-600"
                    x-bind:class="colorblind && 'bg-[#003366]! dark:bg-[#FFCC00]!'"
                >
                    <span class="inline-block size-5 rounded-full bg-white shadow transition-transform" x-bind:class="colorblind ? 'translate-x-6' : 'translate-x-1'"></span>
                </button>
            </div>

            <div class="mt-4 flex gap-1.5" aria-hidden="true">
                @foreach ([['T', 'correct', 'bg-emerald-500 border-emerald-600'], ['O', 'present', 'bg-amber-500 border-amber-600'], ['U', 'absent', 'bg-zinc-400 border-zinc-500 dark:bg-zinc-600 dark:border-zinc-700'], ['R', 'correct', 'bg-emerald-500 border-emerald-600']] as [$letter, $tile, $classes])
                    <div class="flex size-10 items-center justify-center rounded-lg border-b-4 text-lg font-black text-white {{ $classes }}" data-tile="{{ $tile }}">{{ $letter }}</div>
                @endforeach
            </div>
        </div>
    </x-settings.layout>
</section>
