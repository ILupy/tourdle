@props(['heading' => 'Bize yaz', 'topic' => 'question'])

@php
    $email = config('tourdle.contact_email');
    $user = auth()->user();
    $topics = [
        'password' => ['icon' => 'key', 'label' => 'Şifre sıfırlama', 'subject' => 'Şifre sıfırlama talebi', 'message' => 'Şifremi unuttum, hesabıma girebilmem için bir sıfırlama kodu rica ediyorum.'],
        'question' => ['icon' => 'question', 'label' => 'Soru', 'subject' => 'Soru', 'message' => ''],
        'idea' => ['icon' => 'bulb', 'label' => 'Öneri', 'subject' => 'Öneri', 'message' => ''],
        'bug' => ['icon' => 'bug', 'label' => 'Hata bildirimi', 'subject' => 'Hata bildirimi', 'message' => "Hangi sayfada, ne yaparken oldu?\n\nNe olmasını bekliyordum?\n\nNe oldu?"],
    ];
@endphp

<div
    {{ $attributes->class('relative overflow-hidden rounded-3xl bg-white p-5 shadow-sm ring-1 ring-zinc-200/80 sm:p-6 dark:bg-zinc-900 dark:ring-zinc-800') }}
    x-data="{
        email: @js($email),
        topics: @js($topics),
        topic: @js($topic),
        name: @js($user?->name_surname ?? ''),
        studentNo: @js($user?->student_no ?? ''),
        message: @js($topics[$topic]['message'] ?? ''),
        copied: false,
        sent: false,
        shaking: false,
        minLength: 10,
        chooseTopic(key) {
            const previousTemplate = this.topics[this.topic].message;

            if (this.message.trim() === '' || this.message === previousTemplate) {
                this.message = this.topics[key].message;
            }

            this.topic = key;
            this.sent = false;
        },
        get isReady() {
            return this.message.trim().length >= this.minLength && this.name.trim() !== '';
        },
        get subject() {
            return `Tourdle · ${this.topics[this.topic].subject}` + (this.studentNo ? ` · ${this.studentNo}` : '');
        },
        get body() {
            return `Merhaba,\n\n${this.message.trim()}\n\nAd Soyad: ${this.name}\nÖğrenci No: ${this.studentNo}\n`;
        },
        get gmailUrl() {
            return 'https://mail.google.com/mail/?view=cm&fs=1&to=' + encodeURIComponent(this.email)
                + '&su=' + encodeURIComponent(this.subject) + '&body=' + encodeURIComponent(this.body);
        },
        get mailtoUrl() {
            return 'mailto:' + this.email + '?subject=' + encodeURIComponent(this.subject) + '&body=' + encodeURIComponent(this.body);
        },
        send(event, url, newTab) {
            event.preventDefault();

            if (! this.isReady) {
                this.shaking = true;
                setTimeout(() => this.shaking = false, 500);

                return;
            }

            newTab ? window.open(url, '_blank', 'noopener') : (window.location.href = url);
            this.sent = true;
        },
        async copyEmail() {
            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(this.email);
                } else {
                    const field = document.createElement('textarea');
                    field.value = this.email;
                    field.style.position = 'fixed';
                    field.style.opacity = '0';
                    document.body.appendChild(field);
                    field.select();
                    document.execCommand('copy');
                    field.remove();
                }

                this.copied = true;
                setTimeout(() => this.copied = false, 2000);
            } catch (error) {
                window.prompt('Adresi kopyala:', this.email);
            }
        },
    }"
    data-contact-email="{{ $email }}"
>
    <div class="pointer-events-none absolute -right-10 -top-12 size-40 rounded-full bg-[#FFCC00]/15 blur-2xl"></div>
    <div class="pointer-events-none absolute -bottom-16 -left-10 size-44 rounded-full bg-blue-400/10 blur-2xl"></div>

    {{-- Başlık --}}
    <div class="relative flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <div class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-[#003366] to-[#1d6fb8] text-2xl shadow-lg shadow-blue-900/20">
                <span class="animate-float"><x-tourdle.pixel-icon name="mail" /></span>
            </div>
            <div>
                <h2 class="text-lg font-black text-zinc-900 dark:text-white">{{ $heading }}</h2>
                <p class="text-sm text-zinc-500 dark:text-zinc-400">Şifre talebi, soru ya da öneri, e-postanı senin için hazırlayalım.</p>
            </div>
        </div>
        <button type="button" x-on:click="copyEmail()" class="group inline-flex items-center gap-1.5 rounded-full bg-zinc-100 px-3 py-1.5 text-xs font-semibold text-zinc-700 transition hover:-translate-y-0.5 hover:bg-zinc-200 dark:bg-zinc-800 dark:text-zinc-200 dark:hover:bg-zinc-700">
            <span x-show="! copied" class="transition group-hover:scale-110"><x-tourdle.pixel-icon name="clipboard" /></span>
            <span x-show="! copied">{{ $email }}</span>
            <span x-show="copied" x-cloak class="animate-pop"><x-tourdle.pixel-icon name="check" /> Adres kopyalandı</span>
        </button>
    </div>

    {{-- Konu --}}
    <div class="relative mt-5">
        <div class="mb-2 text-xs font-semibold uppercase tracking-widest text-zinc-400">1 · Konu seç</div>
        <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
            @foreach ($topics as $key => $item)
                <button
                    type="button"
                    x-on:click="chooseTopic(@js($key))"
                    class="group flex flex-col items-center gap-1 rounded-2xl px-3 py-3 text-sm font-semibold ring-1 transition duration-200 hover:-translate-y-0.5"
                    x-bind:class="topic === @js($key)
                        ? 'bg-[#003366] text-white ring-[#003366] shadow-lg shadow-blue-900/20 dark:bg-[#FFCC00] dark:text-[#002447] dark:ring-[#FFCC00]'
                        : 'bg-white text-zinc-700 ring-zinc-200 hover:ring-zinc-400 dark:bg-zinc-900 dark:text-zinc-200 dark:ring-zinc-700'"
                    x-bind:aria-pressed="topic === @js($key)"
                >
                    <span class="transition duration-200 group-hover:scale-125" x-bind:class="topic === @js($key) && 'animate-pop'"><x-tourdle.pixel-icon :name="$item['icon']" :inline="false" /></span>
                    {{ $item['label'] }}
                </button>
            @endforeach
        </div>
    </div>

    {{-- Bilgiler --}}
    <div class="relative mt-5">
        <div class="mb-2 text-xs font-semibold uppercase tracking-widest text-zinc-400">2 · Mesajını yaz</div>
        <div class="grid gap-3 sm:grid-cols-2">
            <label class="block">
                <span class="mb-1 block text-xs font-semibold text-zinc-500">Ad Soyad</span>
                <input type="text" x-model="name" placeholder="Ahmet Yılmaz" class="w-full rounded-xl border-0 bg-zinc-50 px-3 py-2.5 text-sm text-zinc-900 ring-1 ring-zinc-200 transition focus:bg-white focus:ring-2 focus:ring-[#003366] dark:bg-zinc-800 dark:text-white dark:ring-zinc-700 dark:focus:ring-[#FFCC00]">
            </label>
            <label class="block">
                <span class="mb-1 block text-xs font-semibold text-zinc-500">Öğrenci Numarası</span>
                <input type="text" inputmode="numeric" x-model="studentNo" placeholder="202401001" class="w-full rounded-xl border-0 bg-zinc-50 px-3 py-2.5 text-sm text-zinc-900 ring-1 ring-zinc-200 transition focus:bg-white focus:ring-2 focus:ring-[#003366] dark:bg-zinc-800 dark:text-white dark:ring-zinc-700 dark:focus:ring-[#FFCC00]">
            </label>
        </div>

        <label class="mt-3 block" x-bind:class="shaking && 'animate-shake'">
            <span class="mb-1 flex items-center justify-between text-xs font-semibold text-zinc-500">
                Mesajın
                <span x-show="message.trim().length >= minLength" class="inline-flex items-center gap-1 text-emerald-600"><x-tourdle.pixel-icon name="check" :inline="false" :size="16" /> Hazır</span>
                <span x-show="message.trim().length < minLength" class="text-zinc-400" x-text="`En az ${minLength} karakter`"></span>
            </span>
            <textarea
                x-model="message"
                rows="4"
                placeholder="Sorunu ya da önerini buraya yaz..."
                class="w-full rounded-xl border-0 bg-zinc-50 px-3 py-2.5 text-sm text-zinc-900 ring-1 transition focus:bg-white focus:ring-2 dark:bg-zinc-800 dark:text-white"
                x-bind:class="shaking ? 'ring-red-400 focus:ring-red-400' : 'ring-zinc-200 focus:ring-[#003366] dark:ring-zinc-700 dark:focus:ring-[#FFCC00]'"
            ></textarea>
        </label>
        <p x-show="shaking" x-cloak x-transition class="mt-1 text-xs font-semibold text-red-500">Adını ve en az <span x-text="minLength"></span> karakterlik bir mesaj yazmalısın.</p>

        <div x-show="topic === 'password'" x-cloak x-transition class="mt-3 flex gap-2 rounded-xl bg-amber-50 px-3 py-2.5 text-xs text-amber-800 dark:bg-amber-950/50 dark:text-amber-200">
            <span class="text-base"><x-tourdle.pixel-icon name="key" /></span>
            <span>Kimliğini doğrulayabilmemiz için adını ve öğrenci numaranı mutlaka yaz. Sana 6 haneli bir kod göndereceğiz; kodu <a href="{{ route('password.code') }}" class="font-semibold underline">Yeni şifre</a> sayfasında kullanabilirsin.</span>
        </div>
    </div>

    {{-- Gönder --}}
    <div class="relative mt-5">
        <div class="mb-2 text-xs font-semibold uppercase tracking-widest text-zinc-400">3 · Gönder</div>
        <div class="flex flex-col gap-2 sm:flex-row">
            <a
                href="https://mail.google.com/mail/?view=cm&fs=1&to={{ urlencode($email) }}"
                x-bind:href="gmailUrl"
                x-on:click="send($event, gmailUrl, true)"
                target="_blank"
                rel="noopener"
                class="group inline-flex flex-1 items-center justify-center gap-2 rounded-xl px-4 py-3 text-sm font-bold text-white shadow-lg transition duration-200 hover:-translate-y-0.5"
                x-bind:class="isReady ? 'bg-[#003366] shadow-blue-900/20 hover:bg-[#0a4a8a] dark:bg-[#FFCC00] dark:text-[#002447] dark:hover:bg-yellow-300' : 'bg-zinc-400 shadow-none dark:bg-zinc-700'"
            >
                <span class="text-base transition duration-300 group-hover:-rotate-12 group-hover:scale-125"><x-tourdle.pixel-icon name="mail" /></span> Gmail ile gönder
            </a>
            <a
                href="mailto:{{ $email }}"
                x-bind:href="mailtoUrl"
                x-on:click="send($event, mailtoUrl, false)"
                class="inline-flex items-center justify-center gap-2 rounded-xl px-4 py-3 text-sm font-bold text-zinc-700 ring-1 ring-zinc-200 transition hover:-translate-y-0.5 hover:bg-zinc-50 dark:text-zinc-200 dark:ring-zinc-700 dark:hover:bg-zinc-800"
            >
                <x-tourdle.pixel-icon name="phone" /> E-posta uygulamasıyla aç
            </a>
        </div>

        <div x-show="sent" x-cloak x-transition.opacity.duration.300ms class="mt-3 flex items-center gap-3 rounded-2xl bg-emerald-50 px-4 py-3 text-sm text-emerald-900 dark:bg-emerald-950/50 dark:text-emerald-100">
            <span class="animate-pop text-2xl"><x-tourdle.pixel-icon name="party" /></span>
            <span><strong>E-postan hazırlandı!</strong> Açılan pencerede "Gönder"e basmayı unutma. En kısa sürede dönüş yapacağız.</span>
        </div>
        <p x-show="! sent" class="mt-2 text-center text-[11px] text-zinc-400">Butona basınca e-postan hazır olarak açılır; göndermeden önce kontrol edebilirsin.</p>
    </div>
</div>
