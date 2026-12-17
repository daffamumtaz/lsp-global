<?php

namespace App\Services;

use App\Http\Resources\LandingPageContentResource;
use App\Http\Resources\ProfilePageContentResource;
use App\Models\OrganizationPosition;
use App\Models\SitePage;
use App\Observers\ContentDirectoryObserver;
use App\Support\SocialMediaLibrary;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

class PublicSiteDataService
{
    /**
     * Konten halaman depan untuk tampilan publik.
     *
     * @return array<string, mixed>
     */
    public function landing(): array
    {
        $page = $this->page('landing');

        return (new LandingPageContentResource($page))->resolve(request());
    }

    /**
     * Fallback aman untuk layout/halaman error agar 404 tetap tampil meski DB belum siap.
     *
     * @return array<string, mixed>
     */
    public function landingSafe(): array
    {
        try {
            return $this->landing();
        } catch (Throwable) {
            $defaults = SitePage::defaultContent();
            $sections = json_decode((string) file_get_contents(resource_path('data/section-headings.json')), true, 512, JSON_THROW_ON_ERROR);

            return [
                'sections' => $sections,
                'identity' => [
                    'brand_name' => 'LSP TIK Global',
                    'phone' => '021-27651353',
                    'email' => 'info@lspglobal.id',
                    'whatsapp' => '+62 851-9553-3360',
                    'address' => 'Jl. Lebak Bulus Raya Komplek Ruko Victory 88 No. 88 B, Cilandak, Jakarta Selatan',
                    'maps_url' => null,
                    'working_hours' => '',
                    'license_number' => 'BNSP-LSP-2150-ID',
                    'registration_closed_notice_enabled' => true,
                    'registration_closed_notice_color' => 'amber',
                    'registration_closed_notice_icon' => 'alert-triangle',
                    'registration_closed_notice_text' => 'Pendaftaran sertifikasi sedang dalam tahap persiapan dan belum tersedia. [Hubungi kami](/kontak) untuk info lebih lanjut!',
                    'whatsapp_message' => 'Halo LSP TIK Global, saya ingin bertanya tentang sertifikasi.',
                    'whatsapp_registration_message' => 'Halo {brand_name}, saya ingin mendaftar sertifikasi skema {scheme_name}.',
                    'whatsapp_contact_message' => '',
                    'copyright_text' => 'All rights reserved.',
                    'logo_url' => null,
                    'icon_url' => null,
                    'favicon_url' => null,
                    'footer_heading' => 'Bersama Membangun Kompetensi',
                    'footer_caption' => 'Kami hadir untuk bersama membangun kompetensi yang terpercaya.',
                    'footer_description' => 'Lembaga Sertifikasi Profesi bidang Teknologi Informasi & Komunikasi berlisensi BNSP.',
                ],
                'hero' => $defaults['hero'],
                'about' => [
                    'hook' => $defaults['about']['hook'],
                    'description' => SitePage::formatRichText($defaults['about']['description'] ?? ''),
                ],
                'why_us' => $defaults['why_us'],
                'social_links' => SocialMediaLibrary::activeItems($defaults['social_links']),
                'highlighted_scheme_ids' => [],
                'statistics' => [],
                'reviews' => ['hook' => $defaults['reviews']['hook'], 'description' => $defaults['reviews']['description'], 'items' => []],
                'partners' => [],
                'partners_section' => $defaults['partners_section'],
                'updated_at' => null,
            ];
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function profile(): array
    {
        $page = $this->page('profile');

        return (new ProfilePageContentResource($page))->resolve(request());
    }

    /**
     * @return array<string, array<string, string>>
     */
    public function information(): array
    {
        $page = $this->page('information');

        return $page->informationContent();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function organization(): array
    {
        return array_map(static function (array $node): array {
            unset($node['depth']);

            return $node;
        }, OrganizationPosition::hierarchyRows(true));
    }

    private function page(string $kind): SitePage
    {
        $load = fn (): ?SitePage => SitePage::query()->where('kind', $kind)->first();
        if (DB::connection()->transactionLevel() > 0) {
            return $load() ?? new SitePage(['kind' => $kind]);
        }

        $version = Cache::get(ContentDirectoryObserver::CACHE_VERSION_KEY, 'initial');
        // Cache plain attribute arrays rather than Eloquent models because serializable_classes is disabled.
        $attributes = Cache::remember("site-page:v2:{$version}:{$kind}", 60, static function () use ($load): ?array {
            $page = $load();

            return $page instanceof SitePage ? $page->getAttributes() : null;
        });

        if (is_array($attributes)) {
            return (new SitePage)->newFromBuilder($attributes);
        }

        return new SitePage(['kind' => $kind]);
    }
}
