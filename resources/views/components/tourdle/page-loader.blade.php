{{-- Sayfa geçişlerinde (wire:navigate) ve form gönderiminde 250ms'den uzun süren yüklemelerde görünür. --}}
<div
    data-page-loader
    hidden
    role="status"
    aria-live="polite"
    class="fixed inset-0 z-[100] flex flex-col items-center justify-center gap-6 bg-white/75 backdrop-blur-sm dark:bg-zinc-950/75"
>
    <div class="loader-3d"></div>
    <span class="text-xs font-bold uppercase tracking-[0.3em] text-[#003366] dark:text-[#FFCC00]">Yükleniyor</span>
</div>
