@php
    $hero = $sections['gallery_hero'] ?? [];
@endphp
<x-layouts.public
    title="Galeri | LSP TIK Global"
    description="Jelajahi album foto dan video kegiatan sertifikasi LSP TIK Global berdasarkan tahun."
    current-page="gallery"
    :landing="$landing"
>
    @push('scripts')
        <script src="{{ \App\Support\PublicAsset::versioned('js/public/gallery-viewer.js') }}" defer></script>
    @endpush

    <main id="main" class="bg-white">
        <x-public.internal-hero
            white
            id="gallery-title"
            :title="$hero['title'] ?? 'Galeri'"
        >{{ $hero['subtitle'] ?? '' }}</x-public.internal-hero>

        <livewire:public.gallery-browser />
        <x-public.gallery-viewer />
    </main>
</x-layouts.public>
