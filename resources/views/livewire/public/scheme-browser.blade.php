<section class="scheme-catalog" aria-label="Katalog skema sertifikasi">
    <div class="scheme-inner">
        <div class="scheme-catalog-layout">
            <aside>
                <details class="scheme-filters" open wire:ignore.self>
                    <summary>Filter skema</summary>
                    <div class="scheme-filter-body">
                        <fieldset>
                            <legend>Metode pelaksanaan</legend>
                            @foreach (\App\Support\SchemeCatalog::METHOD_LABELS as $methodKey => $methodLabel)
                                <label class="scheme-check" wire:key="method-{{ $methodKey }}">
                                    <input type="checkbox" wire:model.live="methods" value="{{ $methodKey }}">
                                    {{ $methodLabel }}
                                </label>
                            @endforeach
                        </fieldset>

                        <fieldset class="scheme-filter-group">
                            <legend class="sr-only">Jenis Skema</legend>
                            <div class="scheme-filter-heading">
                                <span class="scheme-filter-title" aria-hidden="true">Jenis Skema</span>
                                <x-public.scheme-guide-tooltip guide="jenis-skema" id="filter-tooltip-jenis-skema" />
                            </div>
                            @foreach (\App\Support\SchemeCatalog::TYPE_LABELS as $typeKey => $typeLabel)
                                <label class="scheme-check" wire:key="type-{{ $typeKey }}">
                                    <input type="checkbox" wire:model.live="types" value="{{ $typeKey }}">
                                    {{ $typeLabel }}
                                </label>
                            @endforeach
                        </fieldset>

                        <fieldset class="scheme-filter-group">
                            <legend class="sr-only">Level KKNI</legend>
                            <div class="scheme-filter-heading">
                                <span class="scheme-filter-title" aria-hidden="true">Level KKNI</span>
                                <x-public.scheme-guide-tooltip guide="level-kkni" id="filter-tooltip-level-kkni" />
                            </div>
                            <div class="scheme-level-range">
                                <label>
                                    Minimum
                                    <select wire:model.live="minLevel">
                                        @for ($level = 1; $level <= 9; $level++)
                                            <option value="{{ $level }}">{{ $level }}</option>
                                        @endfor
                                    </select>
                                </label>
                                <label>
                                    Maksimum
                                    <select wire:model.live="maxLevel">
                                        @for ($level = 1; $level <= 9; $level++)
                                            <option value="{{ $level }}">{{ $level }}</option>
                                        @endfor
                                    </select>
                                </label>
                            </div>
                        </fieldset>

                        <fieldset
                            x-data="schemeCategoryFilter(@js($availableCategories))"
                            @scheme-filters-reset.window="categoryQuery = ''"
                        >
                            <legend>Kategori</legend>
                            <label class="scheme-field">
                                <span class="sr-only">Cari kategori</span>
                                <input
                                    type="search"
                                    name="category-search"
                                    autocomplete="off"
                                    x-model="categoryQuery"
                                    placeholder="Contoh: Data…"
                                >
                            </label>
                            <div class="scheme-category-options">
                                @foreach ($availableCategories as $category)
                                    <label
                                        class="scheme-check"
                                        wire:key="cat-{{ md5($category) }}"
                                        x-show="matches(@js($category))"
                                    >
                                        <input type="checkbox" wire:model.live="categories" value="{{ $category }}">
                                        {{ $category }}
                                    </label>
                                @endforeach
                            </div>
                            <p class="scheme-helper" x-show="!hasVisible" x-cloak>Kategori tidak ditemukan. Coba kata kunci lain.</p>
                            <button
                                type="button"
                                class="scheme-text-button"
                                x-show="categoryQuery.length > 0"
                                x-cloak
                                @click="categoryQuery = ''"
                            >Tampilkan semua kategori</button>
                        </fieldset>

                        <button type="button" class="scheme-secondary" wire:click="resetFilters">Reset filter</button>
                    </div>
                </details>
            </aside>

            <div
                id="scheme-results"
                class="scheme-results"
                x-data="schemeResultsScroller()"
                @scheme-results-updated.window="scrollToResults()"
            >
                <h2 class="sr-only">Daftar skema sertifikasi</h2>
                <form class="scheme-search-form" role="search" aria-label="Cari skema sertifikasi" wire:submit="search">
                    <label class="scheme-field">
                        <span class="sr-only">Cari skema</span>
                        <input
                            type="search"
                            name="q"
                            autocomplete="off"
                            wire:model="searchInput"
                            placeholder="Contoh: Junior Coder…"
                        >
                    </label>
                    <button type="submit" class="scheme-primary">Cari skema</button>
                </form>

                <div class="scheme-result-toolbar">
                    <p role="status" aria-live="polite">
                        @if ($result['total'] > 0)
                            Menampilkan <strong>{{ $result['start'] }}–{{ $result['end'] }}</strong> dari <strong>{{ $result['total'] }}</strong> skema
                        @else
                            Tidak ada skema yang sesuai
                        @endif
                    </p>
                    <label class="scheme-field">
                        Urutkan
                        <select wire:model.live="sort">
                            @foreach (\App\Support\SchemeCatalog::SORTS as $sortValue => $sortLabel)
                                <option value="{{ $sortValue }}">{{ $sortLabel }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>

                @if (count($activeFilters) > 0)
                    <div class="scheme-active-filters" role="region" aria-labelledby="scheme-active-filters-label">
                        <div class="scheme-active-filters-group">
                            <span id="scheme-active-filters-label" class="scheme-active-filters-title">Filter berlaku:</span>
                            <div class="scheme-active-filters-chips">
                                @foreach ($activeFilters as $index => $label)
                                    <span class="scheme-active-filter-chip" wire:key="active-filter-{{ $index }}-{{ md5($label) }}">{{ $label }}</span>
                                @endforeach
                            </div>
                        </div>
                        <button type="button" class="scheme-clear-filters" wire:click="resetFilters">Hapus filter berlaku</button>
                    </div>
                @endif

                <div class="scheme-grid">
                    @foreach ($result['items'] as $scheme)
                        <x-public.scheme-card
                            :scheme="$scheme"
                            :href="$pageHref($showAll ? 'all' : $result['page'], (string) $scheme['slug'])"
                        />
                    @endforeach
                </div>

                @if ($result['total'] === 0)
                    <div class="scheme-empty">
                        <h2>Skema tidak ditemukan</h2>
                        <p>Coba kata kunci lain atau hapus filter untuk melihat seluruh skema.</p>
                        <button type="button" class="scheme-primary" wire:click="resetFilters">Lihat semua skema</button>
                    </div>
                @endif

                @if ($pageCount > 1)
                    <nav class="scheme-pagination" aria-label="Halaman skema">
                        @for ($p = 1; $p <= $pageCount; $p++)
                            <a
                                href="{{ $pageHref($p) }}"
                                wire:click.prevent="goToPage({{ $p }})"
                                @if (! $showAll && $p === $result['page']) aria-current="page" @endif
                                aria-label="Halaman {{ $p }}"
                            >{{ $p }}</a>
                        @endfor
                        <a
                            href="{{ $pageHref('all') }}"
                            wire:click.prevent="showAll"
                            @if ($showAll) aria-current="page" @endif
                        >Semua</a>
                    </nav>
                @endif
            </div>
        </div>
    </div>
</section>
