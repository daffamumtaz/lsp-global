@props([
    'title' => null,
    'description' => null,
    'currentPage' => 'home',
    'noindex' => false,
    'withoutChrome' => false,
    'landing' => null,
    'canonical' => null,
    'ogImage' => null,
    'ogType' => 'website',
    'schemeName' => null,
])
@php
    $site = $landing ?? app(\App\Services\PublicSiteDataService::class)->landingSafe();
    $identity = $site['identity'] ?? [];
    $pageTitle = $title ?: ($identity['brand_name'] ?? 'LSP TIK Global');
    $pageDescription = $description ?: ($identity['footer_description'] ?? '');
    $favicon = $identity['favicon_url'] ?? $identity['icon_url'] ?? asset('favicon.ico');
    $appleIcon = $identity['icon_url'] ?? null;
    $canonicalUrl = $canonical ?: url()->current();
    $metaImage = $ogImage ?: ($identity['logo_url'] ?? $identity['icon_url'] ?? asset('figma/imgLogoLspTikGlobal22.png'));
    $organization = array_filter([
        '@id' => url('/').'#organization',
        '@type' => 'Organization',
        'name' => $identity['brand_name'] ?? 'LSP TIK Global',
        'url' => url('/'),
        'logo' => $metaImage,
        'description' => $identity['footer_description'] ?? null,
        'email' => $identity['email'] ?? null,
        'telephone' => $identity['phone'] ?? null,
        'address' => $identity['address'] ?? null,
        'sameAs' => array_values(array_filter(array_map(
            static fn (array $item): ?string => filled($item['url'] ?? null) ? (string) $item['url'] : null,
            $site['social_links'] ?? [],
        ))),
    ], static fn (mixed $value): bool => $value !== null && $value !== '' && $value !== []);
    $graph = [$organization, [
        '@type' => 'WebSite',
        '@id' => url('/').'#website',
        'url' => url('/'),
        'name' => $organization['name'],
        'publisher' => ['@id' => $organization['@id']],
    ]];
    if ($currentPage !== 'home') {
        $breadcrumbs = [['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => url('/')]];
        if ($schemeName !== null) {
            $breadcrumbs[] = ['@type' => 'ListItem', 'position' => 2, 'name' => 'Skema Sertifikasi', 'item' => route('public.schemes.index')];
            $graph[] = [
                '@type' => 'Service',
                'name' => $schemeName,
                'serviceType' => 'Sertifikasi kompetensi',
                'url' => $canonicalUrl,
                'provider' => ['@id' => $organization['@id']],
            ];
        }
        $breadcrumbs[] = ['@type' => 'ListItem', 'position' => count($breadcrumbs) + 1, 'name' => $schemeName ?? $pageTitle, 'item' => $canonicalUrl];
        $graph[] = ['@type' => 'BreadcrumbList', 'itemListElement' => $breadcrumbs];
    }
    $structuredData = json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
@endphp
<!DOCTYPE html>
<html lang="id" data-scroll-behavior="smooth" class="antialiased">
<head>
    <meta charset="utf-8">
    <meta name="theme-color" content="#ffffff">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle }}</title>
    @if ($pageDescription)
        <meta name="description" content="{{ $pageDescription }}">
    @endif
    @if ($noindex)
        <meta name="robots" content="noindex, nofollow">
    @else
        <link rel="canonical" href="{{ $canonicalUrl }}">
        <meta property="og:locale" content="id_ID">
        <meta property="og:type" content="{{ $ogType }}">
        <meta property="og:site_name" content="{{ $identity['brand_name'] ?? 'LSP TIK Global' }}">
        <meta property="og:title" content="{{ $pageTitle }}">
        @if ($pageDescription)
            <meta property="og:description" content="{{ $pageDescription }}">
        @endif
        <meta property="og:url" content="{{ $canonicalUrl }}">
        <meta property="og:image" content="{{ $metaImage }}">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="{{ $pageTitle }}">
        @if ($pageDescription)
            <meta name="twitter:description" content="{{ $pageDescription }}">
        @endif
        <meta name="twitter:image" content="{{ $metaImage }}">
        <script type="application/ld+json">{!! $structuredData !!}</script>
    @endif
    <link rel="icon" href="{{ $favicon }}">
    @if ($appleIcon)
        <link rel="apple-touch-icon" href="{{ $appleIcon }}">
    @endif
    <link rel="stylesheet" href="{{ \App\Support\PublicAsset::versioned('css/public.css') }}">
    @stack('styles')
    @livewireStyles
    <script src="{{ \App\Support\PublicAsset::versioned('js/public/motion.js') }}"></script>
</head>
<body>
    @unless ($withoutChrome)
        <x-public.header :current-page="$currentPage" :identity="$identity" />
    @endunless

    {{ $slot }}

    @unless ($withoutChrome)
        <x-public.footer :landing="$site" />
    @endunless

    @livewireScripts
    <script src="{{ \App\Support\PublicAsset::versioned('js/public/nav.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
