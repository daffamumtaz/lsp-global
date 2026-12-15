@props(['landing' => []])
@php
    $identity = $landing['identity'] ?? [];
    $sections = $landing['sections'] ?? [];
    $socialLinks = \App\Support\SocialMediaLibrary::activeItems($landing['social_links'] ?? []);
    $contactInfo = \App\Support\ContactInfo::fromIdentity($identity);
    $brandName = $identity['brand_name'] ?? 'LSP TIK Global';
@endphp
<footer id="kontak" class="site-footer">
    <div class="footer-inner">
        <div class="footer-intro">
            <h2>{{ $identity['footer_heading'] ?? '' }}</h2>
            @if (! empty($identity['footer_caption']))
                <p>{{ $identity['footer_caption'] }}</p>
            @endif
        </div>

        <div class="footer-columns">
            <div class="footer-identity">
                <a href="{{ url('/') }}" aria-label="{{ $brandName }}, Beranda">
                    <x-public.media-image
                        :src="$identity['logo_url'] ?? null"
                        fallback="imgLogoLspTikGlobal22.png"
                        :alt="$brandName"
                        :width="128"
                        :height="67.24"
                    />
                </a>
                <p>{{ $identity['footer_description'] ?? '' }}</p>
                <p class="footer-license">Nomor Lisensi: <strong>{{ $identity['license_number'] ?? '' }}</strong></p>
            </div>

            <nav aria-label="Navigasi footer">
                <h3>{{ $sections['footer_explore']['title'] ?? 'Jelajahi' }}</h3>
                @if (! empty($sections['footer_explore']['subtitle']))
                    <p>{{ $sections['footer_explore']['subtitle'] }}</p>
                @endif
                <ul>
                    <li><a href="/">Beranda</a></li>
                    <li><a href="/tentang-kami">Tentang Kami</a></li>
                    <li><a href="/skema-sertifikasi">Skema Sertifikasi</a></li>
                    <li><a href="/informasi">Informasi</a></li>
                    <li><a href="/galeri">Galeri</a></li>
                    <li><a href="/tentang-kami#lisensi">Lisensi &amp; Legalitas</a></li>
                    <li><a href="/#mitra">Mitra Kami</a></li>
                    <li><a href="/kontak">Kontak</a></li>
                </ul>
            </nav>

            <div>
                <h3>{{ $sections['footer_contact']['title'] ?? 'Kontak Kami' }}</h3>
                @if (! empty($sections['footer_contact']['subtitle']))
                    <p>{{ $sections['footer_contact']['subtitle'] }}</p>
                @endif
                <address>
                    <a href="{{ $contactInfo['phoneHref'] }}">
                        <x-public.contact-icon kind="phone" />
                        <span>{{ $contactInfo['phone'] }}</span>
                    </a>
                    <a href="{{ $contactInfo['whatsappUrl'] }}" target="_blank" rel="noopener noreferrer">
                        <x-public.contact-icon kind="whatsapp" />
                        <span>{{ $contactInfo['whatsapp'] }} <small>WhatsApp</small></span>
                    </a>
                    <a href="mailto:{{ $contactInfo['email'] }}">
                        <x-public.contact-icon kind="email" />
                        <span>{{ $contactInfo['email'] }}</span>
                    </a>
                    <a href="{{ $contactInfo['mapsUrl'] }}" target="_blank" rel="noopener noreferrer">
                        <x-public.contact-icon kind="location" />
                        <span>{{ $contactInfo['address'] }}<span class="sr-only"> (peta, tab baru)</span></span>
                    </a>
                    @if (! empty($identity['working_hours']))
                        <p>{{ $identity['working_hours'] }}</p>
                    @endif
                </address>

                @if ($socialLinks !== [])
                    <div class="footer-socials">
                        <h3>{{ $sections['footer_social']['title'] ?? 'Media Sosial' }}</h3>
                        @if (! empty($sections['footer_social']['subtitle']))
                            <p>{{ $sections['footer_social']['subtitle'] }}</p>
                        @endif
                        <ul aria-label="Media sosial">
                            @foreach ($socialLinks as $social)
                                <li>
                                    <a href="{{ $social['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $social['label'] }} (tab baru)">
                                        <x-public.social-icon :icon="$social['icon']" :name="$social['label']" />
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </div>

        <p class="footer-copyright">© {{ now()->year }} {{ $brandName }}. {{ $identity['copyright_text'] ?? '' }}</p>
        <x-public.motion-control />
    </div>
</footer>
<x-public.floating-contact :whatsapp-url="$contactInfo['whatsappUrl']" />
