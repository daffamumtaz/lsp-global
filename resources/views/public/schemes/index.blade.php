@php
    $hero = $sections['schemes_hero'] ?? [];
@endphp
<x-layouts.public
    title="Skema Sertifikasi | LSP TIK Global"
    description="Temukan skema sertifikasi berdasarkan bidang, metode pelaksanaan, dan level KKNI."
    current-page="schemes"
    :landing="$landing"
>
    @push('scripts')
        <script src="{{ \App\Support\PublicAsset::versioned('js/public/scheme-tabs.js') }}" defer></script>
    @endpush

    <main id="main" class="bg-white">
        <x-public.internal-hero
            white
            id="schemes-title"
            :title="$hero['title'] ?? 'Skema Sertifikasi'"
        >{{ $hero['subtitle'] ?? '' }}</x-public.internal-hero>

        <livewire:public.scheme-browser />
    </main>
</x-layouts.public>
