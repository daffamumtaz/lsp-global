@php
    $seo = $copy['seo'] ?? [];
    $hero = $copy['hero'] ?? [];
    $tukCopy = $copy['tuk'] ?? [];
    $assessorCopy = $copy['assessor'] ?? [];
    $dirCopy = $copy['directory'] ?? [];
    $flowCopy = $copy['flow'] ?? [];
    $tukColumns = [
        ['key' => 'name', 'label' => $tukCopy['name'] ?? 'Nama TUK'],
        ['key' => 'code', 'label' => $tukCopy['code'] ?? 'Kode TUK'],
        ['key' => 'kind', 'label' => $tukCopy['kind'] ?? 'Jenis TUK'],
        ['key' => 'address', 'label' => $tukCopy['address'] ?? 'Alamat'],
    ];
    $assessorColumns = [
        ['key' => 'name', 'label' => $assessorCopy['name'] ?? 'Nama Asesor'],
        ['key' => 'certificate', 'label' => $assessorCopy['certificate'] ?? 'Nomor Sertifikat (MET)'],
        ['key' => 'field', 'label' => $assessorCopy['field'] ?? 'Bidang'],
    ];
@endphp
<x-layouts.public
    :title="$seo['title'] ?? 'Informasi | LSP TIK Global'"
    :description="$seo['description'] ?? ''"
    current-page="information"
    :landing="$landing"
>
    @push('styles')
        <link rel="stylesheet" href="{{ \App\Support\PublicAsset::versioned('vendor/leaflet/leaflet.css') }}">
        <link rel="stylesheet" href="{{ \App\Support\PublicAsset::versioned('vendor/leaflet/MarkerCluster.css') }}">
    @endpush

    @push('scripts')
        <script src="{{ \App\Support\PublicAsset::versioned('vendor/leaflet/leaflet.js') }}" defer></script>
        <script src="{{ \App\Support\PublicAsset::versioned('vendor/leaflet/leaflet.markercluster.js') }}" defer></script>
        <script src="{{ \App\Support\PublicAsset::versioned('js/public/information.js') }}" defer></script>
    @endpush

    <main id="main">
        <x-public.internal-hero
            white
            id="information-title"
            :title="$hero['title'] ?? 'Informasi'"
        >{{ $hero['description'] ?? 'Temukan lokasi uji kompetensi terdekat, tim asesor berpengalaman, dan panduan langkah sertifikasi bersama LSP TIK Global.' }}</x-public.internal-hero>

        <section id="tuk" class="info-section" aria-labelledby="tuk-title">
            <div class="info-inner">
                <div class="info-heading">
                    <h2 id="tuk-title">{{ $tukCopy['title'] ?? 'Tempat Uji Kompetensi (TUK)' }}</h2>
                    @if (! empty($tukCopy['description']))
                        <p>{{ $tukCopy['description'] }}</p>
                    @endif
                </div>

                <x-public.directory-table
                    id="tuk"
                    :title="$tukCopy['directory_title'] ?? 'TUK'"
                    :entries="$tukEntries"
                    :tuks="$tukEntries"
                    filter-key="kind"
                    :filter-label="$tukCopy['filter_label'] ?? 'Jenis TUK'"
                    :all-filter="$tukCopy['all_filter'] ?? 'Semua jenis TUK'"
                    :search-placeholder="$tukCopy['search_placeholder'] ?? 'Nama, kode, jenis, atau alamat…'"
                    :copy="$dirCopy"
                    :columns="$tukColumns"
                />
            </div>
        </section>

        <section id="asesor" class="info-section info-alternate" aria-labelledby="assessor-title">
            <div class="info-inner">
                <div class="info-heading">
                    <h2 id="assessor-title">{{ $assessorCopy['title'] ?? 'Asesor Kompetensi' }}</h2>
                    @if (! empty($assessorCopy['description']))
                        <p>{{ $assessorCopy['description'] }}</p>
                    @endif
                </div>

                <x-public.directory-table
                    id="asesor"
                    :title="$assessorCopy['directory_title'] ?? 'Asesor'"
                    :entries="$assessors"
                    filter-key="field"
                    :filter-label="$assessorCopy['filter_label'] ?? 'Bidang'"
                    :all-filter="$assessorCopy['all_filter'] ?? 'Semua bidang'"
                    :search-placeholder="$assessorCopy['search_placeholder'] ?? 'Nama, nomor sertifikat, atau bidang…'"
                    :copy="$dirCopy"
                    :columns="$assessorColumns"
                />
            </div>
        </section>

        <section id="alur-asesmen" class="info-section" aria-labelledby="flow-title">
            <div class="info-inner">
                <x-public.certification-stepper
                    :process="$process"
                    :copy="$flowCopy"
                    heading-id="flow-title"
                />
            </div>
        </section>
    </main>
</x-layouts.public>
