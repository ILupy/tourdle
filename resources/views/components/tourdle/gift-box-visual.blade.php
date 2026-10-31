@props(['tier' => 'normal'])

{{-- 3D hediye kutusu. Üst bileşenin Alpine "state" değerine göre sallanır ve kapağı havalanır. --}}
<div {{ $attributes->class('gift3d') }} data-tier="{{ $tier }}" data-state="ready" x-bind:data-state="state">
    <div class="gift3d-shadow"></div>
    <div class="gift3d-floor">
        <div class="gift3d-box">
            <div class="gift3d-face gift3d-top"></div>
            <div class="gift3d-face gift3d-left"></div>
            <div class="gift3d-face gift3d-right"></div>
            <div class="gift3d-lid">
                <div class="gift3d-face gift3d-lid-top"></div>
                <div class="gift3d-face gift3d-lid-left"></div>
                <div class="gift3d-face gift3d-lid-right"></div>
                <div class="gift3d-bow"><span></span><span></span><i></i></div>
            </div>
        </div>
    </div>
</div>
