<x-layouts.public
    title="Halaman tidak ditemukan | LSP TIK Global"
    description="Halaman yang Anda cari tidak tersedia atau telah dipindahkan."
    :noindex="true"
>
    <main id="main" class="bg-white">
        <x-public.internal-hero white id="not-found-title" title="Halaman tidak ditemukan">
            Halaman yang Anda cari tidak tersedia atau telah dipindahkan.
        </x-public.internal-hero>
        <section class="public-error-section" aria-label="Tautan kembali">
            <div class="public-error-card">
                <p>Gunakan navigasi di atas atau kembali ke halaman utama untuk melihat informasi sertifikasi LSP TIK Global.</p>
                <div class="public-error-actions">
                    <a href="{{ url('/') }}" class="action-button inline-flex min-h-[44px] items-center justify-center rounded-lg bg-brand-dark px-5 py-3 font-semibold text-white">
                        Kembali ke Beranda
                    </a>
                    <a href="{{ url('/skema-sertifikasi') }}" class="action-button inline-flex min-h-[44px] items-center justify-center rounded-lg bg-white px-5 py-3 font-semibold text-brand-dark">
                        Lihat Skema Sertifikasi
                    </a>
                </div>
            </div>
        </section>
    </main>
</x-layouts.public>
