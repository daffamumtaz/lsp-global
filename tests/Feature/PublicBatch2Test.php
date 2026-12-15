<?php

namespace Tests\Feature;

use App\Models\CertificationScheme;
use App\Models\SitePage;
use App\Models\Tuk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicBatch2Test extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_renders_cms_hero_statistics_schemes_reviews_and_partners(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('tuks/mitra-uji.png', 'fake-png');
        Tuk::factory()->create([
            'name' => 'Mitra Uji',
            'website_url' => 'https://mitra.example.test',
            'logo_path' => 'tuks/mitra-uji.png',
            'is_active' => true,
        ]);
        $scheme = CertificationScheme::factory()->create([
            'name' => 'Data Analyst Unggulan',
            'category' => 'Data Management System',
            'level' => 5,
            'price' => 1800000,
            'methods' => ['luring', 'jarak-jauh'],
            'is_active' => true,
        ]);

        $landing = SitePage::defaultContent();
        $landing['highlighted_scheme_ids'] = [(string) $scheme->id];
        $landing['about']['description'] = '<p><strong>Komitmen</strong> kami.</p><ul><li>Terstandar</li></ul><script>alert(1)</script>';
        SitePage::query()->updateOrCreate(['kind' => 'landing'], ['title' => 'Landing Page', 'content' => $landing]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('hero-eyebrow-icon', false);
        $response->assertSee('<p class="hero-eyebrow">Lembaga Sertifikasi Profesi</p>', false);
        $response->assertSee('<h1 id="hero-title"', false);
        $response->assertSeeInOrder(['Lembaga Sertifikasi Profesi', '<h1 id="hero-title"', 'Kompetensi Terstandar untuk Profesional Teknologi Informasi yang Berdaya Saing'], false);
        $response->assertSee('<strong>Komitmen</strong> kami.', false);
        $response->assertSee('<li>Terstandar</li>', false);
        $response->assertDontSee('<script>alert(1)</script>', false);
        $response->assertDontSee('hero-flow-rings', false);
        $response->assertDontSee('partnerCarousel', false);
        $response->assertDontSee('Lihat Seluruh Mitra');
        $response->assertDontSee('Butuh informasi lanjut mengenai sertifikasi?');
        $response->assertSeeInOrder(['Data Analyst Unggulan', 'Lihat Seluruh Sertifikasi']);
        $response->assertSee('Rp 1.800.000');
        $response->assertSee('Daffa Naufal Mumtaz');
        $response->assertSee('Mitra Uji');
        $response->assertSee('js/public/home.js', false);
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_home_page_lists_all_active_partners_without_dedicated_partners_route(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('tuks/aktif.png', 'fake-png');
        Storage::disk('public')->put('tuks/nonaktif.png', 'fake-png');

        Tuk::factory()->create([
            'name' => 'TUK Berlogo Aktif',
            'website_url' => 'https://tuk-aktif.example.test',
            'logo_path' => 'tuks/aktif.png',
            'is_active' => true,
        ]);
        Tuk::factory()->create([
            'name' => 'TUK Tanpa Logo',
            'logo_path' => null,
            'is_active' => true,
        ]);
        Tuk::factory()->create([
            'name' => 'TUK Nonaktif',
            'logo_path' => 'tuks/nonaktif.png',
            'is_active' => false,
        ]);

        $this->get('/mitra')->assertNotFound();

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('partner-cards-grid', false);
        $response->assertSee('TUK Berlogo Aktif');
        $response->assertSee('https://tuk-aktif.example.test', false);
        $response->assertDontSee('TUK Tanpa Logo');
        $response->assertDontSee('TUK Nonaktif');
        $response->assertDontSee('partner-carousel', false);
    }

    public function test_contact_page_renders_details_social_links_map_and_contact_form(): void
    {
        $response = $this->get('/kontak');

        $response->assertOk();
        $response->assertSee('info@lspglobal.id');
        $response->assertSee('contactForm(', false);
        $response->assertSee('js/public/contact-form.js', false);
        $response->assertSee('Hubungi via');
        $response->assertSee('Kirim Pesan');
        $response->assertDontSee('Preferensi balasan');
        $response->assertDontSee('Draf pesan siap');
        $response->assertDontSee('Siapkan draf pesan');
        $response->assertSee('Peta lokasi kantor LSP TIK Global');
        $response->assertSee('Buka Google Maps');
    }
}
