<?php

namespace Tests\Feature;

use App\Models\OrganizationPosition;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicBatch6Test extends TestCase
{
    use RefreshDatabase;

    public function test_about_page_renders_profile_vision_organization_chart_and_certificates(): void
    {
        OrganizationPosition::query()->update(['parent_id' => null]);
        OrganizationPosition::query()->delete();

        $director = OrganizationPosition::factory()->create([
            'title' => 'Direktur LSP',
            'person_name' => 'Budi Santoso',
            'credentials' => 'M.Kom',
            'order' => 1,
            'is_active' => true,
            'layout_row' => 1,
            'layout_column' => 5,
        ]);
        OrganizationPosition::factory()->create([
            'parent_id' => $director->id,
            'title' => 'Manajer Sertifikasi',
            'person_name' => 'Siti Aminah',
            'credentials' => 'S.T',
            'order' => 1,
            'is_active' => true,
            'layout_row' => 2,
            'layout_column' => 5,
        ]);
        OrganizationPosition::factory()->create([
            'parent_id' => $director->id,
            'title' => 'Jabatan Nonaktif',
            'person_name' => 'Tidak Tampil',
            'order' => 2,
            'is_active' => false,
        ]);

        $response = $this->get('/tentang-kami');

        $response->assertOk();
        $response->assertSee('Tentang Kami');
        $response->assertSee('Visi');
        $response->assertSee('Misi');
        $response->assertSee('Struktur Organisasi');
        $response->assertSee('Direktur LSP');
        $response->assertSee('Manajer Sertifikasi');
        $response->assertSee('Lisensi &amp; Legalitas', false);
        $response->assertSee('Lihat Dokumen');
        $response->assertSee('js/public/gallery-viewer.js', false);
        $response->assertSee('js/public/organization-chart.js', false);
    }

    public function test_standalone_organization_page_is_noindex_and_chromeless(): void
    {
        OrganizationPosition::factory()->create([
            'title' => 'Ketua Dewan Pengarah',
            'person_name' => 'Ahmad Fauzi',
            'order' => 1,
            'is_active' => true,
            'layout_row' => 1,
            'layout_column' => 5,
        ]);

        $response = $this->get('/tentang-kami/struktur-organisasi');

        $response->assertOk();
        $response->assertSee('noindex, nofollow', false);
        $response->assertSee('Ketua Dewan Pengarah');
        $response->assertDontSee('class="site-footer"', false);
        $response->assertSee('js/public/organization-chart.js', false);
    }
}
