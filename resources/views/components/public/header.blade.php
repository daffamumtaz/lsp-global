@props([
    'currentPage' => 'home',
    'identity' => [],
])
@php
    $brandName = $identity['brand_name'] ?? 'LSP TIK Global';
    $showClosedNotice = (bool) ($identity['registration_closed_notice_enabled'] ?? true);
    $noticeColor = in_array($identity['registration_closed_notice_color'] ?? 'amber', ['amber', 'blue', 'red', 'green', 'slate'], true)
        ? ($identity['registration_closed_notice_color'] ?? 'amber')
        : 'amber';
    $noticeIcon = (string) ($identity['registration_closed_notice_icon'] ?? 'alert-triangle');
    $rawNoticeText = trim((string) ($identity['registration_closed_notice_text'] ?? 'Pendaftaran sertifikasi sedang dalam tahap persiapan dan belum tersedia. [Hubungi kami](/kontak) untuk info lebih lanjut!'));
    $noticeHtml = preg_replace_callback(
        '/\[([^\]]+)\]\(((?:\/[^\s)]*|https?:\/\/[^\s)]+))\)/',
        static fn (array $matches): string => '<a href="'.e($matches[2]).'">'.e($matches[1]).'</a>',
        e($rawNoticeText)
    );
@endphp
<header id="beranda" class="site-header-shell">
    <a href="#main" class="skip-link">Lewati ke konten</a>
    <div class="site-header">
        <a href="{{ url('/') }}" class="header-brand" aria-label="{{ $brandName }}, Beranda">
            <x-public.media-image
                :src="$identity['logo_url'] ?? null"
                fallback="imgLogoLspTikGlobal22.png"
                :alt="$brandName"
                :width="170"
                :height="89"
            />
        </a>
        <x-public.header-nav :current-page="$currentPage" />
        <div class="header-search">
            <x-public.header-search />
        </div>
    </div>
    @if ($showClosedNotice && $rawNoticeText !== '')
        <aside class="site-announcement site-announcement--{{ $noticeColor }}" aria-label="Peringatan penting">
            <div class="site-announcement-inner">
                <x-public.glyph :name="$noticeIcon" fallback="alert-triangle" stroke-width="2.2" class="site-announcement-icon" />
                <p>{!! $noticeHtml !!}</p>
            </div>
        </aside>
    @endif
</header>
