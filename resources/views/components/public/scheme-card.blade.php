@props(['scheme', 'href' => null])
@php
    $methods = \App\Support\SchemeCatalog::formatMethods($scheme['methods'] ?? []);
    $level = (int) ($scheme['level'] ?? 0);
    $unitCount = count($scheme['units'] ?? []);
    $priceText = \App\Support\SchemeCatalog::formatPrice($scheme['price'] ?? null);
    $targetHref = $href ?? url('/skema-sertifikasi/'.rawurlencode((string) $scheme['slug']));
@endphp
<a href="{{ $targetHref }}" class="scheme-card" aria-label="Lihat detail {{ $scheme['name'] }}">
    <img src="{{ $scheme['thumbnail'] }}" alt="" width="400" height="108" class="scheme-thumbnail">
    <div class="scheme-card-body">
        <div class="scheme-card-heading">
            <h3>{{ $scheme['name'] }}</h3>
            <p class="scheme-category">{{ $scheme['category'] ?? '' }}</p>
        </div>
        <ul class="scheme-card-meta">
            <li><x-heroicon-o-trophy aria-hidden="true" /><span>{{ $level > 0 ? "Level {$level} KKNI" : 'Level belum ditetapkan' }}</span></li>
            <li><x-heroicon-o-building-office aria-hidden="true" /><span>{{ $methods !== '' ? $methods : 'Metode belum ditetapkan' }}</span></li>
            <li><x-heroicon-o-clipboard-document-list aria-hidden="true" /><span>{{ $unitCount }} Unit</span></li>
            <li><x-heroicon-o-academic-cap aria-hidden="true" /><span>Skema {{ $scheme['type'] ?? 'Okupasi' }}</span></li>
        </ul>
        <div class="scheme-card-bottom">
            <p>{{ $priceText }}</p>
            <span class="scheme-primary" aria-hidden="true">Lihat detail →</span>
        </div>
    </div>
</a>
