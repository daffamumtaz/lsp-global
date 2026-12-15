<?php

namespace Tests\Feature;

use App\Livewire\Public\SchemeBrowser;
use App\Models\CertificationScheme;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PublicBatch3Test extends TestCase
{
    use RefreshDatabase;

    public function test_schemes_index_renders_catalogue_filters_and_active_schemes(): void
    {
        for ($i = 1; $i <= 7; $i++) {
            CertificationScheme::factory()->create([
                'name' => sprintf('Skema Kompetensi %02d', $i),
                'category' => $i <= 4 ? 'Software Development' : 'Data Management',
                'level' => $i <= 4 ? 4 : 6,
                'methods' => $i % 2 === 0 ? ['luring'] : ['jarak-jauh'],
                'price' => 1000000 + ($i * 100000),
                'is_active' => true,
            ]);
        }

        CertificationScheme::factory()->create([
            'name' => 'Skema Nonaktif Tersembunyi',
            'is_active' => false,
        ]);

        $response = $this->get('/skema-sertifikasi');

        $response->assertOk();
        $response->assertSee('Skema Sertifikasi');
        $response->assertSee('Jenis Skema');
        $response->assertSee('filter-tooltip-jenis-skema', false);
        $response->assertSee('filter-tooltip-level-kkni', false);
        $response->assertSee('Jenis Skema Sertifikasi');
        $response->assertSee('Jenjang Kualifikasi (KKNI)');
        $response->assertSee('KKNI');
        $response->assertSee('Okupasi');
        $response->assertSee('Klaster');
        $response->assertSee('Skema Kompetensi 01');
        $response->assertSee('Skema Kompetensi 06');
        $response->assertDontSee('Skema Kompetensi 07');
        $response->assertDontSee('Skema Nonaktif Tersembunyi');
        $response->assertSee('js/public/scheme-tabs.js', false);

        $allResponse = $this->get('/skema-sertifikasi?tampilan=semua');
        $allResponse->assertOk();
        $allResponse->assertSee('Skema Kompetensi 07');
        $allResponse->assertSee('aria-current="page"', false);
    }

    public function test_scheme_browser_livewire_filters_sorts_paginates_and_resets(): void
    {
        CertificationScheme::factory()->create([
            'name' => 'Alpha Developer',
            'category' => 'Software',
            'type' => 'KKNI',
            'level' => 3,
            'methods' => ['luring'],
            'price' => 1500000,
            'is_active' => true,
        ]);
        CertificationScheme::factory()->create([
            'name' => 'Data Analyst',
            'category' => 'Data',
            'type' => 'Okupasi',
            'level' => 6,
            'methods' => ['jarak-jauh'],
            'price' => 2000000,
            'is_active' => true,
        ]);

        Livewire::test(SchemeBrowser::class)
            ->assertSee('Alpha Developer')
            ->assertSee('Data Analyst')
            ->set('types', ['Okupasi'])
            ->assertSee('Data Analyst')
            ->assertDontSee('Alpha Developer')
            ->assertDispatched('scheme-results-updated')
            ->call('resetFilters')
            ->assertSet('types', [])
            ->set('methods', ['jarak-jauh'])
            ->assertSee('Data Analyst')
            ->assertDontSee('Alpha Developer')
            ->assertDispatched('scheme-results-updated')
            ->set('searchInput', 'Software')
            ->call('search')
            ->assertSee('Skema tidak ditemukan')
            ->assertSee('Filter berlaku:')
            ->assertSee('Hapus filter berlaku')
            ->call('resetFilters')
            ->set('searchInput', 'Tidak Ada')
            ->call('search')
            ->assertSee('Skema tidak ditemukan')
            ->call('resetFilters')
            ->assertSee('Alpha Developer')
            ->assertSee('Data Analyst')
            ->assertDispatched('scheme-filters-reset')
            ->assertDispatched('scheme-results-updated');
    }

    public function test_scheme_detail_page_renders_tabs_requirements_document_link_and_back_href(): void
    {
        $scheme = CertificationScheme::factory()->create([
            'name' => 'Data Analyst Detail',
            'category' => 'Data Management System',
            'level' => 6,
            'type' => 'Okupasi',
            'methods' => ['luring', 'jarak-jauh'],
            'price' => 1750000,
            'document_url' => 'https://drive.google.com/file/d/sample-doc/view',
            'units' => [
                ['code' => 'J.620100.001.01', 'title' => 'Mengumpulkan Data'],
                ['code' => 'J.620100.002.01', 'title' => 'Membersihkan Data'],
            ],
            'basic_requirements' => ['Lulusan D3/S1 bidang terkait'],
            'administrative_requirements' => ['Fotokopi KTP yang masih berlaku'],
            'is_active' => true,
        ]);

        $response = $this->get('/skema-sertifikasi/'.$scheme->slug.'?q=Analyst&jenis=Okupasi&tampilan=semua');

        $response->assertOk();
        $response->assertSee('Data Analyst Detail');
        $response->assertSee('Rp 1.750.000');
        $response->assertSee('2 unit');
        $response->assertSee('Luring &amp; Daring', false);
        $response->assertSee('Lihat Dokumen Skema');
        $response->assertSee('https://drive.google.com/file/d/sample-doc/view', false);
        $response->assertSee('/skema-sertifikasi?q=Analyst&amp;jenis=Okupasi&amp;tampilan=semua', false);
        $response->assertSee('Lulusan D3/S1 bidang terkait');
        $response->assertSee('Fotokopi KTP yang masih berlaku');
        $response->assertSee('tooltip-level-kkni', false);
        $response->assertSee('tooltip-jenis-skema', false);
        $response->assertSee('tooltip-status-lisensi', false);
        $response->assertSee('J.620100.001.01');
        $response->assertSee('aria-selected="true"', false);
    }

    public function test_scheme_detail_hides_document_button_when_missing_and_returns_404_for_missing_or_inactive_slug(): void
    {
        $withoutDoc = CertificationScheme::factory()->create([
            'name' => 'Skema Tanpa Dokumen',
            'document_url' => null,
            'is_active' => true,
        ]);
        $inactive = CertificationScheme::factory()->create([
            'name' => 'Skema Nonaktif Detail',
            'is_active' => false,
        ]);

        $response = $this->get('/skema-sertifikasi/'.$withoutDoc->slug);
        $response->assertOk();
        $response->assertSee('Daftar Sekarang');
        $response->assertDontSee('Lihat Dokumen Skema');

        $this->get('/skema-sertifikasi/'.$inactive->slug)->assertNotFound();
        $this->get('/skema-sertifikasi/slug-yang-tidak-ada')->assertNotFound();
    }
}
