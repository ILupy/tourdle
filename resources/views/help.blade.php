<x-layouts::app :title="__('Yardım')">
    <div class="mx-auto w-full max-w-5xl space-y-8">
        <x-tourdle.page-header icon="question" title="Yardım & Nasıl Oynanır?" subtitle="Tourdle hakkında bilmen gereken her şey.">
            <x-slot:actions>
                <a href="#iletisim" class="inline-flex items-center gap-2 rounded-xl bg-[#FFCC00] px-4 py-2.5 text-sm font-bold text-[#002447] shadow-lg shadow-black/10 transition hover:-translate-y-0.5 hover:bg-yellow-300"><x-tourdle.pixel-icon name="mail" /> Bize yaz</a>
            </x-slot:actions>
        </x-tourdle.page-header>

        {{-- Amaç --}}
        <section class="grid gap-4 md:grid-cols-3">
            <div class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-zinc-200/80 md:col-span-2 dark:bg-zinc-900 dark:ring-zinc-800">
                <h2 class="text-xl font-black text-zinc-900 dark:text-white"><x-tourdle.pixel-icon name="target" /> Oyunun amacı</h2>
                <p class="mt-3 leading-relaxed text-zinc-600 dark:text-zinc-300">
                    Tourdle, ÇOMÜ Ayvacık MYO öğrencilerinin <strong>turizm ve otelcilikte kullanılan temel İngilizce kelimeleri</strong>
                    eğlenerek öğrenmesi için hazırlandı. Her gün yeni bir kelime gelir: İngilizce ipucunu okur, kelimeyi tahmin eder,
                    sonra anlamını, telaffuzunu ve cümle içinde kullanımını öğrenirsin.
                </p>
                <p class="mt-3 leading-relaxed text-zinc-600 dark:text-zinc-300">
                    Günde sadece birkaç dakika ayırman yeterli. Dönem sonunda resepsiyonda, restoranda ya da havalimanında
                    ihtiyacın olacak yüzlerce kelimeyi öğrenmiş olursun. <x-tourdle.pixel-icon name="suitcase" />
                </p>
            </div>
            <div class="flex flex-col items-center justify-center rounded-3xl bg-gradient-to-br from-blue-50 to-blue-100 p-6 text-center ring-1 ring-blue-200 dark:from-blue-950 dark:to-blue-950 dark:ring-blue-900">
                <img src="{{ asset('images/tordi-800.png') }}" alt="Tordi" class="h-28 w-auto drop-shadow-lg">
                <p class="mt-3 text-sm font-semibold text-blue-900 dark:text-blue-100">"Merhaba! Ben Tordi, yolculuğunda sana eşlik edeceğim." <x-tourdle.pixel-icon name="tordi" /></p>
            </div>
        </section>

        {{-- Nasıl oynanır --}}
        <section class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-zinc-200/80 dark:bg-zinc-900 dark:ring-zinc-800">
            <h2 class="text-xl font-black text-zinc-900 dark:text-white"><x-tourdle.pixel-icon name="tiles" /> Nasıl oynanır?</h2>

            <ol class="mt-5 grid gap-4 md:grid-cols-2">
                @foreach ([
                    ['İpucunu oku', 'Kutuların üstünde kelimenin harf sayısı, kategorisi ve basit bir İngilizce ipucu var.'],
                    ['Tahminini yaz', 'Klavyenle ya da ekrandaki tuşlarla İngilizce bir kelime yaz ve "Yola Çık!"a bas. 6 hakkın var.'],
                    ['Renklere bak', 'Her tahminden sonra harfler renklenir ve doğru kelimeye yaklaşmana yardım eder.'],
                    ['Öğren ve pekiştir', 'Oyun bitince kelime kartından anlamını ve telaffuzunu öğren, sonra boşluk doldurmayla pekiştir.'],
                ] as $index => [$title, $text])
                    <li class="flex gap-4">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-[#003366] text-sm font-black text-white dark:bg-[#FFCC00] dark:text-[#002447]">{{ $index + 1 }}</span>
                        <div>
                            <div class="font-bold text-zinc-900 dark:text-white">{{ $title }}</div>
                            <p class="text-sm text-zinc-600 dark:text-zinc-300">{{ $text }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>

            {{-- Renk örneği --}}
            <div class="mt-6 rounded-2xl bg-zinc-50 p-5 dark:bg-zinc-800/60">
                <div class="mb-3 text-sm font-semibold text-zinc-700 dark:text-zinc-200">Örnek: Cevap <strong>HOTEL</strong>, tahmin <strong>HOUSE</strong></div>
                <div class="flex gap-1.5">
                    @foreach ([['H', 'bg-emerald-500 border-emerald-600', 'correct'], ['O', 'bg-emerald-500 border-emerald-600', 'correct'], ['U', 'bg-zinc-400 border-zinc-500 dark:bg-zinc-600 dark:border-zinc-700', 'absent'], ['S', 'bg-zinc-400 border-zinc-500 dark:bg-zinc-600 dark:border-zinc-700', 'absent'], ['E', 'bg-amber-500 border-amber-600', 'present']] as [$letter, $classes, $tile])
                        <div class="flex size-11 items-center justify-center rounded-lg border-b-4 text-xl font-black text-white {{ $classes }}" data-tile="{{ $tile }}">{{ $letter }}</div>
                    @endforeach
                </div>
                <div class="mt-4 grid gap-2 text-sm sm:grid-cols-3">
                    <div class="flex items-center gap-2"><span class="size-4 shrink-0 rounded bg-emerald-500" data-tile="correct"></span><span class="text-zinc-600 dark:text-zinc-300"><strong><span class="colorblind-hide">Yeşil</span><span class="colorblind-only">Turuncu</span>:</strong> harf doğru yerde</span></div>
                    <div class="flex items-center gap-2"><span class="size-4 shrink-0 rounded bg-amber-500" data-tile="present"></span><span class="text-zinc-600 dark:text-zinc-300"><strong><span class="colorblind-hide">Sarı</span><span class="colorblind-only">Mavi</span>:</strong> harf var, yeri yanlış</span></div>
                    <div class="flex items-center gap-2"><span class="size-4 shrink-0 rounded bg-zinc-400 dark:bg-zinc-600"></span><span class="text-zinc-600 dark:text-zinc-300"><strong>Gri:</strong> harf kelimede yok</span></div>
                </div>
            </div>
        </section>

        {{-- Puanlar --}}
        <section class="grid gap-4 md:grid-cols-2">
            <div class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-zinc-200/80 dark:bg-zinc-900 dark:ring-zinc-800">
                <h2 class="text-xl font-black text-zinc-900 dark:text-white"><x-tourdle.pixel-icon name="shell" /> Kazanç tablosu</h2>
                <p class="mt-1 text-sm text-zinc-500">Kelimeyi ne kadar erken bulursan o kadar çok kazanırsın.</p>
                <div class="mt-4 space-y-1.5">
                    @foreach (\App\Livewire\TourdleGame::SHELLS_BY_ATTEMPT as $attempt => $shells)
                        <div class="flex items-center gap-3">
                            <span class="w-24 shrink-0 text-sm text-zinc-600 dark:text-zinc-300">{{ $attempt }}. denemede</span>
                            <div class="h-2.5 flex-1 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                                <div class="h-full rounded-full bg-gradient-to-r from-[#003366] to-[#1d6fb8] dark:from-[#FFCC00] dark:to-amber-500" style="width: {{ $shells }}%"></div>
                            </div>
                            <span class="w-16 shrink-0 text-right text-sm font-bold tabular-nums text-zinc-900 dark:text-white">+{{ $shells }}</span>
                        </div>
                    @endforeach
                    <div class="flex items-center justify-between border-t border-zinc-100 pt-2 text-sm dark:border-zinc-800">
                        <span class="text-zinc-600 dark:text-zinc-300"><x-tourdle.pixel-icon name="tordi" /> Tordi'den harf alırsan</span>
                        <span class="font-bold text-red-600">-{{ \App\Livewire\TourdleGame::TORDI_COST }}</span>
                    </div>
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-zinc-600 dark:text-zinc-300"><x-tourdle.pixel-icon name="speech" /> Boşluk doldurmayı doğru yaparsan</span>
                        <span class="font-bold text-zinc-900 dark:text-white">+{{ \App\Models\GameLog::SENTENCE_BONUS_SHELLS }}</span>
                    </div>
                </div>
            </div>

            <div class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-zinc-200/80 dark:bg-zinc-900 dark:ring-zinc-800">
                <h2 class="text-xl font-black text-zinc-900 dark:text-white"><x-tourdle.pixel-icon name="shell" /> Shells mi, <x-tourdle.pixel-icon name="star" /> Puan mı?</h2>
                <div class="mt-4 space-y-3 text-sm text-zinc-600 dark:text-zinc-300">
                    <p><strong class="text-zinc-900 dark:text-white"><x-tourdle.pixel-icon name="shell" /> Shells</strong> paran: Market'te karakter alırken harcarsın.</p>
                    <p><strong class="text-zinc-900 dark:text-white"><x-tourdle.pixel-icon name="star" /> Puan</strong> sıralaman: kazandığın her Shells kadar puan da alırsın ama puan hiç azalmaz. Liderlik tablosu puana göredir.</p>
                    <p>Yani karakter almak sıralamanı düşürmez, gönül rahatlığıyla harcayabilirsin! <x-tourdle.pixel-icon name="bag" /></p>
                </div>
            </div>
        </section>

        {{-- Özellikler --}}
        <section>
            <h2 class="mb-4 text-xl font-black text-zinc-900 dark:text-white"><x-tourdle.pixel-icon name="compass" /> Özellikler</h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ([
                    ['tordi', 'Tordi\'nin yardımı', '3. tahminden sonra Tordi sana bir harfi fısıldayabilir. Her gün bir kez kullanılır; bilirsen kazancından 10 Shells ve 10 puan düşülür.', null],
                    ['book', 'Kelime Kartı', 'Oyun bitince kelimenin Türkçesini, telaffuzunu ve örnek bir cümleyi görürsün.', null],
                    ['speech', 'Boşluk doldurma', 'Daha önce öğrendiğin bir kelimeyi cümlede doğru yere koy, +10 Shells kazan.', null],
                    ['book', 'Kelime Defterim', 'Oynadığın her kelime burada. Kartlarla çalış, bilemediklerini tekrar et.', 'word-book'],
                    ['clock', 'Kaçırılan günler', 'Son 3 günün kelimelerini puansız oynayabilirsin. Öğrenmek için asla geç değil!', 'dashboard'],
                    ['bag', 'Market', 'Shells\'lerinle pixel karakterler al, liderlik tablosunda göster.', 'market'],
                    ['trophy', 'Liderlik tablosu', 'Arkadaşlarınla ve diğer bölümlerle yarış. İlk 3 kürsüde karakterleriyle görünür.', null],
                    ['speech', 'Sonucu paylaş', 'Oyun bitince renkli karelerini cevabı söylemeden WhatsApp\'ta paylaş.', null],
                    ['fire', 'Seri', 'Her gün oynayarak serini büyüt. İstatistiklerinde görebilirsin.', null],
                ] as [$icon, $title, $text, $route])
                    <div class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-zinc-200/80 dark:bg-zinc-900 dark:ring-zinc-800">
                        <div class="flex size-11 items-center justify-center rounded-2xl bg-zinc-100 dark:bg-zinc-800">
                            @if ($icon === 'tordi')
                                <img src="{{ asset('images/tordi-800.png') }}" alt="" class="size-8 object-contain">
                            @else
                                <x-tourdle.pixel-icon :name="$icon" :inline="false" />
                            @endif
                        </div>
                        <h3 class="mt-3 font-bold text-zinc-900 dark:text-white">{{ $title }}</h3>
                        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">{{ $text }}</p>
                        @if ($route)
                            <a href="{{ route($route) }}" wire:navigate class="mt-1 inline-block py-2 pe-3 text-sm font-semibold text-[#003366] hover:underline dark:text-[#FFCC00]">Git →</a>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Uygulama gibi kullan --}}
        <section
            id="uygulama"
            class="scroll-mt-6 rounded-3xl bg-gradient-to-br from-[#002447] to-[#0b4f8a] p-6 text-white shadow-lg shadow-blue-950/20"
            x-data="{
                canInstall: !! window.tourdleInstallPrompt,
                installed: window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true,
                async install() {
                    const prompt = window.tourdleInstallPrompt;
                    if (! prompt) return;
                    prompt.prompt();
                    const { outcome } = await prompt.userChoice;
                    window.tourdleInstallPrompt = null;
                    this.canInstall = false;
                    this.installed = outcome === 'accepted';
                },
            }"
            x-on:tourdle-installable.window="canInstall = true"
            data-install-app
        >
            <div class="flex items-start gap-4">
                <img src="{{ asset('app-icon-192.png') }}" alt="" class="size-14 shrink-0 rounded-2xl shadow-md" style="image-rendering: pixelated">
                <div class="min-w-0">
                    <h2 class="text-xl font-black">Telefonuna uygulama gibi ekle</h2>
                    <p class="mt-1 text-sm text-blue-100/85">Tordi ikonuyla ana ekranında durur, adres çubuğu olmadan tam ekran açılır.</p>
                </div>
            </div>

            <p x-show="installed" x-cloak class="mt-4 rounded-2xl bg-white/10 px-4 py-3 text-sm font-semibold"><x-tourdle.pixel-icon name="check" /> Tourdle zaten ana ekranında, harika!</p>

            <div x-show="! installed" class="mt-5 grid gap-3 sm:grid-cols-2">
                <button x-show="canInstall" x-cloak type="button" x-on:click="install()" class="rounded-2xl bg-[#FFCC00] px-5 py-3 text-sm font-black text-[#002447] shadow-md transition hover:-translate-y-0.5 hover:bg-yellow-300 sm:col-span-2">
                    Ana ekrana ekle
                </button>
                <div class="rounded-2xl bg-white/10 p-4 text-sm">
                    <div class="font-bold">iPhone (Safari)</div>
                    <ol class="mt-1 list-decimal space-y-0.5 ps-5 text-blue-100/85">
                        <li>Alttaki <strong class="text-white">Paylaş</strong> düğmesine dokun.</li>
                        <li><strong class="text-white">Ana Ekrana Ekle</strong>'yi seç.</li>
                        <li>Sağ üstten <strong class="text-white">Ekle</strong>'ye bas.</li>
                    </ol>
                </div>
                <div class="rounded-2xl bg-white/10 p-4 text-sm">
                    <div class="font-bold">Android (Chrome)</div>
                    <ol class="mt-1 list-decimal space-y-0.5 ps-5 text-blue-100/85">
                        <li>Sağ üstteki <strong class="text-white">⋮</strong> menüsünü aç.</li>
                        <li><strong class="text-white">Ana ekrana ekle</strong>'yi seç.</li>
                        <li><strong class="text-white">Yükle</strong>'ye bas.</li>
                    </ol>
                </div>
            </div>
        </section>

        {{-- SSS --}}
        <section class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-zinc-200/80 dark:bg-zinc-900 dark:ring-zinc-800">
            <h2 class="text-xl font-black text-zinc-900 dark:text-white"><x-tourdle.pixel-icon name="speech" /> Sık sorulan sorular</h2>
            <div class="mt-4 divide-y divide-zinc-100 dark:divide-zinc-800">
                @foreach ([
                    ['Şifremi unuttum, ne yapmalıyım?', 'Giriş ekranındaki "Şifremi unuttum" bağlantısından talep gönderebilir ya da aşağıdaki panelden bize e-posta atabilirsin. Sana 6 haneli bir kod verilir; bu kodla "Yeni şifre" sayfasında şifreni yenilersin.'],
                    ['Kelime ne zaman değişiyor?', 'Her gece 00:00\'da (Türkiye saati) yeni kelime gelir. Kaçırdığın günleri son 3 gün içinde telafi edebilirsin.'],
                    ['Türkçe karakterler neden yok?', 'Kelimeler İngilizce olduğu için klavyede sadece İngilizce harfler var. Klavyenden "ı" ya da "İ" yazsan da otomatik olarak I\'ya çevrilir.'],
                    ['Tordi\'yi kullanmak bana neye mal olur?', 'Tordi\'den harf alıp kelimeyi bilirsen o günkü kazancından 10 Shells ve 10 puan düşülür (örneğin 4. denemede 40 yerine 30). Bilemezsen zaten kazanç olmadığı için hiçbir şey kaybetmezsin, bakiyen asla eksiye düşmez.'],
                    ['Telafi oyunlarından neden Shells kazanamıyorum?', 'Herkesin eşit şartlarda yarışması için kaçırılan günler puansızdır; ama öğrendiğin kelime defterine eklenir.'],
                    ['Bölümümü ya da sınıfımı nasıl değiştiririm?', 'Sol alttaki profil menüsünden Ayarlar → Profil sayfasından değiştirebilirsin.'],
                    ['Telefonda oynayabilir miyim?', 'Evet! Tourdle telefonda da çalışır. Ekrandaki klavyeyle kolayca oynayabilirsin.'],
                ] as [$question, $answer])
                    <details class="group py-3">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 font-semibold text-zinc-900 dark:text-white">
                            {{ $question }}
                            <span class="shrink-0 text-zinc-400 transition group-open:rotate-45">＋</span>
                        </summary>
                        <p class="mt-2 text-sm leading-relaxed text-zinc-600 dark:text-zinc-300">{{ $answer }}</p>
                    </details>
                @endforeach
            </div>
        </section>

        {{-- İletişim --}}
        <section id="iletisim" class="scroll-mt-6">
            <x-tourdle.contact-panel heading="Yardım mı lazım? Bize yaz" />
        </section>
    </div>
</x-layouts::app>
