<div class="flex flex-col gap-8">
    <div>
        <h1 class="text-3xl font-black tracking-tight text-zinc-900 dark:text-white">Yeni şifre belirle <x-tourdle.pixel-icon name="lock" /></h1>
        <p class="mt-2 text-sm text-zinc-500 dark:text-zinc-400">Öğretmeninden aldığın 6 haneli kodu ve yeni şifreni yaz.</p>
    </div>

    <form wire:submit="resetPassword" class="flex flex-col gap-5">
        <flux:input wire:model="studentNo" :label="__('Öğrenci Numarası')" placeholder="202401001" inputmode="numeric" autocomplete="username" required />

        <flux:input
            wire:model="code"
            :label="__('6 Haneli Kod')"
            placeholder="••••••"
            inputmode="numeric"
            autocomplete="one-time-code"
            maxlength="7"
            input:class="text-center text-2xl font-black tracking-[0.5em]"
            required
            :autofocus="filled($studentNo)"
        />

        <flux:input wire:model="password" type="password" :label="__('Yeni Şifre')" placeholder="••••••••" autocomplete="new-password" required viewable />
        <flux:input wire:model="password_confirmation" type="password" :label="__('Yeni Şifre Tekrar')" placeholder="••••••••" autocomplete="new-password" required viewable />

        <button type="submit" class="w-full rounded-xl bg-[#003366] py-3.5 text-base font-bold text-white shadow-lg shadow-blue-900/20 transition hover:-translate-y-0.5 hover:bg-[#0a4a8a] dark:bg-[#FFCC00] dark:text-[#002447] dark:hover:bg-yellow-300" wire:loading.attr="disabled">
            Şifremi Yenile
        </button>
    </form>

    <p class="text-center text-sm text-zinc-500 dark:text-zinc-400">
        Kodun yok mu?
        <a href="{{ route('password.request') }}" wire:navigate class="inline-block py-3 -my-3 px-1 -mx-1 font-bold text-[#003366] hover:underline dark:text-[#FFCC00]">Talep gönder</a>
    </p>
</div>
