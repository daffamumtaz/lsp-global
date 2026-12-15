@props(['compact' => false, 'placeholder' => null])
<form
    action="/skema-sertifikasi"
    method="get"
    role="search"
    aria-label="{{ $compact ? 'Pencarian skema di header' : 'Pencarian skema di Beranda' }}"
    class="search-field {{ $compact ? 'search-field-compact' : 'search-field-hero' }}"
>
    <label>
        <span class="sr-only">Cari skema sertifikasi</span>
        <input
            name="q"
            type="search"
            autocomplete="off"
            placeholder="{{ $placeholder ?? ($compact ? 'Cari skema…' : 'Cari Skema, cth: Data Analyst') }}"
        >
    </label>
    <button type="submit" aria-label="Cari skema sertifikasi">
        <x-heroicon-o-magnifying-glass aria-hidden="true" class="search-icon" />
    </button>
</form>
