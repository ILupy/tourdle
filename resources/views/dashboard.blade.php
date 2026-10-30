<x-layouts::app :title="__('Tourdle')">
    <div class="flex h-full w-full flex-1 flex-col gap-4 rounded-xl">
        {{-- Liderlik Tablosu (Drawer) --}}
        <livewire:leaderboard />

        {{-- Günlük Hediye Kutusu --}}
        <livewire:gift-box-card />

        {{-- Oyun Alanı --}}
        <livewire:tourdle-game />

        {{-- Test Araçları (sadece test aşaması, TOURDLE_TEST_TOOLS ile kapatılır) --}}
        @if (\App\Livewire\TestTools::isAvailableFor(auth()->user()))
            <livewire:test-tools />
        @endif
    </div>
</x-layouts::app>
