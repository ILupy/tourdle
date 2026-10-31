<x-layouts::auth :title="__('Giriş Yap')">
    <div class="flex flex-col gap-8">
        <div>
            <h1 class="text-3xl font-black tracking-tight text-zinc-900 dark:text-white">Tekrar hoş geldin! <x-tourdle.pixel-icon name="wave" /></h1>
            <p class="mt-2 text-sm text-zinc-500 dark:text-zinc-400">Öğrenci numaranla giriş yap, bugünün kelimesi seni bekliyor.</p>
        </div>

        @if (session('status'))
            <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200"><x-tourdle.pixel-icon name="check" /> {{ session('status') }}</div>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-5">
            @csrf

            <flux:input
                name="student_no"
                :label="__('Öğrenci Numarası')"
                :value="old('student_no')"
                placeholder="202401001"
                inputmode="numeric"
                autocomplete="username"
                required
                autofocus
            />

            <flux:input
                name="password"
                type="password"
                :label="__('Şifre')"
                placeholder="••••••••"
                autocomplete="current-password"
                required
                viewable
            />

            <div class="flex items-center justify-between gap-2">
                <flux:checkbox name="remember" :label="__('Beni hatırla')" />
                <a href="{{ route('password.request') }}" wire:navigate class="inline-block py-3 -my-3 px-1 -mx-1 text-sm font-semibold text-[#003366] hover:underline dark:text-[#FFCC00]">Şifremi unuttum</a>
            </div>

            <button type="submit" class="mt-1 w-full rounded-xl bg-[#003366] py-3.5 text-base font-bold text-white shadow-lg shadow-blue-900/20 transition hover:-translate-y-0.5 hover:bg-[#0a4a8a] dark:bg-[#FFCC00] dark:text-[#002447] dark:hover:bg-yellow-300">
                Maceraya Atıl! <x-tourdle.pixel-icon name="tordi" />
            </button>
        </form>

        <p class="text-center text-sm text-zinc-500 dark:text-zinc-400">
            Henüz kaydolmadın mı?
            <a href="{{ route('register') }}" class="inline-block py-3 -my-3 px-1 -mx-1 font-bold text-[#003366] hover:underline dark:text-[#FFCC00]">Kayıt Ol</a>
        </p>
    </div>
</x-layouts::auth>
