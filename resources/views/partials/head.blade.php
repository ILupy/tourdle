<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>
    {{ filled($title ?? null) ? $title.' - '.config('app.name', 'Laravel') : config('app.name', 'Laravel') }}
</title>

<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
<link rel="icon" href="{{ asset('favicon-32.png') }}" type="image/png" sizes="32x32">
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
<meta name="theme-color" content="#003366">

{{-- Ana ekrana eklenince adres çubuğu olmadan, uygulama gibi açılır --}}
<link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="Tourdle">
<meta name="apple-mobile-web-app-status-bar-style" content="default">

{{-- Bağlantı paylaşıldığında (WhatsApp vb.) görünen önizleme --}}
<meta name="description" content="Tourdle: ÇOMÜ Ayvacık MYO öğrencileri için her gün bir turizm ve otelcilik İngilizcesi kelimesi. Tahmin et, öğren, Shells topla!">
<meta property="og:type" content="website">
<meta property="og:site_name" content="Tourdle">
<meta property="og:title" content="{{ filled($title ?? null) ? $title.' · Tourdle' : 'Tourdle · Günün Turizm Kelimesi' }}">
<meta property="og:description" content="Her gün bir turizm kelimesi. Tordi'yle tahmin et, öğren, sınıfınla yarış!">
<meta property="og:image" content="{{ asset('images/tordi-800.png') }}">
<meta property="og:url" content="{{ url()->current() }}">
<meta name="twitter:card" content="summary">

<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600&display=swap" rel="stylesheet" />

{{-- Renk körü modu cihazda saklanır; sayfa çizilmeden uygulanır ki renkler bir an bile yanlış görünmesin --}}
<script>
    try { document.documentElement.classList.toggle('colorblind', localStorage.getItem('tourdle.colorblind') === '1'); } catch (error) {}
</script>

@vite(['resources/css/app.css', 'resources/js/app.js'])
@livewireStyles
@fluxAppearance
