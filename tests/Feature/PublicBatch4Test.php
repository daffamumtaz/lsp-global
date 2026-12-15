<?php

namespace Tests\Feature;

use App\Livewire\Public\GalleryBrowser;
use App\Models\GalleryItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PublicBatch4Test extends TestCase
{
    use RefreshDatabase;

    public function test_gallery_page_groups_albums_by_year_and_separates_photo_and_video(): void
    {
        Storage::fake('public');

        $photo2025 = GalleryItem::factory()->create([
            'title' => 'Asesmen Foto Jakarta',
            'year' => 2025,
            'date' => '2025-09-10',
            'location' => 'Jakarta',
            'media_type' => 'photo',
        ]);
        $photo2025->addMedia(UploadedFile::fake()->image('foto-1.jpg', 800, 600))->toMediaCollection('gallery');

        $photo2024 = GalleryItem::factory()->create([
            'title' => 'Sertifikasi Foto Bandung',
            'year' => 2024,
            'date' => '2024-05-12',
            'location' => 'Bandung',
            'media_type' => 'photo',
        ]);
        $photo2024->addMedia(UploadedFile::fake()->image('foto-2.jpg', 800, 600))->toMediaCollection('gallery');

        $video2023 = GalleryItem::factory()->create([
            'title' => 'Dokumentasi Video 2023',
            'year' => 2023,
            'date' => '2023-11-20',
            'location' => 'Surabaya',
            'media_type' => 'video',
        ]);
        $video2023->addMedia(base_path('tests/Fixtures/gallery-video.webm'))
            ->preservingOriginal()
            ->toMediaCollection('gallery');

        $response = $this->get('/galeri');
        $response->assertOk();
        $response->assertSee('Album foto per tahun');
        $response->assertSee('Buka album foto tahun 2025');
        $response->assertSee('Buka album foto tahun 2024');
        $response->assertDontSee('Buka album foto tahun 2023');
        $response->assertSee('js/public/gallery-viewer.js', false);

        $videoResponse = $this->get('/galeri?jenis=video');
        $videoResponse->assertOk();
        $videoResponse->assertSee('Album video per tahun');
        $videoResponse->assertSee('Buka album video tahun 2023');
        $videoResponse->assertDontSee('Buka album video tahun 2025');
    }

    public function test_gallery_livewire_switches_year_sorts_searches_and_handles_empty_video_state(): void
    {
        Storage::fake('public');

        $beta = GalleryItem::factory()->create([
            'title' => 'Zeta Uji',
            'year' => 2025,
            'date' => '2025-09-10',
            'location' => 'Jakarta',
            'media_type' => 'photo',
        ]);
        $beta->addMedia(UploadedFile::fake()->image('zeta.jpg', 800, 600))->toMediaCollection('gallery');

        $alpha = GalleryItem::factory()->create([
            'title' => 'Alpha Uji',
            'year' => 2025,
            'date' => '2025-02-01',
            'location' => 'Bandung',
            'media_type' => 'photo',
        ]);
        $alpha->addMedia(UploadedFile::fake()->image('alpha.jpg', 800, 600))->toMediaCollection('gallery');

        Livewire::test(GalleryBrowser::class)
            ->assertSee('Buka album foto tahun 2025')
            ->call('openYear', 2025)
            ->assertSee('Album foto tahun 2025')
            ->assertSee('Zeta Uji')
            ->assertSee('Alpha Uji')
            ->assertSee('Jakarta')
            ->assertSee('Bandung')
            ->set('query', 'Bandung')
            ->assertSee('Alpha Uji')
            ->assertDontSee('Zeta Uji')
            ->call('resetQuery')
            ->assertSee('Zeta Uji')
            ->call('selectType', 'video')
            ->assertSee('Video belum tersedia')
            ->assertSee('Lihat galeri foto')
            ->call('selectType', 'foto')
            ->assertSee('Buka album foto tahun 2025');
    }

    public function test_gallery_year_view_embeds_viewer_payload_for_activity_cards(): void
    {
        Storage::fake('public');

        $video = GalleryItem::factory()->create([
            'title' => 'Asesmen Video',
            'year' => 2025,
            'date' => '2025-08-12',
            'location' => 'Jakarta',
            'media_type' => 'video',
        ]);
        $video->addMedia(base_path('tests/Fixtures/gallery-video.webm'))
            ->preservingOriginal()
            ->toMediaCollection('gallery');

        $response = $this->get('/galeri?jenis=video&tahun=2025');

        $response->assertOk();
        $response->assertSee('Album video tahun 2025');
        $response->assertSee('Buka Asesmen Video');
        $response->assertSee('open-gallery-viewer', false);
        $response->assertSee('gallery-video.webm', false);
    }
}
