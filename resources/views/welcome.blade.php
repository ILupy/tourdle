<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head', ['title' => 'Günün Turizm Kelimesi'])
    </head>
    <body class="min-h-screen bg-[#001a33] text-white antialiased">
        @php
            $demoRows = [
                [['H', 'absent'], ['O', 'correct'], ['L', 'absent'], ['I', 'present'], ['D', 'absent'], ['A', 'absent'], ['Y', 'absent']],
                [['T', 'correct'], ['O', 'correct'], ['U', 'correct'], ['R', 'correct'], ['I', 'correct'], ['N', 'absent'], ['G', 'absent']],
                [['T', 'correct'], ['O', 'correct'], ['U', 'correct'], ['R', 'correct'], ['I', 'correct'], ['S', 'correct'], ['T', 'correct']],
            ];
            $tileColors = [
                'correct' => 'bg-emerald-500 border-emerald-600',
                'present' => 'bg-amber-500 border-amber-600',
                'absent' => 'bg-zinc-500/60 border-zinc-600/60',
            ];
        @endphp

        <div class="relative overflow-hidden">
            {{-- Arka plan süsleri --}}
            <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,rgba(29,111,184,0.45),transparent_55%),radial-gradient(ellipse_at_bottom_left,rgba(255,204,0,0.12),transparent_50%)]"></div>
            <div class="pointer-events-none absolute -left-24 top-1/3 size-72 rounded-full bg-[#1d6fb8]/20 blur-3xl"></div>

            {{-- Üst menü --}}
            <header class="relative mx-auto flex max-w-6xl items-center justify-between gap-4 px-5 py-5 sm:px-8">
                <a href="{{ route('home') }}" class="flex items-center">
                    <img src="{{ asset('images/wordmark-dark.png') }}" alt="Tourdle" class="h-9 w-auto sm:h-10">
                </a>
                <nav class="flex items-center gap-2">
                    <a href="#iletisim" class="hidden rounded-xl px-4 py-2 text-sm font-semibold text-blue-100 transition hover:bg-white/10 hover:text-white sm:inline-block">İletişim</a>
                    <a href="{{ route('login') }}" class="rounded-xl px-4 py-2 text-sm font-semibold text-blue-100 transition hover:bg-white/10 hover:text-white">Giriş Yap</a>
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="rounded-xl bg-[#FFCC00] px-4 py-2 text-sm font-bold text-[#002447] shadow-lg shadow-black/20 transition hover:-translate-y-0.5 hover:bg-yellow-300">Kayıt Ol</a>
                    @endif
                </nav>
            </header>

            {{-- Hero --}}
            <main class="relative mx-auto grid max-w-6xl items-center gap-12 px-5 pb-16 pt-6 sm:px-8 lg:grid-cols-2 lg:pb-24 lg:pt-12">
                <div class="text-center lg:text-left">
                    <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1.5 text-xs font-semibold text-blue-100 ring-1 ring-white/15 backdrop-blur">
                        <span class="size-1.5 rounded-full bg-[#FFCC00]"></span>
                        ÇOMÜ Ayvacık MYO · Turizm İngilizcesi
                    </span>

                    <h1 class="mt-6 text-4xl font-black leading-[1.05] tracking-tight sm:text-5xl lg:text-6xl">
                        Her gün bir<br>
                        <span class="bg-gradient-to-r from-[#FFCC00] to-amber-400 bg-clip-text text-transparent">turizm kelimesi.</span>
                    </h1>

                    <p class="mx-auto mt-5 max-w-lg text-lg leading-relaxed text-blue-100/80 lg:mx-0">
                        Tordi'yle birlikte otel, restoran ve seyahat İngilizcesini oynayarak öğren.
                        Kelimeyi 6 denemede bul, <x-tourdle.pixel-icon name="shell" /> Shells topla, sınıfınla yarış!
                    </p>

                    <div class="mt-8 flex flex-col items-center gap-3 sm:flex-row sm:justify-center lg:justify-start">
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="w-full rounded-2xl bg-[#FFCC00] px-7 py-4 text-center text-base font-black text-[#002447] shadow-xl shadow-yellow-500/20 transition hover:-translate-y-0.5 hover:bg-yellow-300 sm:w-auto">
                                Hemen Başla · Kayıt Ol
                            </a>
                        @endif
                        <a href="{{ route('login') }}" class="w-full rounded-2xl px-7 py-4 text-center text-base font-bold text-white ring-1 ring-white/25 transition hover:bg-white/10 sm:w-auto">
                            Öğrenci Numaranla Giriş Yap
                        </a>
                    </div>

                    <div class="mt-8 flex flex-wrap items-center justify-center gap-x-6 gap-y-2 text-sm text-blue-100/70 lg:justify-start">
                        <span><x-tourdle.pixel-icon name="bell" /> Otelcilik kelimeleri</span>
                        <span class="inline-flex items-center gap-1"><x-tourdle.pixel-icon name="speaker" /> Sesli telaffuz</span>
                        <span class="inline-flex items-center gap-1"><x-tourdle.pixel-icon name="trophy" /> Sınıf yarışı</span>
                    </div>
                </div>

                {{-- Tordi ve örnek tahta --}}
                <div class="relative mx-auto w-full max-w-md">
                    <div class="absolute inset-x-6 top-10 bottom-0 rounded-[2.5rem] bg-white/5 ring-1 ring-white/10 backdrop-blur-sm"></div>

                    <img src="{{ asset('images/tordi-800.png') }}" alt="Tordi, Tourdle'ın kaplumbağa maskotu" class="relative z-10 mx-auto -mb-6 h-44 w-auto drop-shadow-2xl sm:h-52">

                    <div class="relative z-20 mx-6 rounded-3xl bg-[#002447]/90 p-5 shadow-2xl ring-1 ring-white/10 sm:p-6">
                        <div class="mb-4 flex items-center justify-between">
                            <span class="rounded-full bg-[#FFCC00] px-2.5 py-1 text-[11px] font-bold text-[#002447]">7 HARF</span>
                            <span class="rounded-full bg-blue-500/20 px-2.5 py-1 text-[11px] font-semibold text-blue-200"><x-tourdle.pixel-icon name="suitcase" /> Travel</span>
                        </div>
                        <p class="mb-4 text-sm text-blue-100/90"><x-tourdle.pixel-icon name="bulb" /> A person who visits other places on holiday.</p>

                        <div class="space-y-1.5">
                            @foreach ($demoRows as $row)
                                <div class="grid gap-1.5" style="grid-template-columns: repeat(7, minmax(0, 1fr))">
                                    @foreach ($row as [$letter, $status])
                                        <div class="flex aspect-square items-center justify-center rounded-md border-b-4 text-sm font-black sm:text-base {{ $tileColors[$status] }}">{{ $letter }}</div>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="absolute -right-2 top-24 z-30 rotate-6 animate-float rounded-2xl bg-white px-3 py-2 text-sm font-black text-[#002447] shadow-xl sm:-right-6">+80 <x-tourdle.pixel-icon name="shell" /></div>
                    <div class="absolute -left-3 top-36 z-30 -rotate-3 animate-float rounded-2xl bg-gradient-to-br from-blue-700 to-blue-500 px-3 py-2 text-sm font-black text-white shadow-xl shadow-blue-900/30 ring-2 ring-white/30 [animation-delay:-1.1s] sm:-left-10">
                        +80 <x-tourdle.pixel-icon name="star" /> Puan
                        <span class="absolute -right-1.5 -top-2 text-xs"><x-tourdle.pixel-icon name="sparkle" /></span>
                    </div>
                    <div class="absolute -bottom-5 left-3 z-30 -rotate-6 animate-float rounded-2xl bg-[#FFCC00] px-3 py-2 text-xs font-bold text-[#002447] shadow-xl [animation-delay:-2.2s] sm:bottom-10 sm:-left-8"><x-tourdle.pixel-icon name="fire" /> 5 gün seri!</div>
                </div>
            </main>
        </div>

        {{-- Nasıl oynanır --}}
        <section class="bg-white py-16 text-zinc-800 sm:py-20">
            <div class="mx-auto max-w-6xl px-5 sm:px-8">
                <div class="mx-auto max-w-2xl text-center">
                    <h2 class="text-3xl font-black tracking-tight text-[#002447] sm:text-4xl">Nasıl oynanır?</h2>
                    <p class="mt-3 text-zinc-500">Günde sadece birkaç dakika. Her gün yeni bir kelime, her kelimede yeni bir şey.</p>
                </div>

                <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ([
                        ['bulb', 'Tahmin et', 'İpucunu oku, İngilizce kelimeyi 6 denemede bul. Yeşil doğru yer, sarı yanlış yer demek.'],
                        ['tordi', 'Tordi yardım eder', 'Zorlandın mı? 3. denemeden sonra Tordi sana bir harfi fısıldar.'],
                        ['speech', 'Cümlede kullan', 'Kelime kartıyla anlamını ve telaffuzunu öğren, boşluk doldurmayla pekiştir.'],
                        ['trophy', 'Shells topla', 'Ne kadar erken bulursan o kadar çok Shells kazanırsın. Liderlik tablosunda zirveye çık!'],
                    ] as $index => [$icon, $title, $text])
                        <div class="relative rounded-3xl bg-zinc-50 p-6 ring-1 ring-zinc-200/70">
                            <div class="absolute right-5 top-5 text-5xl font-black text-zinc-200/80">{{ $index + 1 }}</div>
                            <div class="relative flex size-12 items-center justify-center rounded-2xl bg-[#003366] shadow-lg shadow-blue-900/20">
                                @if ($icon === 'tordi')
                                    <img src="{{ asset('images/tordi-800.png') }}" alt="" class="size-8 object-contain">
                                @else
                                    <x-tourdle.pixel-icon :name="$icon" :inline="false" />
                                @endif
                            </div>
                            <h3 class="relative mt-5 text-lg font-black text-[#002447]">{{ $title }}</h3>
                            <p class="relative mt-2 text-sm leading-relaxed text-zinc-600">{{ $text }}</p>
                        </div>
                    @endforeach
                </div>

                <div class="mt-14 flex flex-col items-center gap-6 rounded-3xl bg-gradient-to-br from-[#002447] to-[#0b4f8a] px-6 py-10 text-center text-white sm:flex-row sm:px-10 sm:text-left">
                    <img src="{{ asset('images/tordi-800.png') }}" alt="" class="h-24 w-auto drop-shadow-xl">
                    <div class="flex-1">
                        <h3 class="text-2xl font-black">Bugünün kelimesi seni bekliyor!</h3>
                        <p class="mt-1 text-blue-100/80">Öğrenci numaranla kayıt ol, ilk kelimeni hemen çöz.</p>
                    </div>
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="rounded-2xl bg-[#FFCC00] px-6 py-3.5 font-black text-[#002447] transition hover:-translate-y-0.5 hover:bg-yellow-300">Kayıt Ol</a>
                    @endif
                </div>
            </div>
        </section>

        {{-- İletişim --}}
        <section id="iletisim" class="relative overflow-hidden bg-gradient-to-b from-zinc-50 to-blue-50 py-16 text-zinc-800 sm:py-20">
            {{-- Süzülen süsler --}}
            <span class="pointer-events-none absolute left-[8%] top-16 hidden animate-float text-4xl opacity-70 sm:block"><x-tourdle.pixel-icon name="shell" :size="64" /></span>
            <span class="pointer-events-none absolute right-[10%] top-24 hidden animate-float text-3xl opacity-70 [animation-delay:-1.4s] sm:block"><x-tourdle.pixel-icon name="mail" /></span>
            <span class="pointer-events-none absolute bottom-20 left-[12%] hidden animate-float text-3xl opacity-60 [animation-delay:-2.3s] sm:block"><x-tourdle.pixel-icon name="star" :size="64" /></span>
            <span class="pointer-events-none absolute bottom-28 right-[7%] hidden animate-float text-4xl opacity-60 [animation-delay:-0.7s] sm:block"><x-tourdle.pixel-icon name="speech" /></span>

            <div class="relative mx-auto max-w-3xl px-5 sm:px-8">
                <div class="mb-8 flex flex-col items-center text-center">
                    <div class="relative">
                        <img src="{{ asset('images/tordi-800.png') }}" alt="" class="h-24 w-auto animate-tordi-wiggle drop-shadow-xl">
                        <span class="absolute -right-24 top-0 hidden rounded-2xl rounded-bl-sm bg-white px-3 py-1.5 text-xs font-bold text-[#002447] shadow-lg sm:block">Sorun mu var? <x-tourdle.pixel-icon name="wave" /></span>
                    </div>
                    <h2 class="mt-4 text-3xl font-black tracking-tight text-[#002447] sm:text-4xl">Bize yaz, Tordi iletsin!</h2>
                    <p class="mt-3 max-w-xl text-zinc-500">Şifreni mi unuttun, bir sorun mu var ya da bir önerin mi var? Konunu seç, mesajını yaz; e-postanı senin için hazırlayalım.</p>
                </div>
                <x-tourdle.contact-panel heading="İletişim" class="shadow-xl shadow-blue-900/5" />
            </div>
        </section>

        <footer class="bg-zinc-50 pb-10 text-center text-xs text-zinc-400">
            Çanakkale Onsekiz Mart Üniversitesi · Ayvacık Meslek Yüksekokulu
        </footer>
        @livewireScripts
        <x-tourdle.page-loader />
    </body>
</html>
