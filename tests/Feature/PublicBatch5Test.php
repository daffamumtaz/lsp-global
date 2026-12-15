<?php

namespace Tests\Feature;

use App\Models\Assessor;
use App\Models\Process;
use App\Models\ProcessStage;
use App\Models\Tuk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PublicBatch5Test extends TestCase
{
    use RefreshDatabase;

    public function test_information_page_renders_tuk_assessor_directories_map_and_active_stepper(): void
    {
        Tuk::factory()->create([
            'name' => 'TUK Uji Aktif',
            'code' => 'TUK-001',
            'kind' => 'Mandiri',
            'city' => 'Surabaya',
            'province' => 'Jawa Timur',
            'address' => 'Jl. Lebak Bulus No. 88',
            'latitude' => -6.30,
            'longitude' => 106.77,
            'is_active' => true,
        ]);
        Tuk::factory()->create([
            'name' => 'TUK Sewaktu Aktif',
            'code' => 'TUK-002',
            'kind' => 'Sewaktu',
            'city' => 'Bandung',
            'province' => 'Jawa Barat',
            'address' => 'Jl. Asia Afrika No. 1',
            'is_active' => true,
        ]);
        Tuk::factory()->create([
            'name' => 'TUK Uji Nonaktif',
            'is_active' => false,
        ]);

        Assessor::factory()->create([
            'name' => 'Dr. Asesor Aktif',
            'certificate' => 'MET.000.001234',
            'field' => 'Rekayasa Perangkat Lunak',
            'is_active' => true,
        ]);
        Assessor::factory()->create([
            'name' => 'Asesor Nonaktif',
            'is_active' => false,
        ]);

        $process = Process::factory()->create([
            'title' => 'Alur Uji Publik',
            'is_active' => true,
        ]);
        ProcessStage::factory()->create([
            'process_id' => $process->id,
            'title' => 'Tahap Aktif Pertama',
            'description' => '**Panduan** tahap pertama.',
            'order' => 1,
            'is_active' => true,
        ]);
        ProcessStage::factory()->create([
            'process_id' => $process->id,
            'title' => 'Tahap Nonaktif Tersembunyi',
            'order' => 2,
            'is_active' => false,
        ]);

        $response = $this->get('/informasi');

        $response->assertOk();
        $response->assertViewHas('tukEntries', static function (array $entries): bool {
            $tuks = array_column($entries, null, 'code');

            return ($tuks['TUK-001']['latitude'] ?? null) === -6.30
                && ($tuks['TUK-001']['longitude'] ?? null) === 106.77
                && ($tuks['TUK-002']['latitude'] ?? null) === null
                && ($tuks['TUK-002']['longitude'] ?? null) === null;
        });
        $response->assertSee('Tempat Uji Kompetensi (TUK)');
        $response->assertSee('Asesor Kompetensi');
        $response->assertSee('Alur Uji Publik');
        $response->assertSee('Tahap Aktif Pertama');
        $response->assertDontSee('Tahap Nonaktif Tersembunyi');
        $response->assertSee('TUK Uji Aktif');
        $response->assertSee('TUK Sewaktu Aktif');
        $response->assertDontSee('TUK Uji Nonaktif');
        $response->assertSee('Jenis TUK');
        $response->assertSee('Semua jenis TUK');
        $response->assertSee('filterKey', false);
        $response->assertSee('kindBadgeClass(entry.kind)', false);
        $response->assertDontSee('Kota/Kabupaten');
        $response->assertDontSee('Provinsi');
        $response->assertDontSee('Surabaya');
        $response->assertDontSee('Jawa Timur');
        $response->assertDontSee('Bandung');
        $response->assertDontSee('Jawa Barat');
        $response->assertDontSee('Kembali ke Indonesia');
        $response->assertDontSee('Tampilkan semua');
        $response->assertDontSee('Pilih titik untuk melihat alamat dan Google Maps.');
        $response->assertDontSee('Belum ada lokasi peta untuk hasil ini. TUK tetap tersedia pada daftar.');
        $response->assertDontSee('Klik alamat yang bertanda ↗ untuk buka di Google Maps.');
        $response->assertSeeInOrder(['class="tuk-map-wrapper"', 'class="dir-toolbar"', 'Reset'], false);
        $response->assertSee('Dr. Asesor Aktif');
        $response->assertDontSee('Asesor Nonaktif');
        $response->assertSee('vendor/leaflet/leaflet.js', false);
        $response->assertSee('vendor/leaflet/leaflet.markercluster.js', false);
        $response->assertSee('js/public/information.js', false);
    }

    public function test_process_preview_requires_valid_signature_and_shows_inactive_stages(): void
    {
        $process = Process::factory()->create([
            'title' => 'Alur Preview Nonaktif',
            'slug' => 'alur-preview-nonaktif',
            'is_active' => false,
        ]);
        ProcessStage::factory()->create([
            'process_id' => $process->id,
            'title' => 'Tahap Draft Nonaktif',
            'order' => 1,
            'is_active' => false,
        ]);

        $unsigned = $this->get('/informasi/alur-asesmen/'.$process->slug.'/preview');
        $unsigned->assertForbidden();
        $unsigned->assertSee('Preview tidak dapat dibuka.');
        $unsigned->assertSee('noindex, nofollow', false);
        $this->assertStringContainsString('no-store', (string) $unsigned->headers->get('Cache-Control'));

        // Signature for public.processes.preview works cleanly
        $publicSigned = URL::temporarySignedRoute('public.processes.preview', now()->addMinutes(10), ['slug' => $process->slug], absolute: false);
        $this->get($publicSigned)
            ->assertOk()
            ->assertSee('Alur Preview Nonaktif')
            ->assertSee('Tahap Draft Nonaktif (Nonaktif)')
            ->assertSee('noindex, nofollow', false);

        $this->travel(11)->minutes();
        $this->get($publicSigned)->assertForbidden()->assertSee('Preview tidak dapat dibuka.');
    }
}
