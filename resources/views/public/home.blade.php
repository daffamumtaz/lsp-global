@php
    $hero = $landing['hero'] ?? [];
    $about = $landing['about'] ?? [];
    $whyUs = $landing['why_us'] ?? [];
    $sections = $landing['sections'] ?? [];
    $statistics = $landing['statistics'] ?? [];
    $reviews = $landing['reviews'] ?? [];
    $partnersSection = $landing['partners_section'] ?? [];

    $videoUrl = $hero['video_url'] ?? null;
    $posterUrl = $hero['poster_url'] ?? (is_string($videoUrl) && str_ends_with($videoUrl, '/media/profile-video') ? '/profile-video-poster.jpg' : '/figma/imgRectangle374.png');

    $whyUsHook = (string) ($whyUs['hook'] ?? '');
    $brandMarker = 'LSP TIK Global';
    $brandPos = strpos($whyUsHook, $brandMarker);
    $heroTitle = (string) ($hero['title'] ?? '');

    $statRoutes = ['/skema-sertifikasi', '/informasi#tuk', '/informasi#asesor'];
@endphp
<x-layouts.public current-page="home" :landing="$landing">
    @push('scripts')
        <script src="{{ \App\Support\PublicAsset::versioned('js/public/home.js') }}" defer></script>
    @endpush

    <main id="main" class="home-page">
        @php
            $heroMeshDots = [
                [35, 165], [12, 95], [90, 125], [70, 40], [140, 85], [195, 20], [225, 110],
                [310, 75], [355, 145], [85, 235], [165, 180], [280, 190], [340, 260], [175, 285],
            ];
        @endphp
        <section class="hero relative isolate overflow-hidden" aria-labelledby="hero-title">
            <svg class="hero-mesh hero-mesh--right" viewBox="0 0 400 300" fill="none" aria-hidden="true">
                <g stroke="currentColor" stroke-width="1.05">
                    <path d="M-20 230 35 165 12 95 90 125 70 40 140 85 195 20 225 110 310 75 355 145 420 105M-20 230 85 235 35 165 90 125 140 85 165 180 225 110 280 190 355 145 340 260 420 225M12 95 70 40 195 20M35 165 165 180 85 235 175 285 280 190 340 260M90 125 225 110 310 75 280 190M165 180 175 285 340 260" />
                    <path d="m35 165 55-40-5 110Zm55-40 50-40 25 95Zm105-105 30 90-85-25Zm30 90 85-35-30 115Zm130 35-75 45 60 70Z" fill="currentColor" fill-opacity=".14" />
                </g>
                <g fill="currentColor">
                    @foreach ($heroMeshDots as [$cx, $cy])
                        <circle cx="{{ $cx }}" cy="{{ $cy }}" r="3" />
                    @endforeach
                </g>
            </svg>
            <svg class="hero-mesh hero-mesh--bottom-left" viewBox="0 0 400 300" fill="none" aria-hidden="true">
                <g stroke="currentColor" stroke-width="1.05">
                    <path d="M-20 230 35 165 12 95 90 125 70 40 140 85 195 20 225 110 310 75 355 145 420 105M-20 230 85 235 35 165 90 125 140 85 165 180 225 110 280 190 355 145 340 260 420 225M12 95 70 40 195 20M35 165 165 180 85 235 175 285 280 190 340 260M90 125 225 110 310 75 280 190M165 180 175 285 340 260" />
                    <path d="m35 165 55-40-5 110Zm55-40 50-40 25 95Zm105-105 30 90-85-25Z" fill="currentColor" fill-opacity=".12" />
                </g>
                <g fill="currentColor">
                    @foreach ($heroMeshDots as [$cx, $cy])
                        <circle cx="{{ $cx }}" cy="{{ $cy }}" r="2.6" />
                    @endforeach
                </g>
            </svg>
            <div class="hero-content mx-auto grid items-center">
                <div class="hero-copy">
                    @if (filled($heroTitle))
                        <div class="hero-eyebrow-row">
                            <x-public.glyph name="award" class="hero-eyebrow-icon" stroke-width="2.1" />
                            <p class="hero-eyebrow">{{ $heroTitle }}</p>
                        </div>
                    @endif
                    <h1 id="hero-title" class="hero-title leading-[1.14] font-extrabold tracking-[-0.03em]">
                        {{ $hero['hook'] ?? '' }}
                    </h1>
                    @if (filled($hero['description'] ?? null))
                        <p class="hero-description">{{ $hero['description'] }}</p>
                    @endif
                    <div class="mt-8"><x-public.search-field /></div>
                </div>
                @if (count($hero['strengths'] ?? []) > 0)
                    <div class="hero-flow-stage">
                        <ul aria-label="Keunggulan" class="hero-flow-list">
                            @foreach ($hero['strengths'] ?? [] as $title)
                                <li class="hero-flow-card">
                                    <span class="hero-flow-dot" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m5 12 4 4L19 6" /></svg>
                                    </span>
                                    <span class="hero-flow-label">{{ $title }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </section>

        <section id="tentang-kami" class="home-about-section bg-section px-6" aria-labelledby="about-title">
            <h2 id="about-title" class="mb-8 text-center text-[length:var(--text-section)] leading-[1.15] font-extrabold tracking-[-0.03em] text-brand-dark">{{ $about['hook'] ?? '' }}</h2>
            <div class="grid items-center gap-8 lg:grid-cols-2 lg:gap-16">
                <div id="video-profil" class="min-w-0">
                    @if ($videoUrl)
                        <x-public.profile-video :src="$videoUrl" :poster="$posterUrl" />
                    @else
                        <div>
                            <x-public.media-image
                                :src="$hero['poster_url'] ?? null"
                                fallback="imgRectangle374.png"
                                alt="Profil LSP TIK Global"
                                :width="720"
                                :height="405"
                                class="aspect-video w-full rounded-xl object-cover"
                            />
                            <p class="mt-3 text-base text-muted">Video profil belum tersedia.</p>
                        </div>
                    @endif
                </div>
                <div class="home-about-copy min-w-0">
                    @if (filled($about['description'] ?? null))
                        <div class="home-about-text mt-6 text-muted">
                            {!! $about['description'] !!}
                        </div>
                    @endif
                    <a href="/tentang-kami" class="action-button mt-6 inline-flex min-h-[44px] items-center justify-center rounded-lg bg-brand-dark px-5 py-3 font-semibold text-white">Lihat Selengkapnya</a>
                </div>
            </div>
        </section>

        <section id="mengapa-kami" class="benefits-section relative isolate overflow-hidden px-6" aria-label="Mengapa memilih kami">
            <x-public.section-heading :subtitle="$whyUs['description'] ?? ''">
                @if ($brandPos !== false)
                    {{ substr($whyUsHook, 0, $brandPos) }}<span class="text-brand-dark">{{ $brandMarker }}</span>{{ substr($whyUsHook, $brandPos + strlen($brandMarker)) }}
                @else
                    {{ $whyUsHook }}
                @endif
            </x-public.section-heading>
            <div class="benefits-grid relative mx-auto grid grid-cols-1">
                @foreach ($whyUs['features'] ?? [] as $benefit)
                    <x-public.benefit-card
                        :index="$loop->index"
                        :icon="$benefit['icon'] ?? null"
                        :title="$benefit['title']"
                        :caption="$benefit['caption'] ?? ''"
                        :href="$benefit['href']"
                    />
                @endforeach
            </div>
        </section>

        @if (count($statistics) > 0)
            <section aria-label="Statistik LSP TIK Global" class="statistics-section bg-section px-6 text-brand-dark">
                <dl class="statistics-panel">
                    @foreach ($statistics as $index => $stat)
                        <div>
                            <dt>
                                <a
                                    class="statistic-link"
                                    href="{{ $statRoutes[$index] ?? '/informasi' }}"
                                    aria-label="Lihat data {{ str_replace("\n", ' ', (string) $stat['label']) }}"
                                >{{ $stat['label'] }}</a>
                            </dt>
                            <dd>{{ $stat['value'] }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        @endif

        <section id="sertifikasi" class="schemes-section relative isolate overflow-hidden px-6" aria-label="Skema sertifikasi">
            <x-public.section-heading :subtitle="$sections['home_schemes']['subtitle'] ?? ''">
                {{ $sections['home_schemes']['title'] ?? 'Skema Sertifikasi Unggulan' }}
            </x-public.section-heading>
            <div class="home-card-grid relative mx-auto mt-8 grid md:grid-cols-2 lg:grid-cols-3">
                @foreach ($highlights as $scheme)
                    <x-public.scheme-card :scheme="$scheme" />
                @endforeach
            </div>
            <div class="scheme-controls relative flex flex-wrap justify-center gap-7">
                <a href="/skema-sertifikasi" class="action-button flex min-h-[44px] items-center justify-center rounded-lg bg-brand-dark px-5 py-3 font-semibold text-white">Lihat Seluruh Sertifikasi</a>
            </div>
        </section>

        @if (count($reviews['items'] ?? []) > 0)
            <section class="reviews-section bg-section px-6" aria-label="Review kami">
                <x-public.section-heading :subtitle="$reviews['description'] ?? ''">
                    {{ $reviews['hook'] ?? '' }}
                </x-public.section-heading>
                <x-public.review-carousel :reviews="$reviews['items']" />
            </section>
        @endif

        <section id="mitra" class="partners-section relative isolate overflow-hidden px-6" aria-label="Mitra kami">
            <x-public.section-heading :subtitle="$partnersSection['description'] ?? ''">
                {{ $partnersSection['hook'] ?? '' }}
            </x-public.section-heading>
            <div class="relative mx-auto mt-10 max-w-[1298px]">
                @if (count($partners) > 0)
                    <x-public.partner-grid :partners="$partners" />
                @else
                    <p class="partner-empty">Logo mitra belum tersedia.</p>
                @endif
            </div>
        </section>
    </main>
</x-layouts.public>
