@props([
    'units' => [],
    'basicRequirements' => [],
    'administrativeRequirements' => [],
    'headings' => [],
])
@php
    $uid = uniqid('scheme-tabs-');
    $reqHeading = $headings['scheme_requirements'] ?? ['title' => 'Persyaratan', 'subtitle' => ''];
    $unitsHeading = $headings['scheme_units'] ?? ['title' => 'Unit Kompetensi', 'subtitle' => ''];
    $basicHeading = $headings['scheme_basic'] ?? ['title' => 'Persyaratan Dasar', 'subtitle' => ''];
    $adminHeading = $headings['scheme_administrative'] ?? ['title' => 'Persyaratan Administrasi', 'subtitle' => ''];
    $unitList = array_values(is_array($units) ? $units : []);
@endphp
<div x-data="schemeDetailTabs()">
    <div class="scheme-tabs" role="tablist" aria-label="Detail sertifikasi">
        <button
            type="button"
            role="tab"
            id="{{ $uid }}-tab-0"
            aria-controls="{{ $uid }}-panel-0"
            aria-selected="true"
            :aria-selected="active === 0 ? 'true' : 'false'"
            tabindex="0"
            :tabindex="active === 0 ? 0 : -1"
            x-ref="tab0"
            @click="selectTab(0)"
            @keydown="onTabKeyDown($event, 0)"
        >{{ $reqHeading['title'] ?? 'Persyaratan' }}</button>
        <button
            type="button"
            role="tab"
            id="{{ $uid }}-tab-1"
            aria-controls="{{ $uid }}-panel-1"
            aria-selected="false"
            :aria-selected="active === 1 ? 'true' : 'false'"
            tabindex="-1"
            :tabindex="active === 1 ? 0 : -1"
            x-ref="tab1"
            @click="selectTab(1)"
            @keydown="onTabKeyDown($event, 1)"
        >{{ $unitsHeading['title'] ?? 'Unit Kompetensi' }}</button>
    </div>

    <div
        class="scheme-tab-panel"
        role="tabpanel"
        id="{{ $uid }}-panel-0"
        aria-labelledby="{{ $uid }}-tab-0"
        tabindex="0"
        :hidden="active !== 0"
    >
        @if (! empty($reqHeading['subtitle']))
            <p>{{ $reqHeading['subtitle'] }}</p>
        @endif
        <section class="scheme-requirements" aria-labelledby="{{ $uid }}-basic">
            <h2 id="{{ $uid }}-basic">{{ $basicHeading['title'] ?? 'Persyaratan Dasar' }}</h2>
            @if (! empty($basicHeading['subtitle']))
                <p>{{ $basicHeading['subtitle'] }}</p>
            @endif
            <ul>
                @foreach ($basicRequirements as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>
        </section>
        <section class="scheme-requirements" aria-labelledby="{{ $uid }}-administrative">
            <h2 id="{{ $uid }}-administrative">{{ $adminHeading['title'] ?? 'Persyaratan Administrasi' }}</h2>
            @if (! empty($adminHeading['subtitle']))
                <p>{{ $adminHeading['subtitle'] }}</p>
            @endif
            <ul>
                @foreach ($administrativeRequirements as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>
        </section>
    </div>

    <div
        class="scheme-tab-panel"
        role="tabpanel"
        id="{{ $uid }}-panel-1"
        aria-labelledby="{{ $uid }}-tab-1"
        tabindex="0"
        hidden
        :hidden="active !== 1"
    >
        @if (! empty($unitsHeading['subtitle']))
            <p>{{ $unitsHeading['subtitle'] }}</p>
        @endif
        <table x-ref="unitTable" class="scheme-unit-table">
            <caption class="sr-only">Unit kompetensi untuk skema sertifikasi</caption>
            <colgroup>
                <col class="scheme-number-column">
                <col class="scheme-code-column">
                <col>
            </colgroup>
            <thead>
                <tr>
                    <th scope="col">No.</th>
                    <th scope="col">Kode Unit</th>
                    <th scope="col">Judul Unit</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($unitList as $index => $unit)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $unit['code'] ?? '' }}</td>
                        <td>{{ $unit['title'] ?? '' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if (count($unitList) === 0)
            <p class="scheme-helper">Unit kompetensi belum tersedia.</p>
        @endif
    </div>
</div>
