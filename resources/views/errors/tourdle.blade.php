<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head', ['title' => $title])
    </head>
    <body class="min-h-screen bg-[#001a33] text-white antialiased">
        <div class="pointer-events-none fixed inset-0 bg-[radial-gradient(ellipse_at_top_right,rgba(29,111,184,0.45),transparent_55%),radial-gradient(ellipse_at_bottom_left,rgba(255,204,0,0.12),transparent_50%)]"></div>

        <main class="relative flex min-h-screen flex-col items-center justify-center px-6 py-12 text-center">
            <div class="relative">
                <img src="{{ asset('images/tordi-800.png') }}" alt="Tordi" class="h-40 w-auto animate-tordi-wiggle drop-shadow-2xl">
                <span class="absolute -right-6 -top-2 rounded-2xl rounded-bl-sm bg-white p-1.5 shadow-xl"><x-tourdle.pixel-icon :name="$icon ?? 'question'" :inline="false" /></span>
            </div>

            <div class="mt-6 text-7xl font-black tracking-tight text-[#FFCC00]">{{ $code }}</div>
            <h1 class="mt-2 text-2xl font-black sm:text-3xl">{{ $title }}</h1>
            <p class="mt-3 max-w-md text-blue-100/80">{{ $message }}</p>

            <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                <a href="{{ $actionUrl ?? url('/') }}" class="rounded-2xl bg-[#FFCC00] px-6 py-3 font-black text-[#002447] shadow-lg transition hover:-translate-y-0.5 hover:bg-yellow-300">{{ $actionLabel ?? 'Ana sayfaya dön' }}</a>
                @if (! empty($showBack))
                    <a href="javascript:history.back()" class="rounded-2xl px-6 py-3 font-bold text-white ring-1 ring-white/25 transition hover:bg-white/10">← Geri git</a>
                @endif
            </div>
        </main>
    </body>
</html>
