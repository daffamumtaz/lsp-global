<?php

namespace Tests\Feature;

use App\Jobs\RunBackup;
use App\Models\CertificationScheme;
use App\Models\SitePage;
use App\Services\TurnstileVerifier;
use App\Support\BackupStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class Phase16HardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_trusted_proxy_cidrs_apply_to_requests_and_https_headers(): void
    {
        config(['trustedproxy.proxies' => ['192.0.2.0/24']]);
        Route::get('/phase16-proxy', fn (Request $request): array => [
            'ip' => $request->ip(),
            'secure' => $request->isSecure(),
        ]);

        $headers = ['X-Forwarded-For' => '198.51.100.13', 'X-Forwarded-Proto' => 'https'];

        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.12'])
            ->get('http://localhost/phase16-proxy', $headers)
            ->assertOk()
            ->assertExactJson(['ip' => '198.51.100.13', 'secure' => true])
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeaderContains('Strict-Transport-Security', 'max-age=31536000');

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
            ->get('http://localhost/phase16-proxy', $headers)
            ->assertExactJson(['ip' => '203.0.113.10', 'secure' => false])
            ->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_turnstile_does_not_verify_with_incomplete_required_configuration(): void
    {
        config([
            'services.turnstile.force_enabled' => true,
            'services.turnstile.required' => true,
            'services.turnstile.site_key' => 'site-key',
            'services.turnstile.secret_key' => null,
        ]);
        Http::fake();

        $this->assertFalse(app(TurnstileVerifier::class)->verify('test-token'));
        Http::assertNothingSent();
    }

    public function test_turnstile_checks_payload_length_hostname_action_and_boolean_result(): void
    {
        config([
            'app.url' => 'https://example.test',
            'services.turnstile.force_enabled' => true,
            'services.turnstile.site_key' => 'site-key',
            'services.turnstile.secret_key' => 'secret-key',
        ]);
        Http::fake([
            TurnstileVerifier::VERIFY_URL => Http::sequence()
                ->push(['success' => true, 'hostname' => 'other.example.test', 'action' => 'login'])
                ->push(['success' => true, 'hostname' => 'example.test', 'action' => 'other'])
                ->push(['success' => 'true', 'hostname' => 'example.test', 'action' => 'login'])
                ->push(['success' => true, 'hostname' => 'example.test', 'action' => 'login']),
        ]);

        $verifier = app(TurnstileVerifier::class);
        $this->assertFalse($verifier->verify(str_repeat('a', 2049), null, 'login'));
        $this->assertFalse($verifier->verify('first', null, 'login'));
        $this->assertFalse($verifier->verify('second', null, 'login'));
        $this->assertFalse($verifier->verify('third', null, 'login'));
        $this->assertTrue($verifier->verify('fourth', null, 'login'));
        Http::assertSentCount(4);
    }

    public function test_backup_scope_is_limited_to_the_configured_application_directory(): void
    {
        config(['backup.backup.name' => 'Audit App']);

        $this->assertTrue(BackupStorage::contains('Audit App/backup.zip'));
        $this->assertFalse(BackupStorage::contains('Other App/backup.zip'));
        $this->assertFalse(BackupStorage::contains('Audit App/backup.sql'));
        $this->assertFalse(BackupStorage::contains('Audit App/subdirectory/backup.zip'));
    }

    public function test_backup_job_runs_the_selected_backup_in_isolation(): void
    {
        config(['filesystems.disks.google' => [
            'clientId' => 'client',
            'clientSecret' => 'secret',
            'refreshToken' => 'refresh',
            'folder' => 'folder',
        ]]);
        Artisan::shouldReceive('call')->once()->with('backup:run', ['--only-db' => true, '--isolated' => 75])->andReturn(0);

        $job = new RunBackup(databaseOnly: true);
        $this->assertSame('backups', $job->queue);
        $job->handle();
    }

    public function test_contact_verification_requires_a_token_when_turnstile_is_enabled(): void
    {
        config([
            'services.turnstile.force_enabled' => true,
            'services.turnstile.site_key' => 'site',
            'services.turnstile.secret_key' => 'secret',
        ]);
        Http::fake();

        $this->postJson('/kontak/verifikasi')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('cf-turnstile-response')
            ->assertHeaderContains('Cache-Control', 'no-store');
        Http::assertNothingSent();
    }

    public function test_scheme_metadata_and_sitemap_publish_current_scheme_information(): void
    {
        $scheme = CertificationScheme::factory()->create([
            'name' => 'Skema Pengujian',
            'is_active' => true,
            'updated_at' => '2025-06-12 10:00:00',
        ]);

        $this->get('/sitemap.xml')->assertOk()
            ->assertSee('<lastmod>2025-06-12</lastmod>', false);

        $page = $this->get(route('public.schemes.show', $scheme->slug))->assertOk();
        $this->assertSame(1, preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $page->getContent(), $match));
        $graph = json_decode($match[1], true, 512, JSON_THROW_ON_ERROR)['@graph'];

        $this->assertSame(['Organization', 'WebSite', 'Service', 'BreadcrumbList'], array_column($graph, '@type'));
        $this->assertSame('Skema Pengujian', $graph[2]['name']);
    }

    public function test_static_sitemap_urls_publish_lastmod_and_og_default_asset_exists(): void
    {
        SitePage::query()->updateOrCreate(
            ['kind' => 'identity'],
            ['title' => 'Identitas', 'content' => ['brand_name' => 'LSP TIK Global']],
        );
        DB::table('site_pages')
            ->whereIn('kind', ['identity', 'sections'])
            ->update(['updated_at' => '2025-07-15 12:00:00']);

        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();
        $urlset = simplexml_load_string($xml);
        $this->assertNotFalse($urlset);
        $entries = [];
        foreach ($urlset->url as $entry) {
            $entries[(string) $entry->loc] = isset($entry->lastmod) ? (string) $entry->lastmod : null;
        }
        $this->assertSame('2025-07-15', $entries[url('/kontak')] ?? null);

        $this->assertFileExists(public_path('images/og-default.png'));
        $this->get('/')
            ->assertOk()
            ->assertSee(asset('images/og-default.png'), false);
    }
}
