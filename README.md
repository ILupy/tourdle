# Tourdle

ÇOMÜ Ayvacık MYO öğrencileri için günlük turizm İngilizcesi kelime oyunu
(Laravel 13, Livewire 4, Flux, Tailwind 4, Pest 4).

## Gereksinimler

- PHP 8.4 veya 8.5 (`composer.json`: `php ^8.4`; lokalde Herd ile `herd isolate 8.5`)
- MySQL 8 (geliştirme), Node 22
- Kurulum: `composer setup`

## Testler

Testler **sadece** bellekteki SQLite test veritabanında çalışır (`phpunit.xml`:
`DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`). Geliştirme ya da canlı
veritabanına bağlanmazlar; `.env` içindeki MySQL ayarları testlerde kullanılmaz.
`tests/Feature/MigrationsTest.php` bu yüzden önce bağlantının `:memory:` olduğunu doğrular.

| Komut | Ne yapar |
| --- | --- |
| `composer test` | Pint biçim kontrolü + tüm PHP testleri (Pest) |
| `composer test:coverage` | PHP testleri + satır kapsamı (en az %100) |
| `npm test` | JavaScript testleri (Vitest + jsdom) |
| `npm run test:coverage` | JavaScript testleri + kapsam (en az %100) |
| `composer analyse` | PHPStan / Larastan, seviye 6 |
| `composer compat` | PHPCompatibility: PHP 8.4 ve sonrası |
| `composer lint:php` | Tüm PHP dosyalarında `php -l` |
| `composer rector -- --dry-run` | Rector'ın önereceği yükseltmeleri gösterir |
| `composer ci:check` | Lint + uyumluluk + statik analiz + testler |

### Kapsam ölçümü (lokal)

Kapsam için PCOV ya da Xdebug gerekir (CI'da PCOV kullanılır). Herd'de ikisi de
yüklü değildir; Herd uygulamasıyla gelen ücretsiz Xdebug eklentisi sadece bu
komut için yüklenebilir:

```bash
X=/Applications/Herd.app/Contents/Resources/xdebug/xdebug-85-arm64.so
herd php -d zend_extension=$X -d xdebug.mode=coverage vendor/bin/pest --coverage --min=100
# HTML rapor: ... --coverage-html coverage/  (coverage/ .gitignore'da)
```

Kapsam `app/`, `routes/`, `database/` ve `bootstrap/app.php` için ölçülür.
Bilerek kapsam dışı bırakılan satırlar (`@codeCoverageIgnore`, gerekçe yanında):

- `app/Models/GiftBox.php` `rewardFor()` sonu ve `app/Actions/SimulateDemoPlayer.php`
  `attemptsToWin()` sonu: olasılık tabloları toplamı 100 olduğu için ulaşılamaz
  (toplamlar `RemainingBranchesTest` içinde testlidir).
- JavaScript: `resources/js/result-card-image.js` ve `resources/js/liquid-trail.js`
  yalnızca canvas çizimidir (`vitest.config.js`).

### Yük testi (sadece lokal)

`k6` ile, ayrı bir yük testi veritabanına (`tourdle_loadtest`) karşı yapılır;
ayrıntılar ve sonuçlar `PHP_PERFORMANS_RAPORU.md` içindedir. Canlıya yük testi
yapılmaz.

## Görseller

- Piksel çizimler: `npm run build:pixel` (`resources/pixel/`).
- Sayfalarda gösterilen küçük WebP'ler: `composer images`
  (`public/images/*.png` asıllarından).
# tourdle
