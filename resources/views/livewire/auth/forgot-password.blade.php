<div class="flex flex-col gap-8">
    @if ($submitted)
        <div class="text-center">
            <div class="mx-auto flex size-16 items-center justify-center rounded-2xl bg-blue-100 text-3xl dark:bg-blue-950"><x-tourdle.pixel-icon name="mail" /></div>
            <h1 class="mt-5 text-2xl font-black tracking-tight text-zinc-900 dark:text-white">Talebin alındı!</h1>
            <p class="mt-3 text-sm leading-relaxed text-zinc-500 dark:text-zinc-400">
                Bilgilerin doğruysa talebin öğretmenlerine iletildi. Öğretmenin sana <strong class="text-zinc-700 dark:text-zinc-200">6 haneli bir kod</strong> verecek.
                Kodu aldığında aşağıdaki butonla yeni şifreni belirle.
            </p>
        </div>

        <a href="{{ route('password.code', ['student_no' => $studentNo]) }}" wire:navigate class="w-full rounded-xl bg-[#003366] py-3.5 text-center text-base font-bold text-white shadow-lg shadow-blue-900/20 transition hover:-translate-y-0.5 hover:bg-[#0a4a8a] dark:bg-[#FFCC00] dark:text-[#002447] dark:hover:bg-yellow-300">
            Kodum var, şifremi yenile
        </a>
    @else
        <div>
            <h1 class="text-3xl font-black tracking-tight text-zinc-900 dark:text-white">Şifreni mi unuttun? <x-tourdle.pixel-icon name="key" /></h1>
            <p class="mt-2 text-sm text-zinc-500 dark:text-zinc-400">Sorun değil! Bilgilerini yaz, öğretmenin sana tek kullanımlık bir kod versin.</p>
        </div>

        <ol class="space-y-2 rounded-2xl bg-zinc-50 p-4 text-sm text-zinc-600 dark:bg-zinc-900 dark:text-zinc-300">
            <li class="flex gap-2"><span class="font-black text-[#003366] dark:text-[#FFCC00]">1.</span> Öğrenci numaranı ve adını yazıp talep gönder.</li>
            <li class="flex gap-2"><span class="font-black text-[#003366] dark:text-[#FFCC00]">2.</span> Öğretmenin sana 6 haneli bir kod verir.</li>
            <li class="flex gap-2"><span class="font-black text-[#003366] dark:text-[#FFCC00]">3.</span> Kodla yeni şifreni belirle.</li>
        </ol>

        <form wire:submit="submit" class="flex flex-col gap-5">
            <flux:input wire:model="studentNo" :label="__('Öğrenci Numarası')" placeholder="202401001" inputmode="numeric" autocomplete="username" required autofocus />
            <flux:input wire:model="nameSurname" :label="__('Ad Soyad')" placeholder="Kayıt olurken yazdığın gibi" autocomplete="name" required />

            <button type="submit" class="w-full rounded-xl bg-[#003366] py-3.5 text-base font-bold text-white shadow-lg shadow-blue-900/20 transition hover:-translate-y-0.5 hover:bg-[#0a4a8a] dark:bg-[#FFCC00] dark:text-[#002447] dark:hover:bg-yellow-300" wire:loading.attr="disabled">
                Talep Gönder
            </button>
        </form>

        <a href="{{ route('password.code') }}" wire:navigate class="py-2 text-center text-sm font-semibold text-[#003366] hover:underline dark:text-[#FFCC00]">Kodum zaten var →</a>

        <details class="group rounded-2xl bg-zinc-50 px-4 py-3 dark:bg-zinc-900">
            <summary class="cursor-pointer list-none text-sm font-semibold text-zinc-700 dark:text-zinc-200"><x-tourdle.pixel-icon name="mail" /> Öğretmenine ulaşamıyor musun? Bize e-posta at</summary>
            <x-tourdle.contact-panel heading="Şifre sıfırlama için yaz" topic="password" class="mt-3 bg-transparent! p-0! shadow-none! ring-0!" />
        </details>
    @endif

    <p class="text-center text-sm text-zinc-500 dark:text-zinc-400">
        Şifreni hatırladın mı?
        <a href="{{ route('login') }}" class="inline-block py-3 -my-3 px-1 -mx-1 font-bold text-[#003366] hover:underline dark:text-[#FFCC00]">Giriş Yap</a>
    </p>
</div>
