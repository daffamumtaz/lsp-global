<div
    class="tuk-map-wrapper"
    x-data="tukMap()"
    x-effect="syncEntries(mapEntries)"
    @keydown="onKeyDown($event)"
    @tuk-map-reset.window="if ($event.detail?.id === id) resetView()"
>
    <template x-if="unavailable">
        <p role="status" class="dir-map-status">Peta tidak tersedia. Silakan gunakan daftar TUK.</p>
    </template>

    <div
        x-show="!unavailable"
        x-ref="mapEl"
        class="tuk-map-canvas"
        role="region"
        aria-label="Peta lokasi TUK Indonesia"
    ></div>

    <p class="tuk-map-message" role="status" x-show="failed" x-cloak>
        Latar peta tidak dapat dimuat. Titik lokasi dan daftar TUK tetap dapat digunakan.
    </p>
</div>
