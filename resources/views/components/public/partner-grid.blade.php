@props(['partners' => []])
@php
    $pages = array_chunk($partners, 20);
    $pageCount = count($pages);
    $viewportId = 'partner-viewport-'.uniqid();
@endphp
<div class="partner-pager" x-data="partnerPager({{ $pageCount }})">
    <div
        id="{{ $viewportId }}"
        x-ref="viewport"
        class="partner-viewport"
        role="region"
        aria-label="Daftar mitra kami"
        tabindex="0"
        x-on:scroll.passive="syncPage()"
    >
        <div class="partner-pages" x-bind:aria-live="paused ? 'polite' : 'off'" aria-live="off">
            @foreach ($pages as $pageIndex => $pagePartners)
                <ul class="partner-cards-grid" role="list" aria-label="Halaman mitra {{ $pageIndex + 1 }}">
                    @foreach ($pagePartners as $partner)
                        @php
                            $hasLogo = filled($partner['logo_url'] ?? null);
                            $hasUrl = filled($partner['url'] ?? null);
                            $name = $partner['name'];
                        @endphp
                        <li>
                            @if ($hasUrl)
                                <a href="{{ $partner['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="Kunjungi website {{ $name }} (tab baru)">
                                    @if ($hasLogo)
                                        <img src="{{ $partner['logo_url'] }}" alt="{{ $name }}" width="189" height="106" class="partner-logo">
                                    @else
                                        <span class="partner-logo" aria-hidden="true"></span>
                                    @endif
                                    <span class="partner-caption {{ $hasLogo ? '' : 'partner-missing-caption' }}" @if ($hasLogo) aria-hidden="true" @endif>{{ $name }} ↗</span>
                                </a>
                            @else
                                <div class="partner-logo-slot">
                                    @if ($hasLogo)
                                        <img src="{{ $partner['logo_url'] }}" alt="{{ $name }}" width="189" height="106" class="partner-logo">
                                    @else
                                        <span class="partner-logo" aria-hidden="true"></span>
                                    @endif
                                    <span class="partner-caption {{ $hasLogo ? '' : 'partner-missing-caption' }}" @if ($hasLogo) aria-hidden="true" @endif>{{ $name }}</span>
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </div>
    </div>

    @if ($pageCount > 1)
        <div class="partner-pager-controls">
            <nav class="partner-pagination" aria-label="Navigasi halaman mitra">
                <button
                    type="button"
                    class="partner-page-arrow"
                    aria-label="Halaman mitra sebelumnya"
                    aria-controls="{{ $viewportId }}"
                    x-on:click="move(-1)"
                >
                    <x-heroicon-o-chevron-left aria-hidden="true" />
                </button>

                @for ($i = 0; $i < $pageCount; $i++)
                    <button
                        type="button"
                        class="partner-page-number"
                        aria-controls="{{ $viewportId }}"
                        x-bind:aria-current="currentPage === {{ $i }} ? 'page' : null"
                        @if ($i === 0) aria-current="page" @endif
                        x-on:click="goTo({{ $i }})"
                    >{{ $i + 1 }}</button>
                @endfor

                <button
                    type="button"
                    class="partner-page-arrow"
                    aria-label="Halaman mitra berikutnya"
                    aria-controls="{{ $viewportId }}"
                    x-on:click="move(1)"
                >
                    <x-heroicon-o-chevron-right aria-hidden="true" />
                </button>
            </nav>

            <button
                type="button"
                class="carousel-pause partner-pause"
                x-bind:aria-pressed="String(paused)"
                aria-pressed="false"
                x-on:click="togglePause()"
                x-text="paused ? 'Lanjutkan mitra otomatis' : 'Jeda mitra otomatis'"
            >Jeda mitra otomatis</button>
        </div>
    @endif
</div>
