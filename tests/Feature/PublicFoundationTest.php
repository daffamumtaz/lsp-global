<?php

namespace Tests\Feature;

use App\Http\Middleware\SecurityHeaders;
use App\Models\CertificationScheme;
use App\Models\Process;
use App\Models\ProcessStage;
use App\Models\ProcessStep;
use App\Models\SitePage;
use App\Services\ContentDirectoryService;
use App\Services\ProcessQueryService;
use App\Services\PublicSiteDataService;
use App\Support\ContactInfo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PublicFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_filament_login_loads_standalone_theme_without_vite(): void
    {
        $response = $this->get('/admin/login');

        $response->assertOk();
        $response->assertSee('css/filament/admin/theme.css', false);
        $response->assertDontSee('/build/assets/theme-', false);
    }

    public function test_public_layout_renders_chrome_assets_and_single_alpine_bundle(): void
    {
        SitePage::query()->updateOrCreate(['kind' => 'landing'], ['title' => 'Landing', 'content' => SitePage::defaultContent()]);

        $html = Blade::render(<<<'BLADE'
            <x-layouts.public current-page="schemes" title="Test Halaman">
                <main id="main"><p>Konten</p></main>
            </x-layouts.public>
        BLADE);

        $this->assertStringContainsString('<title>Test Halaman</title>', $html);
        $this->assertStringContainsString('<link rel="canonical" href="', $html);
        $this->assertStringContainsString('property="og:title" content="Test Halaman"', $html);
        $this->assertStringContainsString('name="twitter:card" content="summary_large_image"', $html);
        $this->assertStringContainsString('application/ld+json', $html);
        $this->assertStringContainsString('css/public.css', $html);
        $this->assertStringContainsString('js/public/motion.js', $html);
        $this->assertStringContainsString('js/public/nav.js', $html);
        $this->assertStringContainsString('livewire', $html);
        $this->assertStringContainsString('aria-current="page"', $html);
        $this->assertStringContainsString('header-search-dialog', $html);
        $this->assertStringContainsString('contact-bubble-trigger', $html);
        $this->assertStringContainsString('motionControl()', $html);
        $this->assertStringNotContainsString('alpine.min.js', $html);
    }

    public function test_not_found_page_renders_public_layout_with_noindex(): void
    {
        $response = $this->get('/halaman-yang-tidak-ada-123');

        $response->assertNotFound();
        $response->assertSee('Halaman tidak ditemukan');
        $response->assertSee('name="robots" content="noindex, nofollow"', false);
        $response->assertSee('Kembali ke Beranda');
        $response->assertSee('Lihat Skema Sertifikasi');
    }

    public function test_sitemap_lists_static_pages_and_only_active_schemes(): void
    {
        CertificationScheme::factory()->create(['name' => 'Skema Aktif', 'is_active' => true]);
        CertificationScheme::factory()->create(['name' => 'Skema Nonaktif', 'is_active' => false]);

        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $response->assertSee('<loc>'.url('/skema-sertifikasi/skema-aktif').'</loc>', false);
        $response->assertSee('<loc>'.url('/tentang-kami').'</loc>', false);
        $response->assertDontSee('<loc>'.url('/mitra').'</loc>', false);
        $response->assertDontSee('skema-nonaktif', false);
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->assertHeader('Content-Security-Policy');
    }

    public function test_security_headers_middleware_sets_expected_headers(): void
    {
        Route::middleware(SecurityHeaders::class)->get('/__test-headers', fn () => new HttpResponse('ok'));

        $response = $this->get('/__test-headers');

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $this->assertStringContainsString("frame-ancestors 'self'", (string) $response->headers->get('Content-Security-Policy'));
    }

    public function test_shared_services_and_contact_info_match_api_contracts(): void
    {
        $scheme = CertificationScheme::factory()->create(['slug' => 'data-analyst', 'is_active' => true]);
        $process = Process::factory()->create(['slug' => 'uji-daring', 'is_active' => true]);
        $stage = ProcessStage::factory()->create(['process_id' => $process->id, 'is_active' => true]);
        ProcessStep::factory()->create(['stage_id' => $stage->id, 'is_active' => true]);

        $siteData = app(PublicSiteDataService::class);
        $landing = $siteData->landing();
        $this->assertArrayHasKey('identity', $landing);
        $this->assertArrayHasKey('sections', $landing);

        $directory = app(ContentDirectoryService::class)->directory(Request::create('/')->getSchemeAndHttpHost());
        $this->assertSame($scheme->slug, $directory['data']['schemes'][0]['slug']);

        $activeProcess = app(ProcessQueryService::class)->active();
        $this->assertSame('uji-daring', $activeProcess['slug']);

        $contact = ContactInfo::fromIdentity(['brand_name' => 'LSP TIK Global', 'whatsapp' => '08123456789', 'phone' => '021-555', 'email' => 'hi@example.test', 'address' => 'Jakarta', 'whatsapp_message' => 'Halo {brand_name}']);
        $this->assertSame('628123456789', $contact['whatsappNumber']);
        $this->assertStringStartsWith('https://wa.me/628123456789?text=', $contact['whatsappUrl']);
        $this->assertSame('tel:021555', $contact['phoneHref']);
    }
}
