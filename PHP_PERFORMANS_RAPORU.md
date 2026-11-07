# PHP Sürüm Yükseltme ve Performans Denetimi — Tourdle

Tarih: 31 Ekim 2026 · Dal: `audit/canliya-hazirlik` · Ortam: Laravel Herd (nginx + PHP-FPM), MySQL 8.4.2, macOS arm64 (11 çekirdek)

> Bu depoda daha önce `AUDIT_REPORT.md` / `BUG_HILE_RAPORU.md` yoktu. Önceki
> oturumlarda yapılan güvenlik düzeltmeleri (tahmin bekleme süresi, kayıt hız
> sınırı, `createOrFirst` + `lockForUpdate` ile tahmin kaydı vb.) korunmuş ve
> tüm testler her adımda yeniden çalıştırılmıştır.

## 1. Özet

| | |
| --- | --- |
| Framework | Laravel **13.5.0 → 13.39.0** (aynı ana sürüm), Livewire 4.2.4 → 4.4.8, Flux 2.13.2 → 2.21.0, Fortify 1.36.2 → 1.41.0 |
| PHP (lokal) | **8.4.27 → 8.5.12** (`herd isolate 8.5`, sadece bu proje) |
| `composer.json` | `php: ^8.3` → **`^8.4`**, `config.platform.php: 8.4.0` (kilit dosyası hem 8.4'te hem 8.5'te kurulabilir) |
| Kod uyumu | 8.5'te tüm testler, `php -l`, PHPCompatibility (8.4+) ve PHPStan seviye 6 temiz; tüm sayfalar gezildi, **0 deprecation/uyarı** |
| `composer audit` | 44 bilinen açık (Laravel, Livewire XSS, Guzzle, Symfony, CommonMark) → **0** |
| Canlıda yapılacaklar | PHP 8.5 (yoksa 8.4) seç, OPcache ayarları, `composer install --no-dev -o`, `php artisan optimize`, `.env` değerleri (§7) |

**Site 100 eşzamanlı kullanıcıyı kaldırır mı?** Uygulama tarafı **evet**: tüm
yük testlerinde hata oranı %0, her (öğrenci, gün) için tek oyun kaydı, 6'dan
fazla tahmin yok. Gece yarısı 100 kişi aynı saniyede oyun sayfasını açtığında
sayfa p95 ≈ 0,63 sn, tahmin p95 ≈ 0,06 sn. Asıl sınır **sunucudaki eşzamanlı
PHP işçisi sayısı** ve **gece yarısı yeniden giriş**: 100 kişi aynı anda
giriş yaparsa (bcrypt) giriş 5 sn'ye kadar sürer (Herd: 5 FPM işçisi).

**En büyük 3 performans riski**

1. **Gece yarısı giriş yığılması** — her giriş ~250 ms CPU (bcrypt maliyet 12).
   Oturum süresi 2 saatten 1 haftaya çıkarıldı (öğrenciler gece yarısı tekrar
   giriş yapmaz). İsteğe bağlı: `BCRYPT_ROUNDS=10` girişi ~4 kat hızlandırır (§4, B3).
2. **Az PHP işçisi / paylaşımlı hosting "entry process" sınırı** — 100 istek
   aynı anda gelince sıraya girer. VPS'te `pm.max_children` ölçülerek
   ayarlanmalı; paylaşımlı hostingde 20–30 sınırı 508 hatası verebilir (§7).
3. **Büyük görseller (mobil ilk açılış)** — 362 KB'lık maskot ve 2×140 KB
   logo LCP'yi 6,5 sn yapıyordu; WebP ile sayfa 1 MB → 446 KB, LCP 3,2 sn.

## 2. Mevcut durum tespiti (Bölüm 1)

- `php -v` (CLI/Herd): 8.4.27 → isolate sonrası 8.5.12. Herd'de 8.6.0**RC3** de kurulu; RC olduğu için hedef alınmadı.
- Eklentiler (8.5): bcmath, ctype, curl, gd (WebP destekli), intl, mbstring, mysqlnd/pdo_mysql, pdo_sqlite, opcache, redis, igbinary, sodium, zip… **PCOV ve Xdebug yüklü değil** (kapsam için Herd uygulamasıyla gelen ücretsiz Xdebug `.so` dosyası sadece komut satırında `-d zend_extension` ile yüklendi; Herd Pro özelliği kullanılmadı). Docker kurulu değil.
- OPcache (FPM, ölçüldü): açık, isabet **%99,87**, 1.097 betik, 33,5 / 128 MB, interned strings **7,2 / 8 MB (dolmak üzere)**, `validate_timestamps=On`, `revalidate_freq=2`, JIT kapalı, `realpath_cache_size=4096K`.
- Herd FPM: `pm=dynamic`, `pm.max_children=5` (8.4 ve 8.5 için).
- Proje beklentisi: önce `php ^8.3`; `config.platform` yoktu. Dockerfile yok. CI (`.github/workflows`): testler 8.3/8.4/8.5, Pint 8.4. `.htaccess`'te PHP sürümü seçimi yok. `.user.ini` yok.
- Canlı sunucu: kodda bir ipucu yok (hosting paneli, sunucu adı, Dockerfile yok). **İhtiyacım olan bilgi:** paylaşımlı hosting mi VPS mi, seçilebilen PHP sürümleri, web sunucusu (Apache/nginx/LiteSpeed), PHP-FPM ayarlarına erişim, "entry processes" sınırı, RAM.
- Veritabanı: MySQL (InnoDB), `utf8mb4` / `utf8mb4_unicode_ci`, saat dilimi `Europe/Istanbul` (`config/app.php`). Oturum ve önbellek: `database` sürücüsü (ücretsiz).

### Bağımlılık uyumluluğu (güncelleme sonrası `composer.lock`)

| Paket | Sürüm | PHP gereksinimi | 8.5 |
| --- | --- | --- | --- |
| laravel/framework | v13.39.0 | ^8.3 | ✅ |
| laravel/fortify | v1.41.0 | ^8.2 | ✅ |
| laravel/passkeys (Fortify ile gelen) | v0.2.1 | ^8.2 | ✅ |
| laravel/tinker | v3.0.2 | ^8.1 | ✅ |
| livewire/livewire | v4.4.8 | ^8.1 | ✅ |
| livewire/flux | v2.21.0 | ^8.1 | ✅ |
| pestphp/pest (+ plugin-laravel) | v4.7.8 / v4.1.0 | ^8.3 | ✅ |
| laravel/pint · boost · pail · sail | 1.32.1 · 2.10.4 · 1.2.7 · 1.69.0 | ≤ ^8.3 | ✅ |
| larastan/larastan (yeni, dev) | v3.13.2 | ^8.2 | ✅ |
| rector/rector (yeni, dev) | 2.8.3 | ^7.4\|^8.0 | ✅ |
| phpcompatibility/php-compatibility (yeni, dev) | 10.0.0-alpha2 | ≥5.4 | ✅ ¹ |

`composer why-not php 8.5.12`: engel yok. ¹ PHPCompatibility'nin 8.4+ sniff'leri yalnızca 10.x serisinde var (9.3.5 PHP 7.4'te kalıyor); bu yüzden alfa sürüm, **sadece geliştirme aracı** olarak kullanıldı. Pest 5 (ana sürüm) güncellemesi yapılmadı.

## 3. Sürüm yükseltme

- **PHPCompatibility** (`composer compat`, `testVersion 8.4-`): **0 hata**. 511 uyarının tamamı aynı yanlış alarm (Pest test closure'larında ve `Artisan::command()` closure'unda `$this`); bu iki yerde kural kapatıldı (`phpcs.xml.dist`).
- **PHPStan / Larastan** (`composer analyse`): seviye 5'te **92 hata → 0**, ardından seviye **6 → 0**. Hataların çoğu Larastan'ın `casts()` metodundaki tipleri okuyamamasından (tarih → string, enum → string sanıyordu); modellere `@property` açıklamaları ve ilişki generic'leri eklendi. Gerçek bulgu: `TeacherPanel::saveWord()` yeni kelimede `publish_date` null olabilir (`$word->exists` kontrolü eklendi).
- **Rector** (`composer rector`, `withPhpSets()` → PHP 8.4 seti): 5 dosya, önce `--dry-run` ile incelendi, ayrı commit: parantezsiz `new X()->metot()`, closure → arrow function, first-class callable.
- **Lint**: `composer lint:php` (tüm PHP dosyaları, 8.5) temiz.
- **Kırıcı değişiklik taraması** (8.0 → 8.5): `==` ile sayı/metin karşılaştırması, `each/create_function/money_format`, `utf8_encode`, `"${var}"`, dinamik özellik, örtük nullable parametre, `E_STRICT`, `E_USER_ERROR`, ters tırnak kabuk komutu, `(integer)/(boolean)/(double)` cast'leri, `__sleep/__wakeup` — **hiçbiri yok**. Düz PHP `session_start()` / `$_SESSION` / `$_GET` kullanımı yok (hepsi Laravel üzerinden).
- **Davranış farkı (Livewire 4.4)**: bileşen çağrısında `ModelNotFoundException` artık istisna olarak değil 404 yanıtı olarak dönüyor; yetki kontrolü aynı (başka kelimenin cümlesi silinmiyor), test buna göre güncellendi.
- **Türkçe karakterler**: Kelimeler İngilizce A–Z; `Word::normalize()` önce `ı/İ → I`, sonra `mb_strtoupper` (Türkçe klavyedeki ı ve İ, I harfi sayılır). Bayt tabanlı `strtolower/ucfirst/strlen` kullanımları yalnızca doğrulanmış A–Z kelimelerde, rakamlarda ve piksel matrislerinde (ASCII) — risk yok. DB `utf8mb4`.
- **CI**: matris 8.4 + 8.5; lint, PHPCompatibility, PHPStan, PHP kapsamı (`--min=100`) ve JS kapsamı adımları eklendi; kapsam için PCOV.
- **Ölçülen sürüm farkı** (aynı kod, tek kullanıcı, `ab -n200`): `/dashboard` 35,6 → 34,5 ms, `/words` 43,4 → 41,3 ms, `/market` 23,7 → 23,2 ms, `/help` 19,4 → 18,3 ms (**%3–5 hızlanma**).

## 4. Bulgular

| # | Önem | Kategori | Dosya:Satır | Sorun | Etki (ölçüm) | Düzeltme | Durum |
| --- | --- | --- | --- | --- | --- | --- | --- |
| S1 | 🔴 | Sürüm/Güvenlik | `composer.lock` | 44 bilinen açık: Livewire DOM XSS (CVE-2026-81887), Laravel TokenGuard/ilişki/CRLF, Guzzle, Symfony, CommonMark | `composer audit` 44 → 0 | Aynı ana sürüm içinde `composer update -W` | ✅ 4caf108 |
| S2 | 🟠 | Sürüm | `composer.json` | `php ^8.3` (8.3 güvenlik desteği 2027 sonu, 8.2 bu yıl bitiyor), `platform` yok | Kilit dosyası canlı sürümden bağımsız | `php ^8.4`, `platform.php 8.4.0` | ✅ 4caf108 |
| S3 | 🟡 | Sürüm | `app/**` | PHPStan seviye 5'te 92 bulgu (tip açıklamaları) | Statik analiz kullanılamıyordu | Model `@property`, generic'ler, `render(): View` | ✅ 086f42b |
| S4 | 🟡 | Sürüm | `app/Livewire/TeacherPanel.php:250` | Yeni kelimede `publish_date` null iken tarih olarak kullanılıyordu | Sessiz, testte görünmüyordu | `$word->exists ? … : null` | ✅ 086f42b |
| S5 | 🔵 | Sürüm | 5 dosya | PHP 8.4 sözdizimi önerileri (Rector) | — | Rector | ✅ 3d9c9c2 |
| S6 | 🔵 | Ayar | `.github/workflows/*` | CI 8.3'ü test ediyor, analiz yok | — | 8.4/8.5 + lint/compat/analiz/kapsam | ✅ 5e16198 |
| P1 | 🔴 | Performans | `config/session.php:35` | Oturum 120 dk: gece yarısı herkes yeniden giriş yapıyor; her giriş ~250 ms bcrypt | 100 eşzamanlı girişte ort. 5,8 sn, p95 10,3 sn | Oturum 1 hafta (`SESSION_LIFETIME=10080`) | ✅ b117624 |
| P2 | 🟠 | Performans | `app/Livewire/Leaderboard.php` | Kapalı liderlik tablosu her oyun sayfasında çiziliyor ve sorgulanıyordu; oyun bitince/Shells değişince görünmeyen tablo için ekstra istek | `/dashboard` 34,5 ms | Açılınca yükle (`modal-show` → `open()`) | ✅ 09bbc72 — 23,9 ms (−%31) |
| P3 | 🟠 | Performans | `resources/views/**` | `tordi-800.png` 362 KB (gösterim ≤224 px), iki logo 140+134 KB (ikisi birden iniyor) | Lighthouse LCP 6,5 sn, sayfa 1 MB | WebP (23 KB / 6 KB) + `composer images` | ✅ 41369aa — LCP 3,2 sn, 446 KB |
| P4 | 🟡 | Performans | `routes/console.php:14` | `model:prune` saat başı → tam gece yarısında çalışıyordu | Küçük | `hourlyAt(17)` | ✅ b117624 |
| P5 | 🟡 | Performans | `partials/head.blade.php:32` | Font `font-display` yok (metin 3 sn'ye kadar görünmeyebilir) | FCP | `&display=swap` | ✅ 91ab011 |
| P6 | 🟡 | Ayar | `public/.htaccess` | Statik dosyalara önbellek/sıkıştırma kuralı yok (Apache) | Tekrar ziyarette yeniden indirme | Hash'li dosyalara 1 yıl `immutable`, görsellere 30 gün, `mod_deflate` | ✅ 91ab011 |
| P7 | 🔵 | Ayar | `.env.example:16` | bcrypt maliyeti 12 | 100 eşzamanlı giriş: 12 → ort. 5,8 sn; 10 → **1,8 sn** | Öneri olarak yorum (güvenlik ayarı, varsayılan değişmedi) | ⏸ senin kararın |
| P8 | 🔵 | Ayar | OPcache | interned strings 7,2/8 MB dolu | Dolunca dizgiler paylaşılmaz | Canlıda `interned_strings_buffer=16` | ⏸ canlı talimatı |
| P9 | 🔵 | Performans | `words`, `users` sorguları | `DATE(publish_date)` indeks kullanamıyor (tam tarama 244 satır); sıralama `users` tam tarama (150 satır) | < 1 ms | Kod değiştirilmedi (ölçülebilir fark yok); indeks önerisi §6 | ⏸ |
| T1 | 🟠 | Test | `phpunit.xml` | Kapsam sadece `app/`; migration `down()`, seeder, 2FA ayarları test edilmemiş | Satır %93,2 (app) / %90,8 (tümü) | Testler + kaynak genişletme | ✅ b1c7c68 — **%100** |
| T2 | 🟡 | Test | `resources/js` | JS testi yoktu; harf girişi mantığı Blade içine gömülüydü | — | `game-input.js` modülü + Vitest | ✅ 98d3033 — **%100** |

Kontrol edilip **sorun bulunmayanlar**: sunucuya sürekli istek atan polling yok (tüm sayaçlar tarayıcıda; `wire:poll` yok); günün kelimesi tabloda önceden planlı (`publish_date` UNIQUE), gece yarısı ilk istekte üretilmiyor; istek yolunda dış API çağrısı yok; N+1 yok (oyun sayfası 12 sorgu, 6 ms SQL); `SELECT *` yerine kolon seçimi ve `LIMIT` liderlikte var; Debugbar/Telescope yok; `var_dump/dd` kalıntısı yok; `@` ile bastırılmış hata yalnızca `@filemtime` (eksik görselde 0 döner, bilerek); Laravel oturumu kilit tutmaz ve oyun durumu oturumda değil veritabanında; Herd/nginx `public/` dışındaki ve `public/` içindeki rastgele `.php` dosyalarını çalıştırmıyor (her şey `index.php`'ye gider).

## 5. Ölçümler (önce / sonra)

Araçlar: **k6 v2.3.0** (geçici indirildi), `ab`, Lighthouse 12.6.1 (`npx`), Xdebug profiler (sadece lokal CLI).
Yük testi **ayrı bir veritabanında** (`tourdle_loadtest`: 150 öğrenci, 244 kelime, 10.772 oyun kaydı) ve **Herd adresine** (`http://tourdle.test`, 5 FPM işçisi) karşı yapıldı; geliştirme veritabanına yazılmadı. Senaryo: giriş → oyun sayfası → 3,2–4,2 sn arayla 6 tahmin (gerçek Livewire istekleri) → sayfayı yeniden aç.

### k6 (medyan / p95)

| Koşu | Giriş | Oyun sayfası | Tahmin | istek/sn | Hata |
| --- | --- | --- | --- | --- | --- |
| 8.4 önce — gece yarısı, 100 kişi aynı anda (giriş dahil) | 5,73 s / 9,31 s | 369 ms / 868 ms | 25 ms / 91 ms | 29,6 | %0 |
| 8.5 + paket güncellemesi — aynı | 5,84 s / 10,28 s | 274 ms / 707 ms | 25 ms / 78 ms | 30,0 | %0 |
| 8.5 + bcrypt 10 (deneme, uygulanmadı) — aynı | 1,76 s / 2,82 s | 349 ms / 607 ms | 25 ms / 67 ms | 39,3 | %0 |
| 8.5 + tüm düzeltmeler — aynı | 4,91 s / 8,66 s | 200 ms / 611 ms | 25 ms / 102 ms | 31,6 | %0 |
| 8.5 önce — gece yarısı, **herkes zaten girişli** ² | — | 179 ms / 792 ms | 25 ms / 123 ms | 16,0 | %0 |
| 8.5 + liderlik düzeltmesi — aynı ² | — | 88 ms / 712 ms | 24 ms / 60 ms | 15,8 | %0 |
| 8.5 + tüm düzeltmeler — aynı ² | — | 100 ms / 629 ms | 25 ms / 56 ms | 15,8 | %0 |
| 8.4 önce — 0→150 kişi kademeli, 2 dk | 47 ms / 52 ms | 13 ms / 46 ms | 26 ms / 47 ms | 34,5 | %0 |
| 8.5 + tüm düzeltmeler — aynı | 36 ms / 39 ms | 14 ms / 37 ms | 24 ms / 47 ms | 34,5 | %0 |

² Oturum açık senaryosu oturum süresi düzeltmesinin (P1) gece yarısındaki sonucunu gösterir: giriş gece yarısından önce yapılır, herkes aynı saniyede oyun sayfasını açar.

Eşikler: kademeli senaryoda p95 < 500 ms ve hata < %1 **sağlandı**. Gece yarısı senaryosunda p95 < 500 ms Herd'in 5 işçisiyle sağlanmıyor: 100 eşzamanlı sayfa × ~24 ms ÷ 5 işçi ≈ 0,5 sn kuyruk. Canlıda işçi sayısıyla doğrudan ölçeklenir (§7).

Her koşudan sonra salt okunur kontrol: 100 oyun, **(kullanıcı, gün) tekrarı 0**, **6'dan fazla tahminli kayıt 0**.

### Tek kullanıcı (ab, 200 istek, girişli)

| Sayfa | 8.4 önce | 8.5 | + liderlik | + `APP_DEBUG=false` + `optimize` |
| --- | --- | --- | --- | --- |
| /dashboard | 35,6 ms | 34,5 ms | 23,9 ms | 24,1 ms |
| /words | 43,4 ms | 41,3 ms | 35,8 ms | 31,9 ms |
| /market | 23,7 ms | 23,2 ms | 20,0 ms | 17,4 ms |
| /help | 19,4 ms | 18,3 ms | 16,2 ms | 14,4 ms |

Oyun sayfası sorguları (in-process): 12 sorgu, 6 ms SQL. Bileşen başına (önce): liderlik 11 ms, oyun 7 ms, hediye kutusu 5 ms, düzen ~13 ms.

### Lighthouse (mobil, yavaş 4G simülasyonu)

| Sayfa | Puan | LCP | FCP | TBT | CLS | Boyut / istek |
| --- | --- | --- | --- | --- | --- | --- |
| Ana sayfa (önce → sonra) | 71 → **84** | 5,7 → **3,4 s** | 2,5 → 2,6 s | 80 → 30 ms | 0 | 775 → **309 KB** / 63 |
| Giriş | 76 → **92** | 6,5 → **3,2 s** | 1,7 s | 10 ms | 0 | 1.043 → **446 KB** / 23 |
| Oyun sayfası | 76 → **91** | 6,6 → **3,4 s** | 1,8 → 1,9 s | 20 → 10 ms | 0 | 1.044 → **447 KB** / 24 |

LCP hâlâ 2,5 sn hedefinin üstünde (yavaş 4G'de CSS + Livewire/Flux betikleri ~260 KB). Daha fazlası için Livewire/Flux betiğinin boyutu belirleyici; kodu karmaşıklaştıracağından dokunulmadı. Canlıda gzip/brotli ve önbellek (§7) gerçek telefonlarda bu değeri düşürür.

### OPcache (Herd FPM, 8.5)

İsabet %99,87; 1.097 betik; 33,5 MB kullanılan / 90,5 MB boş; interned 7,2 / 8 MB.

## 6. Önerilen veritabanı indeksleri (UYGULANMADI)

EXPLAIN (salt okunur, `tourdle_loadtest`): oyun kaydı (`user_id, word_id` UNIQUE → const), istatistik (`user_id` → ref, 71 satır + filesort), sınıf sonuçları (`word_id` → ref), hediye kutusu (`user_id, opened_on` UNIQUE → ref). Tam tarama yapan iki sorgu bugünkü boyutta < 1 ms:

```sql
-- Liderlik tablosu (users ALL + filesort). Öğrenci sayısı binleri geçerse:
CREATE INDEX users_leaderboard_index ON users (is_teacher, total_points, id);

-- Öğrenci istatistiği/seri (filesort). Oyun kaydı on binleri geçerse:
CREATE INDEX game_logs_user_daily_index ON game_logs (user_id, is_catch_up, game_date);

-- words: DATE(publish_date) = ? indeks kullanamıyor; tablo yılda ~365 satır.
-- İndeks yerine sorgu publish_date BETWEEN gün başı AND gün sonu olarak yazılabilir.
```

Önceki denetimden bekleyen karar: `game_logs (user_id, game_date)` UNIQUE kısıtı (geliştirme veritabanında 251205021 için 28 ve 29 Ekim'de tekrar eden kayıtlar vardı; silinmedi). Bu konu sıradaki "Hata ve Hile Denetimi"nde ele alınacak.

## 7. Canlıya geçiş talimatı (adım adım)

1. **Yedek al**: veritabanı (`mysqldump --single-transaction`), `.env`, `storage/app`.
2. **PHP sürümü**: hosting panelinden (cPanel "MultiPHP Manager" / Plesk "PHP Settings") ya da sunucuda `php8.5-fpm` kur → siteyi **8.5**'e al (yoksa **8.4**). Gerekli eklentiler: `mbstring, intl, pdo_mysql, gd (WebP), openssl, ctype, fileinfo, bcmath, tokenizer, xml, zip, opcache`. **Xdebug kapalı.**
3. **php.ini / OPcache** (8.5'te OPcache gömülüdür; `zend_extension=opcache.so` satırı varsa kaldırın):
   ```ini
   opcache.enable=1
   opcache.memory_consumption=128
   opcache.interned_strings_buffer=16
   opcache.max_accelerated_files=10000
   opcache.validate_timestamps=1      ; deploy sonrası FPM yeniden başlatılamıyorsa 1
   opcache.revalidate_freq=60
   ; FPM her deploy'da yeniden başlatılabiliyorsa: validate_timestamps=0 (daha hızlı;
   ; yeniden başlatmayı unutmak eski kodun çalışmasına yol açar)
   realpath_cache_size=4096K
   realpath_cache_ttl=600
   display_errors=Off
   log_errors=On
   memory_limit=256M
   ```
   JIT ile uğraşmayın (bu tür uygulamaya katkısı yok).
4. **PHP-FPM (VPS ise)**: bir işçinin belleğini ölçün (`ps -o rss= -C php-fpm8.5`, ~40–60 MB) → `pm.max_children = (PHP'ye ayrılan RAM × 0,8) / işçi belleği` (ör. 2 GB → ~25–30), `pm = dynamic`, `pm.max_requests = 500`, `pm.status_path = /fpm-status` (sadece iç ağdan) ile "max children reached" sayacını izleyin. `pm.max_children` MySQL `max_connections` değerini geçmemeli.
   **Paylaşımlı hosting ise**: "Entry processes" (eşzamanlı PHP süreci) sınırını öğrenin; 20–30 ise gece yarısı 100 kişide 508 "Resource Limit Reached" görülebilir. Bu rapordaki düzeltmeler istek süresini kısalttı; oturum süresi 1 hafta olduğundan gece yarısı giriş yükü kalkar.
5. **Kod**: `git pull` → `composer install --no-dev --optimize-autoloader --classmap-authoritative` → `npm ci && npm run build` (ya da `public/build`'i derleyip yükleyin) → `php artisan migrate --force` → `php artisan optimize` (config/route/view/event önbelleği; ölçüm: sayfa başına ~1,5–2 ms).
6. **`.env` (canlı)**: `APP_ENV=production`, `APP_DEBUG=false`, güçlü `APP_KEY`, `APP_URL=https://…`, `SESSION_LIFETIME=10080`, `SESSION_SECURE_COOKIE=true`, `LOG_LEVEL=warning`, `TOURDLE_TEST_TOOLS=false`, isteğe bağlı `BCRYPT_ROUNDS=10` (OWASP alt sınırı; giriş ~4 kat hızlı — senin kararın).
7. **Web sunucusu**: kök dizin sadece `public/`. Apache: `public/.htaccess` önbellek ve sıkıştırma kurallarını içerir (`mod_headers`, `mod_expires`, `mod_deflate` açık olmalı). nginx:
   ```nginx
   location /build/ { expires 1y; add_header Cache-Control "public, max-age=31536000, immutable"; }
   location ~* \.(png|webp|svg|ico)$ { expires 30d; }
   gzip on; gzip_types text/css application/javascript application/json image/svg+xml;
   ```
8. **Zamanlayıcı**: `* * * * * cd /yol && php artisan schedule:run >> /dev/null 2>&1` (demo oyuncular, saat başı :17 temizlik).
9. **Kontrol listesi**: giriş → oyun → tahmin → sonuç kartı → kelime defteri → market; `storage/logs/laravel.log`'da yeni uyarı yok; `php -v` 8.5; `php -i | grep opcache.enable` On; tarayıcıda `build/assets/*.js` yanıtında `Cache-Control: … immutable`.
10. **Geri dönüş**: panelden eski PHP sürümünü seçin (kod 8.4'te de testli; `platform.php 8.4.0` olduğu için `composer install` 8.4'te de çalışır), `php artisan optimize:clear`, gerekirse önceki commit'e `git checkout` + `composer install --no-dev -o`. Veritabanı şeması bu denetimde değişmedi, geri alınacak migration yok.

## 8. Test kapsamı

| | Başlangıç | Bitiş |
| --- | --- | --- |
| PHP testleri | 528 geçti, 8 atlandı | **589 geçti**, 8 atlandı (5.904 doğrulama) |
| PHP satır kapsamı (`app/`) | %93,2 | **%100** |
| PHP satır kapsamı (`app`, `routes`, `database`, `bootstrap/app.php`) | %90,82 (2.078/2.288) | **%100** (2.286/2.286) |
| JS testleri | yok | **27** (Vitest + jsdom) |
| JS kapsamı (`app.js`, `speech.js`, `game-input.js`) | — | satır/dal/fonksiyon **%100** |

Atlanan 8 test: Fortify'ın kapalı özellikleri (e-posta doğrulama, e-postayla şifre sıfırlama) — öğrencilerin e-postası yok.

**Kapsam dışı satırlar (gerekçeli)**

| Dosya:Satır | Gerekçe |
| --- | --- |
| `app/Models/GiftBox.php` `rewardFor()` son `return` | Ödül tabloları toplamı 100 iken ulaşılamaz; toplamlar ve 1/100 sınırları testli |
| `app/Actions/SimulateDemoPlayer.php` `attemptsToWin()` son `return` | Aynı gerekçe (deneme olasılıkları toplamı 100, testli) |
| `resources/js/result-card-image.js` | Sadece canvas çizimi (paylaşım kartı resmi); ekran görüntüsüyle doğrulandı |
| `resources/js/liquid-trail.js` | Sadece canvas animasyonu (hediye kutusu ışığı) |

DAL_KAPSAMI_YER_TUTUCU

MUTASYON_YER_TUTUCU

**Tekrarlanabilirlik**: TEKRAR_YER_TUTUCU

HTML kapsam raporu: `coverage/index.html` (PHP, `--coverage-html coverage/`) ve `coverage/js/index.html` (Vitest); `coverage/` `.gitignore`'da.

## 9. Okunan / atlanan dosyalar

**Okunan (tamamı)**: `composer.json`, `composer.lock` (paket/PHP aralıkları), `phpunit.xml`, `public/.htaccess`, `public/index.php`, `.github/workflows/{tests,lint}.yml`, `bootstrap/app.php`, `config/{app,session,database,fortify,hashing,tourdle}.php`, `routes/{web,console,settings}.php`, `app/**` (Actions, Concerns, Console/Commands, Enums, Listeners, Livewire, Models, Providers), `database/migrations/*`, `database/seeders/*`, `database/factories/*`, `resources/js/*.js`, `resources/views/**` (oyun, liderlik, düzenler, kafa bölümü, bileşenler; string fonksiyonu ve görsel taraması tüm görünümlerde), Herd FPM ve PHP ini ayarları.
**Yok**: `.user.ini`, `php.ini` (projede), Dockerfile, deploy betiği, nginx/Apache sanal sunucu dosyası (canlı sunucuya ait).
**Atlanan**: `vendor/` (yalnızca Livewire/Flux'ın modal ve navigate kodu incelendi), `node_modules/`, `resources/views/flux/icon/*` (Flux'ın ikon şablonları), `public/build` (derleme çıktısı).

## 10. Commit listesi

COMMITLER_YER_TUTUCU

## 11. Doğrulanamayanlar / bekleyenler

- **Canlı sunucu bilgisi yok**: PHP sürüm seçenekleri, FPM/entry-process sınırı ve web sunucusu öğrenilmeden §7'deki sayılar tahmindir.
- **Docker yok**: hedef sürüm resmi `php:8.5-cli` imajında değil, Herd'in 8.5.12'sinde doğrulandı.
- **PCOV yok**: kapsam Xdebug ile ölçüldü (CI'da PCOV).
- **Gerçek telefon**: Lighthouse simülasyonu; gerçek cihazda LCP ölçülmedi.
- **SPX profiler**: kurulu değil; Xdebug profiler (CLI) kullanıldı.
- **bcrypt maliyeti** (P7) ve **indeksler** (§6) senin kararını bekliyor.
