@php
    $hero = $sections['about_hero'] ?? [];
    $visionHeading = $sections['about_vision'] ?? ['title' => 'Visi', 'subtitle' => ''];
    $missionHeading = $sections['about_mission'] ?? ['title' => 'Misi', 'subtitle' => ''];
    $structureHeading = $sections['about_structure'] ?? ['title' => 'Struktur Organisasi', 'subtitle' => ''];
    $legalHeading = $sections['about_legal'] ?? ['title' => 'Lisensi & Legalitas', 'subtitle' => ''];
    $profile = $content['profile'] ?? [];
    $vision = $content['vision'] ?? [];
    $certificates = is_array($content['certificates'] ?? null) ? $content['certificates'] : [];
@endphp
<x-layouts.public
    title="Tentang Kami | LSP TIK Global"
    description="Profil perusahaan, visi dan misi, struktur, serta lisensi LSP TIK Global."
    current-page="about"
    :landing="$landing"
>
    @push('scripts')
        <script src="{{ \App\Support\PublicAsset::versioned('js/public/gallery-viewer.js') }}" defer></script>
        <script src="{{ \App\Support\PublicAsset::versioned('js/public/organization-chart.js') }}" defer></script>
    @endpush

    <main id="main">
        <x-public.internal-hero
            white
            id="about-title"
            :title="$hero['title'] ?? 'Tentang Kami'"
        >{{ $hero['subtitle'] ?? '' }}</x-public.internal-hero>

        <section id="tentang-kami" class="about-profile" aria-labelledby="profile-title">
            <div class="about-profile-inner">
                <x-public.profile-collage :photos="$profile['photo_urls'] ?? []" />
                <div class="about-profile-copy">
                    <h2 id="profile-title">{{ $profile['hook'] ?? '' }}</h2>
                    @if (! empty($profile['description']))
                        <div class="about-profile-text">{!! $profile['description'] !!}</div>
                    @endif
                </div>
            </div>
        </section>

        <section id="visi-misi" class="about-vision" aria-labelledby="vision-title">
            <div class="about-section-inner">
                <h2 id="vision-title" class="about-section-title">{{ $vision['hook'] ?? '' }}</h2>
                <div class="about-vision-cards">
                    <article class="about-quote-card">
                        <img src="{{ asset('figma/quote-mark.svg') }}" alt="" width="101" height="77" class="about-quote-icon">
                        <div class="about-quote-content">
                            <h3>{{ $visionHeading['title'] ?? 'Visi' }}</h3>
                            @if (! empty($visionHeading['subtitle']))
                                <p>{{ $visionHeading['subtitle'] }}</p>
                            @endif
                            <div class="about-rich-text">{!! $vision['vision'] ?? '' !!}</div>
                        </div>
                    </article>

                    <article class="about-quote-card">
                        <img src="{{ asset('figma/quote-mark.svg') }}" alt="" width="101" height="77" class="about-quote-icon">
                        <div class="about-quote-content">
                            <h3>{{ $missionHeading['title'] ?? 'Misi' }}</h3>
                            @if (! empty($missionHeading['subtitle']))
                                <p>{{ $missionHeading['subtitle'] }}</p>
                            @endif
                            <div class="about-rich-text">{!! $vision['mission'] ?? '' !!}</div>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <section id="struktur" class="about-structure" aria-labelledby="structure-title">
            <div class="about-section-inner">
                <div class="about-structure-heading">
                    <h2 id="structure-title">{{ $structureHeading['title'] ?? 'Struktur Organisasi' }}</h2>
                    @if (! empty($structureHeading['subtitle']))
                        <p>{{ $structureHeading['subtitle'] }}</p>
                    @endif
                </div>
                <div class="about-structure-image-wrap">
                    <x-public.organization-chart :nodes="$organizationNodes" />
                </div>
            </div>
        </section>

        <section id="lisensi" class="about-legal" aria-labelledby="legal-title">
            <div class="about-section-inner">
                <div class="about-legal-heading">
                    <h2 id="legal-title" class="about-section-title">{{ $legalHeading['title'] ?? 'Lisensi & Legalitas' }}</h2>
                    @if (! empty($legalHeading['subtitle']))
                        <p>{{ $legalHeading['subtitle'] }}</p>
                    @endif
                </div>

                <div class="about-license-cards" x-data>
                    @forelse ($certificates as $cert)
                        @php
                            $imageUrl = $cert['image_url'] ?? null;
                            $fallback = $cert['fallback_image'] ?? null;
                            $src = $imageUrl ?: ($fallback ? '/figma/'.$fallback : null);
                            $title = (string) ($cert['title'] ?? '');
                            $number = (string) ($cert['number'] ?? '');
                            $description = (string) ($cert['description'] ?? '');
                        @endphp
                        @if ($src)
                            @php
                                $viewerItem = [
                                    'activity' => [
                                        'id' => $src,
                                        'title' => $title,
                                        'description' => $description,
                                        'year' => 0,
                                        'date' => null,
                                        'location' => '',
                                        'media' => [],
                                    ],
                                    'media' => [
                                        'id' => $src,
                                        'type' => 'photo',
                                        'src' => $src,
                                        'thumbnail' => $src,
                                        'alt' => $title,
                                        'width' => 266,
                                        'height' => 357,
                                    ],
                                ];
                            @endphp
                            <button
                                type="button"
                                class="certificate-preview about-license-card"
                                aria-label="Lihat Dokumen {{ $title }}"
                                @click="$dispatch('open-gallery-viewer', { items: @js([$viewerItem]), initialMediaId: @js($src), opener: $el, showMetadata: false })"
                            >
                                <span class="certificate-media">
                                    <img
                                        src="{{ $src }}"
                                        alt="{{ $title }}"
                                        width="266"
                                        height="357"
                                        class="about-license-image"
                                        loading="lazy"
                                    >
                                    <span class="certificate-hint">Lihat Dokumen ↗</span>
                                </span>
                                <span class="about-license-content">
                                    <span role="heading" aria-level="3">{{ $title }}</span>
                                    <span class="about-license-number">{{ $number !== '' ? $number : 'Nomor belum tersedia' }}</span>
                                    @if ($description !== '')
                                        <span>{{ $description }}</span>
                                    @endif
                                </span>
                            </button>
                        @else
                            <article class="about-license-card">
                                <div class="about-license-content">
                                    <h3>{{ $title }}</h3>
                                    <p class="about-license-number">{{ $number !== '' ? $number : 'Nomor belum tersedia' }}</p>
                                    @if ($description !== '')
                                        <p>{{ $description }}</p>
                                    @endif
                                </div>
                            </article>
                        @endif
                    @empty
                        <p class="about-empty">Belum ada sertifikat yang ditampilkan.</p>
                    @endforelse
                </div>
            </div>
        </section>

        <x-public.gallery-viewer />
    </main>
</x-layouts.public>
