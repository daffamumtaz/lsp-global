<section
    id="gallery-section"
    class="gallery-section"
    aria-label="Album galeri"
    x-data="gallerySectionScroller()"
    @gallery-page-changed.window="scrollToTop()"
>
    <div class="gallery-inner">
        <div class="gallery-media-tabs" role="group" aria-label="Jenis galeri">
            <button
                type="button"
                aria-pressed="{{ $state['type'] === 'photo' ? 'true' : 'false' }}"
                wire:click="selectType('foto')"
            >Jelajahi Foto Kami</button>
            <button
                type="button"
                aria-pressed="{{ $state['type'] === 'video' ? 'true' : 'false' }}"
                wire:click="selectType('video')"
            >Jelajahi Video Kami</button>
        </div>

        @if ($state['year'] !== null)
            @php
                $rawYearTitle = $yearHeading['title'] ?? 'Album {media} tahun {year}';
                if ($rawYearTitle === 'Menampilkan Tahun: {year}') {
                    $rawYearTitle = 'Album {media} tahun {year}';
                }
            @endphp
            <div class="gallery-year-heading">
                <h2>{{ str_replace(['{media}', '{year}'], [$mediaLabel, (string) $state['year']], $rawYearTitle) }}</h2>
                <button
                    type="button"
                    class="gallery-back-button"
                    wire:click="clearYear"
                >← Kembali ke daftar tahun</button>
            </div>
        @else
            <h2 class="gallery-album-heading">{{ str_replace('{media}', $mediaLabel, $heading['title'] ?? 'Album {media} per tahun') }}</h2>
        @endif

        @php
            $activeSubtitle = $state['year'] === null ? ($heading['subtitle'] ?? '') : ($yearHeading['subtitle'] ?? '');
        @endphp
        @if ($activeSubtitle !== '')
            <p>{{ $activeSubtitle }}</p>
        @endif

        <div class="gallery-toolbar">
            @if ($state['year'] !== null)
                <label>
                    Urutkan kegiatan
                    <select wire:model.live="sort">
                        @foreach (\App\Support\GalleryCatalog::SORTS as $sortValue => $sortLabel)
                            <option value="{{ $sortValue }}">{{ $sortLabel }}</option>
                        @endforeach
                    </select>
                </label>
            @endif

            <label class="gallery-search">
                {{ $state['year'] === null ? 'Cari tahun' : 'Cari kegiatan' }}
                <input
                    type="search"
                    name="gallery-search"
                    autocomplete="off"
                    wire:model.live.debounce.200ms="query"
                    placeholder="{{ $state['year'] === null ? 'Contoh: 2025…' : 'Judul atau lokasi kegiatan…' }}"
                >
            </label>

            @if ($state['query'] !== '')
                <button
                    type="button"
                    class="gallery-reset-button"
                    wire:click="resetQuery"
                >Reset pencarian</button>
            @endif
        </div>

        <div class="gallery-grid">
            @foreach ($result['items'] as $card)
                @if ($card['activity'] !== null)
                    @php
                        $viewerItems = \App\Support\GalleryCatalog::viewerItemsForActivity($card['activity'], $state['type']);
                    @endphp
                    <button
                        type="button"
                        wire:key="activity-{{ $card['id'] }}-{{ $state['type'] }}"
                        class="gallery-card gallery-activity-card"
                        aria-label="Buka {{ $card['title'] }}"
                        @click="$dispatch('open-gallery-viewer', { items: @js($viewerItems), initialMediaId: @js((string) $card['cover']['id']), opener: $el, showMetadata: true })"
                    >
                        <div class="gallery-card-media">
                            @if ($card['cover']['type'] === 'video')
                                <video
                                    class="gallery-cover"
                                    muted
                                    playsinline
                                    preload="metadata"
                                    src="{{ $card['cover']['src'] }}#t=0.1"
                                    aria-hidden="true"
                                ></video>
                            @else
                                <img
                                    src="{{ $card['cover']['thumbnail'] }}"
                                    alt=""
                                    width="400"
                                    height="300"
                                    class="gallery-cover"
                                    loading="lazy"
                                >
                            @endif
                        </div>
                        <div class="gallery-card-caption">
                            <h3>{{ $card['title'] }}</h3>
                            <p class="gallery-metadata">
                                <x-heroicon-o-map-pin aria-hidden="true" />{{ $card['activity']['location'] ?: 'Lokasi belum tersedia' }}
                            </p>
                            <p class="gallery-metadata">
                                <x-heroicon-o-calendar-days aria-hidden="true" />{{ \App\Support\GalleryCatalog::formatDate($card['activity']['date']) }}
                            </p>
                            <span>{{ $card['count'] }} {{ $mediaLabel }}</span>
                        </div>
                    </button>
                @else
                    <button
                        type="button"
                        wire:key="album-{{ $card['id'] }}-{{ $state['type'] }}"
                        class="gallery-card gallery-album-card"
                        aria-label="Buka album {{ $mediaLabel }} tahun {{ $card['year'] }}"
                        wire:click="openYear({{ $card['year'] }})"
                    >
                        <div class="gallery-card-media">
                            @if ($card['cover']['type'] === 'video')
                                <video
                                    class="gallery-cover"
                                    muted
                                    playsinline
                                    preload="metadata"
                                    src="{{ $card['cover']['src'] }}#t=0.1"
                                    aria-hidden="true"
                                ></video>
                            @else
                                <img
                                    src="{{ $card['cover']['thumbnail'] }}"
                                    alt=""
                                    width="400"
                                    height="300"
                                    class="gallery-cover"
                                    loading="lazy"
                                >
                            @endif
                            <div class="gallery-card-overlay" aria-hidden="true"></div>
                        </div>
                        <div class="gallery-album-caption">
                            <h3>{{ $card['year'] }}</h3>
                            <p>{{ $card['count'] }} {{ $mediaLabel }}</p>
                        </div>
                    </button>
                @endif
            @endforeach
        </div>

        @if ($result['total'] === 0)
            <div class="gallery-empty">
                <h3>{{ $state['type'] === 'video' && $state['query'] === '' ? 'Video belum tersedia' : 'Tidak ada hasil' }}</h3>
                <p>
                    @if ($state['query'] !== '')
                        Coba tahun atau kata kunci lain, atau reset pencarian.
                    @elseif ($state['type'] === 'video')
                        Dokumentasi video akan ditampilkan di sini setelah tersedia. Anda dapat menjelajahi galeri foto.
                    @else
                        Album foto untuk tahun ini belum tersedia. Kembali ke daftar tahun untuk melihat album lain.
                    @endif
                </p>
                @if ($state['type'] === 'video')
                    <button type="button" wire:click="selectType('foto')">Lihat galeri foto</button>
                @endif
            </div>
        @endif

        @if ($result['pageCount'] > 1)
            <nav class="gallery-pagination" aria-label="Halaman galeri">
                <button
                    type="button"
                    aria-label="Halaman sebelumnya"
                    @disabled($result['page'] === 1)
                    wire:click="goToPage({{ $result['page'] - 1 }})"
                >←</button>
                @for ($p = 1; $p <= $result['pageCount']; $p++)
                    <button
                        type="button"
                        @if ($p === $result['page']) aria-current="page" @endif
                        aria-label="Halaman {{ $p }}"
                        wire:click="goToPage({{ $p }})"
                    >{{ $p }}</button>
                @endfor
                <button
                    type="button"
                    aria-label="Halaman berikutnya"
                    @disabled($result['page'] === $result['pageCount'])
                    wire:click="goToPage({{ $result['page'] + 1 }})"
                >→</button>
            </nav>
        @endif
    </div>
</section>
