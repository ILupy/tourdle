<x-layouts::auth :title="__('Kayıt Ol')">
    <div class="flex flex-col gap-8">
        <div>
            <h1 class="text-3xl font-black tracking-tight text-zinc-900 dark:text-white">Yolculuğa başla! <x-tourdle.pixel-icon name="suitcase" /></h1>
            <p class="mt-2 text-sm text-zinc-500 dark:text-zinc-400">Kayıt ol ve <x-tourdle.pixel-icon name="shell" /> Shells toplamaya başla.</p>
        </div>

        <form method="POST" action="{{ route('register.store') }}" class="flex flex-col gap-5">
            @csrf

            {{-- Bal tuzağı: insanlar görmez, form dolduran botlar doldurur. --}}
            <div class="absolute -left-[9999px] h-0 w-0 overflow-hidden" aria-hidden="true">
                <label for="website">Web siteniz</label>
                <input type="text" id="website" name="{{ \App\Actions\Fortify\CreateNewUser::HONEYPOT_FIELD }}" tabindex="-1" autocomplete="off">
            </div>

            <flux:input name="name_surname" :label="__('Ad Soyad')" :value="old('name_surname')" placeholder="Ahmet Yılmaz" autocomplete="name" required autofocus />

            <flux:input name="student_no" :label="__('Öğrenci Numarası')" :value="old('student_no')" description="9 haneli ÇOMÜ öğrenci numaran" placeholder="251205001" inputmode="numeric" maxlength="9" pattern="[0-9]{9}" title="9 haneli öğrenci numaran" autocomplete="username" required />

            <flux:select name="department" :label="__('Bölümün ve Sınıfın')" placeholder="Seç..." required>
                @foreach (\App\Enums\Department::cases() as $department)
                    <flux:select.option :value="$department->value" :selected="old('department') === $department->value">{{ $department->value }}</flux:select.option>
                @endforeach
            </flux:select>

            <div class="grid gap-5 sm:grid-cols-2">
                <flux:input name="password" type="password" :label="__('Şifre')" placeholder="••••••••" autocomplete="new-password" required viewable />
                <flux:input name="password_confirmation" type="password" :label="__('Şifre Tekrar')" placeholder="••••••••" autocomplete="new-password" required viewable />
            </div>

            <button type="submit" class="mt-1 w-full rounded-xl bg-[#003366] py-3.5 text-base font-bold text-white shadow-lg shadow-blue-900/20 transition hover:-translate-y-0.5 hover:bg-[#0a4a8a] dark:bg-[#FFCC00] dark:text-[#002447] dark:hover:bg-yellow-300">
                Hesabımı Oluştur
            </button>
        </form>

        <p class="text-center text-sm text-zinc-500 dark:text-zinc-400">
            Zaten hesabın var mı?
            <a href="{{ route('login') }}" class="inline-block py-3 -my-3 px-1 -mx-1 font-bold text-[#003366] hover:underline dark:text-[#FFCC00]">Giriş Yap</a>
        </p>
    </div>
</x-layouts::auth>
