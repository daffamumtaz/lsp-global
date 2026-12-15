@php
    $levelText = ((int) ($scheme['level'] ?? 0)) > 0 ? (string) $scheme['level'] : 'Belum ditetapkan';
    $methodsText = \App\Support\SchemeCatalog::formatMethods($scheme['methods'] ?? []);
    $price = $scheme['price'] ?? null;
    $priceText = \App\Support\SchemeCatalog::formatPrice($price);
    $units = is_array($scheme['units'] ?? null) ? $scheme['units'] : [];
    $heroBg = json_encode((string) ($scheme['thumbnail'] ?? ''), JSON_UNESCAPED_SLASHES);
@endphp
<x-layouts.public
    :title="$scheme['name'].' | LSP TIK Global'"
    :description="'Informasi skema '.$scheme['name'].', unit kompetensi, dan persyaratan sertifikasi.'"
    current-page="schemes"
    :scheme-name="$scheme['name']"
    :landing="$landing"
>
    @push('scripts')
        <script src="{{ \App\Support\PublicAsset::versioned('js/public/scheme-tabs.js') }}" defer></script>
    @endpush

    <main id="main" class="bg-white">
        <section
            class="scheme-detail-hero"
            style="background-image: url({{ $heroBg }})"
            aria-labelledby="scheme-title"
        >
            <div class="scheme-detail-hero-inner">
                <a class="scheme-detail-back" href="{{ $backHref }}">← Kembali ke daftar skema</a>
                <h1 id="scheme-title">{{ $scheme['name'] }}</h1>
                <p class="scheme-detail-category">{{ $scheme['category'] ?? '' }}</p>
                <dl class="scheme-detail-metadata">
                    <div>
                        <dt class="scheme-meta-label">
                            <span>Level KKNI</span>
                            <x-public.scheme-guide-tooltip guide="level-kkni" id="tooltip-level-kkni" />
                        </dt>
                        <dd>{{ $levelText }}</dd>
                    </div>
                    <div>
                        <dt class="scheme-meta-label">
                            <span>Jenis skema</span>
                            <x-public.scheme-guide-tooltip guide="jenis-skema" id="tooltip-jenis-skema" />
                        </dt>
                        <dd>{{ $scheme['type'] ?? 'Okupasi' }}</dd>
                    </div>
                    <div>
                        <dt class="scheme-meta-label">
                            <span>Status lisensi</span>
                            <x-public.scheme-guide-tooltip guide="status-lisensi" id="tooltip-status-lisensi" />
                        </dt>
                        <dd>{{ $scheme['licenseStatus'] ?? 'Skema Okupasi Nasional' }}</dd>
                    </div>
                    <div>
                        <dt class="scheme-meta-label">Metode pelaksanaan</dt>
                        <dd>{{ $methodsText !== '' ? $methodsText : 'Belum ditetapkan' }}</dd>
                    </div>
                    <div>
                        <dt class="scheme-meta-label">Unit kompetensi</dt>
                        <dd>{{ count($units) }} unit</dd>
                    </div>
                </dl>
                <div class="scheme-detail-actions">
                    <p
                        class="{{ $price === null ? 'scheme-detail-price-missing' : 'scheme-detail-price' }}"
                        aria-label="Biaya sertifikasi"
                    >{{ $priceText }}</p>
                    <a
                        href="{{ $registrationUrl }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="scheme-primary"
                    >
                        Daftar Sekarang <span aria-hidden="true">↗</span><span class="sr-only">{{ str_starts_with($registrationUrl, 'https://wa.me/') ? ' melalui WhatsApp' : '' }} (tab baru)</span>
                    </a>
                    @if ($documentUrl)
                        <a
                            href="{{ $documentUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="scheme-secondary"
                        >
                            Lihat Dokumen Skema <span aria-hidden="true">↗</span><span class="sr-only"> (tab baru)</span>
                        </a>
                    @endif
                </div>
            </div>
        </section>

        <div class="scheme-detail-content">
            <x-public.scheme-detail-tabs
                :headings="$sections"
                :units="$units"
                :basic-requirements="$scheme['basicRequirements'] ?? []"
                :administrative-requirements="$scheme['administrativeRequirements'] ?? []"
            />
        </div>
    </main>
</x-layouts.public>
