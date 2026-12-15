<x-layouts.public
    title="Preview Alur Asesmen | LSP TIK Global"
    current-page="information"
    :noindex="true"
    :landing="$landing"
>
    @push('scripts')
        <script src="{{ \App\Support\PublicAsset::versioned('js/public/information.js') }}" defer></script>
    @endpush

    <main id="main" class="info-section">
        <div class="info-inner">
            <h1 class="sr-only">Preview Alur Asesmen</h1>
            <x-public.certification-stepper
                :process="$process"
                :unavailable="$unavailable"
                :preview="true"
                :copy="$copy['flow'] ?? []"
                heading-id="flow-preview-title"
            />
        </div>
    </main>
</x-layouts.public>
