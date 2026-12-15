<div class="motion-control" x-data="motionControl()">
    <span x-text="fullMotion ? 'Animasi situs aktif' : 'Animasi mengikuti pengaturan perangkat'">Animasi situs aktif</span>
    <button
        type="button"
        x-bind:aria-pressed="String(fullMotion)"
        aria-pressed="true"
        x-on:click="toggle()"
        x-text="fullMotion ? 'Ikuti pengaturan perangkat' : 'Aktifkan animasi'"
    >Ikuti pengaturan perangkat</button>
</div>
