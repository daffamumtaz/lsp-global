<x-layouts.public
    title="Struktur Organisasi"
    :noindex="true"
    :without-chrome="true"
    :landing="$landing"
>
    @push('scripts')
        <script src="{{ \App\Support\PublicAsset::versioned('js/public/organization-chart.js') }}" defer></script>
    @endpush

    <main>
        <x-public.organization-chart :nodes="$organizationNodes" />
    </main>
</x-layouts.public>
