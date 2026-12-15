<x-filament-panels::page>
    @include('filament.partials.editor-guard')

    <div
        class="landing-editor"
        x-data="editorPage()"
        x-on:editor-dirty.window="markDirty($event.detail.id)"
        x-on:editor-section-saved.window="markClean($event.detail.section)"
    >
        <nav class="landing-editor-nav" id="editor-nav" aria-label="Bagian Landing Page">
            <strong>Bagian halaman</strong>
            @foreach ([
                'hero' => 'Hero',
                'about' => 'Video & Tentang',
                'why-us' => 'Mengapa Kami',
                'highlights' => 'Skema Highlight',
                'reviews' => 'Ulasan',
                'partners' => 'Mitra',
            ] as $sectionId => $sectionLabel)
                <a
                    href="#{{ $sectionId }}"
                    x-bind:class="activeSection === '{{ $sectionId }}' ? 'is-active' : ''"
                    x-bind:aria-current="activeSection === '{{ $sectionId }}' ? 'true' : null"
                    x-on:click="activeSection = '{{ $sectionId }}'"
                >{{ $sectionLabel }}</a>
            @endforeach
        </nav>

        <div class="landing-editor-sections">
            <section id="hero" class="landing-editor-card" data-editor-section="hero" aria-labelledby="hero-heading">
                <div class="editor-section-head">
                    <h2 id="hero-heading">Hero</h2>
                    <span class="editor-unsaved" x-show="isDirty('hero')" x-cloak>Belum disimpan</span>
                </div>
                <form
                    wire:submit="saveHero"
                    class="editor-form"
                    x-on:input="$dispatch('editor-dirty', { id: 'hero' })"
                    x-on:change="$dispatch('editor-dirty', { id: 'hero' })"
                >
                    {{ $this->heroForm }}
                    <div class="editor-actions">
                        <x-filament::button type="submit" color="success" icon="heroicon-o-check">Simpan Hero</x-filament::button>
                    </div>
                </form>
                <x-editor.nav-back />
            </section>

            <section id="about" class="landing-editor-card" data-editor-section="about" aria-labelledby="about-heading">
                <div class="editor-section-head">
                    <h2 id="about-heading">Video &amp; Tentang</h2>
                </div>
                <div class="landing-editor-stack">
                    <form
                        wire:submit="saveVideo"
                        class="editor-form"
                        x-on:input="$dispatch('editor-dirty', { id: 'hero-media' })"
                        x-on:change="$dispatch('editor-dirty', { id: 'hero-media' })"
                    >
                        {{ $this->videoForm }}
                        <div class="editor-actions">
                            <span class="editor-unsaved" x-show="isDirty('hero-media')" x-cloak>Belum disimpan</span>
                            <x-filament::button type="submit" color="success" icon="heroicon-o-check">Simpan Video</x-filament::button>
                        </div>
                    </form>
                    <form
                        wire:submit="saveAbout"
                        class="editor-form"
                        x-on:input="$dispatch('editor-dirty', { id: 'about' })"
                        x-on:change="$dispatch('editor-dirty', { id: 'about' })"
                    >
                        {{ $this->aboutForm }}
                        <div class="editor-actions">
                            <span class="editor-unsaved" x-show="isDirty('about')" x-cloak>Belum disimpan</span>
                            <x-filament::button type="submit" color="success" icon="heroicon-o-check">Simpan Tentang</x-filament::button>
                        </div>
                    </form>
                </div>
                <x-editor.nav-back />
            </section>

            <section id="why-us" class="landing-editor-card" data-editor-section="why-us" aria-labelledby="why-heading">
                <div class="editor-section-head">
                    <h2 id="why-heading">Mengapa Kami</h2>
                    <span class="editor-unsaved" x-show="isDirty('why-heading')" x-cloak>Belum disimpan</span>
                </div>
                <form
                    wire:submit="saveWhyHeading"
                    class="editor-form"
                    x-on:input="$dispatch('editor-dirty', { id: 'why-heading' })"
                    x-on:change="$dispatch('editor-dirty', { id: 'why-heading' })"
                >
                    {{ $this->whyForm }}
                    <div class="editor-actions">
                        <x-filament::button type="submit" color="success" icon="heroicon-o-check">Simpan Judul &amp; Deskripsi</x-filament::button>
                    </div>
                </form>

                <div class="content-items">
                    <div class="content-items-toolbar">
                        <h3>Poin Keunggulan</h3>
                        <x-filament::button
                            type="button"
                            color="gray"
                            icon="heroicon-o-plus"
                            wire:click="mountAction('editFeature')"
                        >Tambah Poin</x-filament::button>
                    </div>

                    <div class="content-list">
                        @forelse ($whyData['features'] ?? [] as $index => $feature)
                            <article class="content-list-item" wire:key="feature-{{ $index }}-{{ md5($feature['title'] ?? '') }}">
                                <div class="content-item-main">
                                    <span class="content-item-icon-wrap" aria-hidden="true">
                                        <x-filament::icon :icon="\App\Support\GlyphLibrary::heroicon($feature['icon'] ?? 'award', 'award')" class="content-item-icon" />
                                    </span>
                                    <div class="content-item-copy">
                                        <h3>{{ $feature['title'] ?? '' }}</h3>
                                        @if (filled($feature['caption'] ?? null))
                                            <p>{{ $feature['caption'] }}</p>
                                        @endif
                                        <span class="content-item-meta">
                                            Tujuan: {{ \App\Filament\Resources\SitePages\Pages\ManageSitePages::FEATURE_DESTINATIONS[$feature['href'] ?? ''] ?? 'Lisensi & Legalitas' }}
                                        </span>
                                    </div>
                                </div>
                                <div class="content-item-side">
                                    @if (! ($feature['visible'] ?? true))
                                        <span class="dashboard-status is-warning">Disembunyikan</span>
                                    @endif
                                    <div class="content-row-actions">
                                        <button type="button" aria-label="Naikkan poin {{ $index + 1 }}" wire:click="moveItem({{ $index }}, -1)" @disabled($loop->first)>↑</button>
                                        <button type="button" aria-label="Turunkan poin {{ $index + 1 }}" wire:click="moveItem({{ $index }}, 1)" @disabled($loop->last)>↓</button>
                                        <x-filament::button type="button" size="sm" color="gray" wire:click="mountAction('editFeature', { index: {{ $index }} })">Edit</x-filament::button>
                                        <x-filament::button type="button" size="sm" color="danger" outlined wire:click="mountAction('removeItem', { index: {{ $index }} })">Hapus</x-filament::button>
                                    </div>
                                </div>
                            </article>
                        @empty
                            <p class="content-empty">Belum ada poin. Tambahkan poin pertama untuk ditampilkan di beranda.</p>
                        @endforelse
                    </div>
                </div>
                <x-editor.nav-back />
            </section>

            <section id="highlights" class="landing-editor-card" data-editor-section="highlights" aria-labelledby="highlights-heading">
                <div class="editor-section-head">
                    <h2 id="highlights-heading">Skema Highlight</h2>
                </div>
                <p class="editor-section-subtitle">Maksimal 6 skema aktif.</p>
                <form
                    wire:submit="saveHighlights"
                    class="editor-form"
                    x-on:input="$dispatch('editor-dirty', { id: 'highlights' })"
                    x-on:change="$dispatch('editor-dirty', { id: 'highlights' })"
                >
                    {{ $this->highlightsForm }}
                    <div class="editor-actions">
                        <x-filament::button type="submit" color="success" icon="heroicon-o-check">Simpan Skema Highlight</x-filament::button>
                    </div>
                </form>
                <x-editor.nav-back />
            </section>

            <section id="reviews" class="landing-editor-card" data-editor-section="reviews" aria-labelledby="reviews-heading">
                <div class="editor-section-head">
                    <h2 id="reviews-heading">Ulasan</h2>
                    <span class="editor-unsaved" x-show="isDirty('reviews-heading')" x-cloak>Belum disimpan</span>
                </div>
                <form
                    wire:submit="saveReviewHeading"
                    class="editor-form"
                    x-on:input="$dispatch('editor-dirty', { id: 'reviews-heading' })"
                    x-on:change="$dispatch('editor-dirty', { id: 'reviews-heading' })"
                >
                    {{ $this->reviewsForm }}
                    <div class="editor-actions">
                        <x-filament::button type="submit" color="success" icon="heroicon-o-check">Simpan Judul &amp; Deskripsi</x-filament::button>
                    </div>
                </form>

                <div class="content-items">
                    <div class="content-items-toolbar">
                        <h3>Daftar Ulasan</h3>
                        <div class="editor-actions">
                            <x-filament::button
                                type="button"
                                color="gray"
                                icon="heroicon-o-chat-bubble-left-right"
                                x-on:click="$dispatch('open-modal', { id: 'reviews-list-modal' })"
                            >Kelola Daftar Ulasan</x-filament::button>
                            <x-filament::button
                                type="button"
                                color="gray"
                                icon="heroicon-o-plus"
                                wire:click="mountAction('editReview')"
                            >Tambah Ulasan</x-filament::button>
                        </div>
                    </div>
                </div>
                <x-editor.nav-back />
            </section>

            <section id="partners" class="landing-editor-card" data-editor-section="partners" aria-labelledby="partners-heading">
                <div class="editor-section-head">
                    <h2 id="partners-heading">Mitra</h2>
                    <span class="editor-unsaved" x-show="isDirty('partners')" x-cloak>Belum disimpan</span>
                </div>
                <form
                    wire:submit="savePartners"
                    class="editor-form"
                    x-on:input="$dispatch('editor-dirty', { id: 'partners' })"
                    x-on:change="$dispatch('editor-dirty', { id: 'partners' })"
                >
                    {{ $this->partnersForm }}
                    <div class="editor-actions">
                        <x-filament::button type="submit" color="success" icon="heroicon-o-check">Simpan Mitra</x-filament::button>
                    </div>
                </form>
                <x-editor.nav-back />
            </section>
        </div>
    </div>

    <x-filament::modal id="reviews-list-modal" width="4xl" heading="Daftar Ulasan">
        <div class="reviews-modal-toolbar">
            <x-filament::button
                type="button"
                color="gray"
                icon="heroicon-o-plus"
                wire:click="mountAction('editReview')"
            >Tambah Ulasan</x-filament::button>
        </div>

        <div class="content-list reviews-modal-list">
            @forelse ($reviewsData['items'] ?? [] as $index => $review)
                <article class="content-list-item" wire:key="review-{{ $index }}-{{ md5($review['name'] ?? '') }}">
                    <div class="content-item-main">
                        @if (filled($review['photo_path'] ?? null))
                            <img class="content-item-avatar" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($review['photo_path']) }}" alt="Foto {{ $review['name'] }}" />
                        @else
                            <span class="content-item-avatar is-placeholder" aria-hidden="true">{{ mb_substr($review['name'] ?? '?', 0, 1) }}</span>
                        @endif
                        <div class="content-item-copy">
                            <h3>{{ $review['name'] ?? '' }}</h3>
                            <span class="content-item-meta">{{ $review['occupation'] ?? '' }}</span>
                            <p class="content-item-quote">“{{ \Illuminate\Support\Str::limit($review['quote'] ?? '', 160) }}”</p>
                        </div>
                    </div>
                    <div class="content-item-side">
                        @if (! ($review['visible'] ?? true))
                            <span class="dashboard-status is-warning">Disembunyikan</span>
                        @endif
                        <div class="content-row-actions">
                            <button type="button" aria-label="Naikkan ulasan {{ $index + 1 }}" wire:click="moveReview({{ $index }}, -1)" @disabled($loop->first)>↑</button>
                            <button type="button" aria-label="Turunkan ulasan {{ $index + 1 }}" wire:click="moveReview({{ $index }}, 1)" @disabled($loop->last)>↓</button>
                            <x-filament::button type="button" size="sm" color="gray" wire:click="mountAction('editReview', { index: {{ $index }} })">Edit</x-filament::button>
                            <x-filament::button type="button" size="sm" color="danger" outlined wire:click="mountAction('removeReview', { index: {{ $index }} })">Hapus</x-filament::button>
                        </div>
                    </div>
                </article>
            @empty
                <p class="content-empty">Belum ada ulasan. Tambahkan ulasan pertama untuk ditampilkan di beranda.</p>
            @endforelse
        </div>
    </x-filament::modal>

    @include('filament.partials.editor-leave-modal')
</x-filament-panels::page>
