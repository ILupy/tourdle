<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white antialiased dark:bg-zinc-950">
        <div class="grid min-h-svh lg:grid-cols-2">
            {{-- Marka paneli --}}
            <aside class="relative hidden overflow-hidden bg-[#001a33] p-10 text-white lg:flex lg:flex-col">
                <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,rgba(29,111,184,0.5),transparent_60%),radial-gradient(ellipse_at_bottom_left,rgba(255,204,0,0.15),transparent_55%)]"></div>

                <a href="{{ route('home') }}" class="relative">
                    <img src="{{ asset('images/wordmark-dark.png') }}" alt="Tourdle" class="h-10 w-auto">
                </a>

                <div class="relative my-auto">
                    <img src="{{ asset('images/tordi-800.png') }}" alt="Tordi" class="h-56 w-auto drop-shadow-2xl">
                    <h2 class="mt-8 max-w-md text-4xl font-black leading-tight tracking-tight">
                        Her gün bir <span class="text-[#FFCC00]">turizm kelimesi.</span>
                    </h2>
                    <p class="mt-4 max-w-md text-blue-100/80">
                        Otel, restoran ve seyahat İngilizcesini oynayarak öğren. Kelimeyi bul, <x-tourdle.pixel-icon name="shell" /> Shells topla, sınıfınla yarış.
                    </p>
                </div>

                <p class="relative text-xs text-blue-100/50">ÇOMÜ Ayvacık Meslek Yüksekokulu · Turizm İngilizcesi</p>
            </aside>

            {{-- Form --}}
            <main class="flex flex-col items-center justify-center px-5 py-10 sm:px-10">
                <a href="{{ route('home') }}" class="mb-8 flex flex-col items-center gap-2 lg:hidden">
                    <img src="{{ asset('images/tordi-800.png') }}" alt="" class="h-20 w-auto">
                    <img src="{{ asset('images/wordmark-light.png') }}" alt="Tourdle" class="block h-8 w-auto dark:hidden">
                    <img src="{{ asset('images/wordmark-dark.png') }}" alt="Tourdle" class="hidden h-8 w-auto dark:block">
                </a>

                <div class="w-full max-w-sm">
                    {{ $slot }}
                </div>
            </main>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
        @livewireScripts
        <x-tourdle.page-loader />
    </body>
</html>
