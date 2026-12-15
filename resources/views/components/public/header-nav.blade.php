@props(['currentPage' => 'home'])
@php
    $navigation = [
        ['key' => 'home', 'label' => 'Beranda', 'href' => '/'],
        [
            'key' => 'about',
            'label' => 'Tentang Kami',
            'href' => '/tentang-kami',
            'sections' => [
                ['Tentang Kami', '/tentang-kami#tentang-kami'],
                ['Visi & Misi', '/tentang-kami#visi-misi'],
                ['Struktur', '/tentang-kami#struktur'],
                ['Lisensi', '/tentang-kami#lisensi'],
            ],
        ],
        ['key' => 'schemes', 'label' => 'Skema Sertifikasi', 'href' => '/skema-sertifikasi'],
        [
            'key' => 'information',
            'label' => 'Informasi',
            'href' => '/informasi',
            'sections' => [
                ['Tempat Uji Kompetensi (TUK)', '/informasi#tuk'],
                ['Asesor Kompetensi', '/informasi#asesor'],
                ['Alur Asesmen Daring', '/informasi#alur-asesmen'],
            ],
        ],
        ['key' => 'gallery', 'label' => 'Galeri', 'href' => '/galeri'],
        ['key' => 'contact', 'label' => 'Kontak', 'href' => '/kontak'],
    ];
@endphp
<div
    class="header-navigation"
    x-data="headerNav()"
    x-on:pointerdown.window="outside($event)"
    x-on:focusout="rootBlur($event)"
    x-on:keydown.escape.prevent="escape()"
>
    <button
        x-ref="menuButton"
        class="mobile-menu-toggle"
        type="button"
        x-bind:aria-expanded="String(mobileOpen)"
        aria-expanded="false"
        aria-controls="main-navigation"
        x-on:click="toggleMobile()"
    >
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path x-bind:d="mobileOpen ? 'm6 6 12 12M6 18 18 6' : 'M4 6h16M4 12h16M4 18h16'" d="M4 6h16M4 12h16M4 18h16" />
        </svg>
        Menu
    </button>

    <nav id="main-navigation" aria-label="Navigasi utama" class="main-navigation" x-bind:data-open="String(mobileOpen)" data-open="false">
        <ul class="navigation-list">
            @foreach ($navigation as $item)
                @if (! empty($item['sections']))
                    <li
                        class="about-navigation"
                        x-on:focusout="itemBlur($event, '{{ $item['key'] }}')"
                        x-on:mouseenter="hoverOpen('{{ $item['key'] }}')"
                        x-on:mouseleave="hoverClose($event, '{{ $item['key'] }}')"
                    >
                        <div class="about-navigation-trigger">
                            <a
                                href="{{ $item['href'] }}"
                                @if ($currentPage === $item['key']) aria-current="page" @endif
                                x-on:click="close()"
                            >{{ $item['label'] }}</a>
                            <button
                                type="button"
                                data-dropdown-button="{{ $item['key'] }}"
                                aria-label="Bagian {{ $item['label'] }}"
                                x-bind:aria-expanded="String(openDropdown === '{{ $item['key'] }}')"
                                aria-expanded="false"
                                aria-controls="{{ $item['key'] }}-navigation-links"
                                x-on:click="toggleDropdown('{{ $item['key'] }}')"
                            >
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path d="m6 9 6 6 6-6" />
                                </svg>
                            </button>
                        </div>
                        <ul
                            id="{{ $item['key'] }}-navigation-links"
                            class="about-dropdown"
                            x-bind:hidden="openDropdown !== '{{ $item['key'] }}'"
                            hidden
                        >
                            @foreach ($item['sections'] as [$label, $href])
                                <li><a href="{{ $href }}" x-on:click="close()">{{ $label }}</a></li>
                            @endforeach
                        </ul>
                    </li>
                @else
                    <li>
                        <a
                            href="{{ $item['href'] }}"
                            @if ($currentPage === $item['key']) aria-current="page" @endif
                            x-on:click="close()"
                        >{{ $item['label'] }}</a>
                    </li>
                @endif
            @endforeach
        </ul>
    </nav>
</div>
