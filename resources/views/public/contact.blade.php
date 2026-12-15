<x-layouts.public
    title="Kontak | LSP TIK Global"
    description="Hubungi LSP TIK Global untuk informasi sertifikasi, kerja sama, serta masukan dan saran."
    current-page="contact"
    :landing="$landing"
>
    @push('scripts')
        <script src="{{ \App\Support\PublicAsset::versioned('js/public/contact-form.js') }}" defer></script>
    @endpush

    <main id="main" class="bg-white">
        <x-public.internal-hero white id="contact-title" :title="$sections['contact_hero']['title'] ?? 'Kontak Kami'">
            {{ $sections['contact_hero']['subtitle'] ?? '' }}
        </x-public.internal-hero>

        <div class="contact-page-content">
            <div class="contact-layout">
                <aside class="contact-info">
                    <div>
                        <h2>{{ $sections['contact_info']['title'] ?? '' }}</h2>
                        <p class="mt-4">{{ $sections['contact_info']['subtitle'] ?? '' }}</p>
                    </div>
                    <div>
                        <h3>{{ $sections['contact_details']['title'] ?? '' }}</h3>
                        @if (! empty($sections['contact_details']['subtitle']))
                            <p>{{ $sections['contact_details']['subtitle'] }}</p>
                        @endif
                        <address>
                            <a href="{{ $contactInfo['phoneHref'] }}">Telepon: {{ $contactInfo['phone'] }}</a>
                            <a href="{{ $contactInfo['whatsappUrl'] }}" target="_blank" rel="noopener noreferrer">WhatsApp: {{ $contactInfo['whatsapp'] }}<span class="sr-only"> (tab baru)</span></a>
                            <a href="mailto:{{ $contactInfo['email'] }}">{{ $contactInfo['email'] }}</a>
                            <p>{{ $contactInfo['address'] }}</p>
                            @if (! empty($identity['working_hours']))
                                <p>{{ $identity['working_hours'] }}</p>
                            @endif
                        </address>
                    </div>
                    @php($activeSocialLinks = \App\Support\SocialMediaLibrary::activeItems($socialLinks ?? []))
                    @if ($activeSocialLinks !== [])
                        <div>
                            <h3>{{ $sections['contact_socials']['title'] ?? '' }}</h3>
                            @if (! empty($sections['contact_socials']['subtitle']))
                                <p>{{ $sections['contact_socials']['subtitle'] }}</p>
                            @endif
                            <div class="contact-socials">
                                @foreach ($activeSocialLinks as $social)
                                    <a href="{{ $social['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $social['label'] }} (tab baru)">
                                        <x-public.social-icon :icon="$social['icon']" :name="$social['label']" />
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </aside>

                <x-public.contact-form :destination="$contactInfo" :heading="$sections['contact_form'] ?? []" />
            </div>

            <section class="contact-location" aria-labelledby="location-title">
                <h2 id="location-title">{{ $sections['contact_location']['title'] ?? '' }}</h2>
                <p>{{ $sections['contact_location']['subtitle'] ?? '' }}</p>
                <address>{{ $contactInfo['address'] }}</address>
                <div class="contact-map">
                    <iframe
                        title="Peta lokasi kantor LSP TIK Global"
                        src="{{ $contactInfo['mapEmbedUrl'] }}"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                        allowfullscreen
                    ></iframe>
                </div>
                <div class="contact-actions">
                    <a href="{{ $contactInfo['mapsUrl'] }}" target="_blank" rel="noopener noreferrer" class="contact-secondary">Buka Google Maps ↗<span class="sr-only"> (tab baru)</span></a>
                    <a href="{{ $contactInfo['directionsUrl'] }}" target="_blank" rel="noopener noreferrer" class="contact-primary">Petunjuk arah ↗<span class="sr-only"> (tab baru)</span></a>
                </div>
                <p class="contact-map-help">Jika peta tidak tampil, gunakan tombol Google Maps atau Petunjuk arah.</p>
            </section>
        </div>
    </main>
</x-layouts.public>
