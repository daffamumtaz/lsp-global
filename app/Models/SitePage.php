<?php

namespace App\Models;

use App\Support\SocialMediaLibrary;
use Database\Factories\SitePageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class SitePage extends Model
{
    /** @use HasFactory<SitePageFactory> */
    use HasFactory, LogsActivity;

    protected $fillable = ['kind', 'title', 'summary', 'body', 'content'];

    protected function casts(): array
    {
        return ['content' => 'array'];
    }

    /** @return array<string, mixed> */
    public static function defaultContent(): array
    {
        $review = [
            'name' => 'Daffa Naufal Mumtaz',
            'occupation' => 'Head of XYZ Company, West Java',
            'quote' => 'Proses pendaftaran hingga pelaksanaan Uji Kompetensi berjalan sangat lancar. Skema sertifikasinya benar-benar relevan dengan teknologi yang saya gunakan sehari-hari.',
            'photo_path' => null,
            'visible' => true,
        ];

        return [
            'hero' => [
                'title' => 'Lembaga Sertifikasi Profesi',
                'hook' => 'Kompetensi Terstandar untuk Profesional Teknologi Informasi yang Berdaya Saing',
                'description' => 'LSP TIK Global menyelenggarakan sertifikasi kompetensi di bidang Teknologi Informasi dan Komunikasi yang mengacu pada Standar Kompetensi Kerja Nasional dan kebutuhan industri.',
                'strengths' => ['Lisensi Resmi BNSP', 'Kompetensi Terverifikasi', 'Asesor Profesional Berpengalaman', 'Jejaring Profesional luas', 'Relevan dengan Industri'],
                'video_path' => null,
                'poster_path' => null,
            ],
            'about' => [
                'hook' => 'Tentang LSP TIK Global',
                'description' => '<p>LSP TIK Global berkomitmen membangun SDM yang kompeten dan profesional melalui sertifikasi kompetensi yang relevan dengan kebutuhan industri.</p><p>Sebagai Lembaga Sertifikasi Profesi di bidang Teknologi Informasi dan Komunikasi, kami hadir untuk memberikan pengakuan atas kompetensi yang dimiliki individu melalui proses asesmen yang objektif, terukur, dan mengacu pada standar kompetensi yang berlaku.</p><p>Dengan beragam skema sertifikasi di bidang IT dan digital serta didukung oleh asesor kompeten, LSP TIK Global membuka kesempatan bagi mahasiswa, profesional, maupun talenta digital untuk membuktikan keahlian, memperkuat kredibilitas profesional, dan meningkatkan daya saing di tengah perkembangan industri yang semakin dinamis.</p><p>Bagi kami, sertifikasi bukan sekadar tentang mendapatkan sertifikat, tetapi tentang memastikan setiap kompetensi memiliki bukti, pengakuan, dan nilai yang dapat dibawa untuk melangkah lebih jauh.</p>',
            ],
            'why_us' => [
                'hook' => 'Mengapa Memilih Sertifikasi di LSP TIK Global?',
                'description' => 'Raih pengakuan kompetensi profesional di bidang Teknologi Informasi dan Komunikasi melalui layanan sertifikasi yang kredibel, fleksibel, dan relevan dengan kebutuhan industri.',
                'features' => [
                    [
                        'title' => 'Asesor dari Kalangan Praktisi dan Akademisi',
                        'caption' => 'Didukung oleh asesor kompetensi dari kalangan praktisi industri dan akademisi yang memiliki keahlian serta pengalaman di bidang teknologi informasi dan komunikasi.',
                        'icon' => 'users',
                        'href' => '/informasi#asesor',
                        'visible' => true,
                    ],
                    [
                        'title' => 'Sertifikasi Jarak Jauh (SJJ)',
                        'caption' => 'Tersedia skema sertifikasi dengan metode asesmen jarak jauh berbasis teknologi digital, memungkinkan peserta mengikuti uji kompetensi tanpa terkendala lokasi.',
                        'icon' => 'globe',
                        'href' => '/informasi#alur-asesmen',
                        'visible' => true,
                    ],
                    [
                        'title' => 'Pelaksanaan Uji Kompetensi yang Fleksibel',
                        'caption' => 'Pelaksanaan uji kompetensi dengan pilihan jadwal dan metode asesmen yang dapat disesuaikan dengan kebutuhan individu, institusi pendidikan, maupun perusahaan.',
                        'icon' => 'calendar',
                        'href' => '/skema-sertifikasi',
                        'visible' => true,
                    ],
                    [
                        'title' => 'Jaringan Tempat Uji Kompetensi di Berbagai Daerah',
                        'caption' => 'Didukung oleh jaringan Tempat Uji Kompetensi (TUK) yang tersebar di berbagai wilayah Indonesia untuk mempermudah akses terhadap layanan sertifikasi profesi.',
                        'icon' => 'network',
                        'href' => '/informasi#tuk',
                        'visible' => true,
                    ],
                ],
            ],
            'social_links' => SocialMediaLibrary::defaultItems(),
            'partners_section' => ['hook' => 'Mitra Kami', 'description' => 'Dipercaya oleh berbagai perusahaan dan institusi pendidikan'],
            'highlighted_scheme_ids' => [],
            'reviews' => [
                'hook' => 'Review Kami',
                'description' => 'Apa kata mereka tentang LSP TIK Global?',
                'items' => [$review, $review, $review],
            ],
        ];
    }

    /** @return array<string, mixed> */
    public function landingContent(): array
    {
        $defaults = self::defaultContent();
        $content = array_replace($defaults, $this->content ?? []);

        foreach (['hero', 'about', 'why_us', 'reviews', 'partners_section'] as $section) {
            $content[$section] = array_replace($defaults[$section], $content[$section] ?? []);
        }
        $content['social_links'] = SocialMediaLibrary::normalize($this->content['social_links'] ?? $defaults['social_links']);

        $content['why_us']['features'] = array_map(static fn (array $item): array => [
            ...$item,
            'href' => $item['href'] ?? match ($item['icon'] ?? null) {
                'users' => '/informasi#asesor',
                'globe' => '/informasi#alur-asesmen',
                'calendar' => '/skema-sertifikasi',
                'network' => '/informasi#tuk',
                default => '/tentang-kami#lisensi',
            },
        ], $content['why_us']['features']);

        return $content;
    }

    public static function formatRichText(?string $value): string
    {
        $trimmed = trim((string) $value);
        if ($trimmed === '') {
            return '';
        }

        if (preg_match('/<\s*(p|ul|ol|li|strong|em|b|i|s|u|br|a|h[1-6]|blockquote)\b/i', $trimmed) === 1) {
            return Str::sanitizeHtml($trimmed);
        }

        $paragraphs = array_values(array_filter(
            preg_split('/\r?\n\s*\r?\n/', $trimmed) ?: [],
            static fn (string $paragraph): bool => trim($paragraph) !== '',
        ));

        return implode('', array_map(
            static fn (string $paragraph): string => '<p>'.nl2br(e(trim($paragraph)), false).'</p>',
            $paragraphs,
        ));
    }

    /** @return array<string, mixed> */
    public static function defaultProfileContent(): array
    {
        return json_decode(file_get_contents(resource_path('data/profile.json')), true, 512, JSON_THROW_ON_ERROR);
    }

    public static function defaultInformationContent(): array
    {
        return json_decode(file_get_contents(resource_path('data/information.json')), true, 512, JSON_THROW_ON_ERROR);
    }

    public function informationContent(): array
    {
        $defaults = self::defaultInformationContent();
        $content = [];
        foreach ($defaults as $section => $fields) {
            foreach ($fields as $field => $default) {
                $value = $this->content[$section][$field] ?? $default;
                $content[$section][$field] = is_string($value) ? $value : $default;
            }
        }

        return $content;
    }

    /** @return array<string, mixed> */
    public function profileContent(): array
    {
        $defaults = self::defaultProfileContent();
        $content = array_replace($defaults, $this->content ?? []);
        foreach (['profile', 'vision'] as $section) {
            $content[$section] = array_replace($defaults[$section], $content[$section] ?? []);
        }

        $numbers = array_column($defaults['certificates'], 'number', 'title');
        foreach ($content['certificates'] as &$certificate) {
            $certificate['number'] ??= $numbers[$certificate['title']] ?? '';
        }
        unset($certificate);

        return $content;
    }

    public static function sectionHeadings(): array
    {
        $defaults = json_decode(file_get_contents(resource_path('data/section-headings.json')), true, 512, JSON_THROW_ON_ERROR);
        $saved = self::query()->where('kind', 'sections')->value('content') ?? [];

        return array_replace_recursive($defaults, array_intersect_key($saved, $defaults));
    }

    public static function identityContent(): array
    {
        $defaults = [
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
            'whatsapp_contact_message' => "Subjek: {subject}\nNama: {name}\nInstansi: {institution}\nNomor WhatsApp: {phone}\n\n{message}",
            'copyright_text' => 'All rights reserved.',
            'logo_path' => null, 'icon_path' => null, 'favicon_path' => null, 'admin_favicon_path' => null,
            'footer_heading' => 'Bersama Membangun Kompetensi',
            'footer_caption' => 'Kami hadir untuk bersama membangun kompetensi yang terpercaya.',
            'footer_description' => 'Lembaga Sertifikasi Profesi bidang Teknologi Informasi & Komunikasi berlisensi BNSP.',
            'social_links' => SocialMediaLibrary::normalize(self::query()->where('kind', 'landing')->first()?->content['social_links'] ?? SocialMediaLibrary::defaultItems()),
        ];
        $saved = self::query()->where('kind', 'identity')->first()?->content ?? [];
        $content = array_replace($defaults, $saved);
        if (array_key_exists('social_links', $saved)) {
            $content['social_links'] = SocialMediaLibrary::normalize($saved['social_links']);
        }

        return $content;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty();
    }
}
