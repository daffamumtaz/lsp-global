@props([
    'id',
    'title',
    'entries' => [],
    'columns' => [],
    'filterKey',
    'filterLabel',
    'allFilter',
    'searchPlaceholder',
    'copy' => [],
    'tuks' => null,
    'unavailable' => false,
])
@php
    $dirCopy = array_replace([
        'order' => 'Urutan',
        'ascending' => 'A–Z',
        'descending' => 'Z–A',
        'search' => 'Cari {title}',
        'reset' => 'Reset',
        'scroll_hint' => 'Pada layar kecil, geser tabel ke samping untuk melihat seluruh kolom.',
        'table_label' => 'Tabel {title}',
        'caption' => 'Direktori {title}',
        'number' => 'No.',
        'sort_label' => 'Urutkan berdasarkan {title}',
        'maps' => 'Google Maps',
        'missing' => '—',
        'empty' => 'Tidak ada {title} yang sesuai. Coba kata kunci lain atau reset filter.',
        'results' => 'Menampilkan {start}–{end} dari {total} hasil',
        'no_results' => 'Tidak ada hasil',
        'per_page' => 'Per halaman',
        'pagination_label' => 'Halaman direktori {title}',
        'previous' => 'Halaman sebelumnya untuk {title}',
        'page' => 'Halaman {page} untuk {title}',
        'next' => 'Halaman berikutnya untuk {title}',
    ], $copy);
    $filterOptions = \App\Support\DirectoryCatalog::filterValues($entries, $filterKey);
    $config = [
        'id' => $id,
        'title' => $title,
        'entries' => array_values($entries),
        'tuks' => is_array($tuks) ? array_values($tuks) : null,
        'filterKey' => $filterKey,
        'copy' => $dirCopy,
        'columns' => array_values($columns),
    ];
@endphp
<div
    class="dir-directory"
    x-data="directoryTable(@js($config))"
    @tuk-map-select="selectFromMap($event.detail)"
    @tuk-map-moved="onMapMoved()"
>
    @if (is_array($tuks))
        @if ($unavailable)
            <p role="alert" class="dir-map-status">Data TUK belum dapat dimuat. Muat ulang halaman untuk mencoba lagi.</p>
        @endif

        <x-public.tuk-map />
    @endif

    <div class="dir-toolbar">
        <label>
            {{ $filterLabel }}
            <select x-model="filter" @change="onFilterChange()">
                <option value="">{{ $allFilter }}</option>
                @foreach ($filterOptions as $option)
                    <option value="{{ $option }}">{{ $option }}</option>
                @endforeach
            </select>
        </label>

        <label>
            {{ $dirCopy['order'] }}
            <select x-model="direction" @change="page = 1">
                <option value="asc">{{ $dirCopy['ascending'] }}</option>
                <option value="desc">{{ $dirCopy['descending'] }}</option>
            </select>
        </label>

        <label class="dir-search">
            {{ \App\Support\InformationCopy::text($dirCopy['search'], ['title' => $title]) }}
            <input
                type="search"
                name="{{ $id }}-search"
                autocomplete="off"
                placeholder="{{ $searchPlaceholder }}"
                x-model="query"
                @input="onQueryChange()"
            >
        </label>

        <button
            type="button"
            class="dir-reset"
            :disabled="isDefaultState"
            @click="reset()"
        >{{ $dirCopy['reset'] }}</button>
    </div>

    @if (! is_array($tuks) && $unavailable)
        <p role="alert" class="dir-map-status">Data TUK belum dapat dimuat. Muat ulang halaman untuk mencoba lagi.</p>
    @endif

    <p class="dir-scroll-hint" id="{{ $id }}-scroll-help">{{ $dirCopy['scroll_hint'] }}</p>

    <div
        x-ref="resultsView"
        class="dir-table-scroll"
        tabindex="0"
        role="region"
        aria-label="{{ \App\Support\InformationCopy::text($dirCopy['table_label'], ['title' => $title]) }}"
        aria-describedby="{{ $id }}-scroll-help"
    >
        <table class="dir-table">
            <caption class="sr-only">{{ \App\Support\InformationCopy::text($dirCopy['caption'], ['title' => $title]) }}</caption>
            <thead>
                <tr>
                    <th scope="col">{{ $dirCopy['number'] }}</th>
                    @foreach ($columns as $col)
                        <th
                            scope="col"
                            :aria-sort="sortKey === @js($col['key']) ? (direction === 'asc' ? 'ascending' : 'descending') : 'none'"
                        >
                            <button
                                type="button"
                                @click="sort(@js($col['key']))"
                                aria-label="{{ \App\Support\InformationCopy::text($dirCopy['sort_label'], ['title' => $col['label']]) }}"
                            >
                                {{ $col['label'] }}
                                <span aria-hidden="true" x-text="sortKey === @js($col['key']) ? (direction === 'asc' ? '↑' : '↓') : '↕'">↕</span>
                            </button>
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                <template x-for="(entry, index) in rows" :key="entry.id">
                    <tr>
                        <td x-text="start + index"></td>
                        <template x-for="col in columns" :key="col.key">
                            <td :class="col.key === 'name' ? 'dir-name' : ''">
                                <template x-if="col.key === 'address' && mapsHref(entry)">
                                    <a
                                        class="dir-location-link"
                                        :href="mapsHref(entry)"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        title="Klik untuk buka di Google Maps"
                                        x-text="(entry.address || copy.maps || 'Google Maps') + ' ↗'"
                                    ></a>
                                </template>
                                <template x-if="col.key === 'kind'">
                                    <span :class="kindBadgeClass(entry.kind)" x-text="entry.kind || copy.missing || '—'"></span>
                                </template>
                                <template x-if="!(col.key === 'address' && mapsHref(entry)) && col.key !== 'kind'">
                                    <span x-text="entry[col.key] || copy.missing || '—'"></span>
                                </template>
                            </td>
                        </template>
                    </tr>
                </template>
                <tr x-show="total === 0" x-cloak>
                    <td colspan="{{ count($columns) + 1 }}" class="dir-empty" x-text="emptyText"></td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="dir-table-footer">
        <p role="status" aria-live="polite" x-text="resultText"></p>

        <label>
            {{ $dirCopy['per_page'] }}
            <select
                x-effect="$nextTick(() => { $el.value = String(selectedPageSize); })"
                @change="changePageSize($event.target.value)"
            >
                <template x-for="size in pageSizeOptions" :key="size">
                    <option :value="size" x-text="size"></option>
                </template>
                <option value="0">Lihat semua</option>
            </select>
        </label>

        <nav
            class="dir-pagination"
            aria-label="{{ \App\Support\InformationCopy::text($dirCopy['pagination_label'], ['title' => $title]) }}"
        >
            <button
                type="button"
                aria-label="{{ \App\Support\InformationCopy::text($dirCopy['previous'], ['title' => $title]) }}"
                :disabled="currentPage <= 1"
                @click="goToPage(currentPage - 1)"
            >←</button>
            <template x-for="number in pageCount" :key="number">
                <button
                    type="button"
                    :aria-label="pageAriaLabel(number)"
                    :aria-current="currentPage === number ? 'page' : null"
                    @click="goToPage(number)"
                    x-text="number"
                ></button>
            </template>
            <button
                type="button"
                aria-label="{{ \App\Support\InformationCopy::text($dirCopy['next'], ['title' => $title]) }}"
                :disabled="!total || currentPage >= pageCount"
                @click="goToPage(currentPage + 1)"
            >→</button>
        </nav>
    </div>
</div>
