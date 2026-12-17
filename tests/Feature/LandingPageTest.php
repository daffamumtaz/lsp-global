<?php

namespace Tests\Feature;

use App\Filament\Pages\Identity;
use App\Filament\Resources\SitePages\Pages\ManageSitePages;
use App\Models\Assessor;
use App\Models\CertificationScheme;
use App\Models\SitePage;
use App\Models\Tuk;
use App\Models\User;
use App\Services\PublicSiteDataService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_endpoint_returns_seeded_content(): void
    {
        $this->landingJson()
            ->assertOk()
            ->assertJsonPath('data.hero.hook', 'Kompetensi Terstandar untuk Profesional Teknologi Informasi yang Berdaya Saing')
            ->assertJsonPath('data.about.hook', 'Tentang LSP TIK Global')
            ->assertJsonCount(4, 'data.why_us.features')
            ->assertJsonPath('data.why_us.features.0.icon', 'users')
            ->assertJsonPath('data.why_us.features.1.icon', 'globe')
            ->assertJsonPath('data.why_us.features.2.icon', 'calendar')
            ->assertJsonPath('data.why_us.features.3.icon', 'network')
            ->assertJsonCount(3, 'data.statistics')
            ->assertJsonCount(1, 'data.partners')
            ->assertJsonMissingPath('data.hero.video_path')
            ->assertJsonMissingPath('data.hero.background_url');
    }

    public function test_statistics_use_active_database_records_and_ignore_saved_numbers(): void
    {
        CertificationScheme::factory()->count(2)->create();
        CertificationScheme::factory()->create(['is_active' => false]);
        Tuk::factory()->create(['is_active' => true]);
        Tuk::factory()->create(['is_active' => false]);
        Assessor::factory()->count(3)->create();
        Assessor::factory()->create(['is_active' => false]);
        $page = SitePage::query()->where('kind', 'landing')->firstOrFail();
        $content = $page->landingContent();
        $content['statistics'] = [['value' => '999', 'label' => 'Palsu', 'visible' => true]];
        $page->update(['content' => $content]);
        $this->landingJson()->assertOk()->assertJsonCount(3, 'data.statistics')
            ->assertJsonPath('data.statistics.0.value', '2')
            ->assertJsonPath('data.statistics.1.value', '2')
            ->assertJsonPath('data.statistics.2.value', '3');
        CertificationScheme::query()->where('is_active', true)->firstOrFail()->update(['is_active' => false]);
        $this->landingJson()->assertJsonPath('data.statistics.0.value', '1');
    }

    public function test_public_endpoint_returns_absolute_media_urls(): void
    {
        $page = SitePage::query()->where('kind', 'landing')->firstOrFail();
        $content = $page->landingContent();
        $content['hero']['video_path'] = 'landing/hero/profile.mp4';
        $content['hero']['poster_path'] = 'landing/hero/poster.webp';
        $page->update(['content' => $content]);

        $this->landingJson()
            ->assertOk()
            ->assertJsonPath('data.hero.video_url', url('/storage/landing/hero/profile.mp4'))
            ->assertJsonPath('data.hero.poster_url', url('/storage/landing/hero/poster.webp'))
            ->assertJsonMissingPath('data.hero.video_path');
    }

    public function test_editor_can_save_hero_and_api_immediately_reflects_it(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(ManageSitePages::class)
            ->set('heroData.hook', 'Kompetensi Baru')
            ->call('saveHero')
            ->assertHasNoErrors();

        $this->landingJson()
            ->assertJsonPath('data.hero.hook', 'Kompetensi Baru');

        $activity = Activity::query()->where('subject_type', SitePage::class)->latest()->firstOrFail();
        $this->assertSame('Mengubah Hero', $activity->description);
        $this->assertSame('hero', $activity->properties->get('section'));
    }

    public function test_editor_can_publish_about_text_without_changing_video(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $video = SitePage::query()->where('kind', 'landing')->firstOrFail()->landingContent()['hero'];
        Livewire::test(ManageSitePages::class)
            ->set('aboutData.description', '<p>Paragraf <strong>pertama</strong>.</p><ul><li>Poin satu</li></ul><script>alert(1)</script>')
            ->call('saveAbout')->assertHasNoErrors();
        $aboutResponse = $this->landingJson()->assertOk();
        $description = $aboutResponse->json('data.about.description');
        $this->assertStringContainsString('<p>Paragraf <strong>pertama</strong>.</p>', $description);
        $this->assertStringContainsString('<ul><li>Poin satu</li></ul>', $description);
        $this->assertStringNotContainsString('<script', $description);
        $this->assertSame($video, SitePage::query()->where('kind', 'landing')->firstOrFail()->landingContent()['hero']);

        $this->assertSame('<p>Baris satu.</p><p>Baris dua.</p>', SitePage::formatRichText("Baris satu.\n\nBaris dua."));
    }

    public function test_hero_and_video_forms_publish_independently(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $editor = Livewire::test(ManageSitePages::class);
        $page = SitePage::query()->where('kind', 'landing')->firstOrFail();
        $content = $page->landingContent();
        $content['hero']['video_path'] = 'landing/hero/keep.mp4';
        $page->update(['content' => $content]);
        $editor->fillForm([
            'title' => 'Bersama LSP TIK Global',
            'hook' => 'Bangun Perjalanan Karier Anda dengan Kompetensi yang Diakui',
            'description' => '',
            'strengths' => array_map(static fn (string $title): array => ['title' => $title], ['Lisensi', 'Kompetensi', 'Asesor', 'Jejaring', 'Industri']),
        ], 'heroForm')
            ->call('saveHero')->assertHasNoErrors();
        $this->landingJson()->assertJsonPath('data.hero.title', 'Bersama LSP TIK Global')
            ->assertJsonPath('data.hero.strengths.0', 'Lisensi')
            ->assertJsonPath('data.hero.video_url', url('/storage/landing/hero/keep.mp4'));
        $editor->call('saveVideo')->assertHasNoErrors();
        $this->landingJson()->assertJsonPath('data.hero.strengths.0', 'Lisensi');
        $editor->set('heroData.strengths', [['title' => 'Hanya satu']])->call('saveHero')->assertHasErrors();
        $this->get('/admin/site-pages')->assertSee('Video &amp; Tentang', false)->assertDontSee('id="statistics"', false)
            ->assertSeeInOrder(['id="hero"', 'id="about"', 'id="why-us"', 'id="highlights"', 'id="reviews"', 'id="partners"'], false);
    }

    public function test_editor_rejects_empty_required_hero_text(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(ManageSitePages::class)
            ->set('heroData.hook', '')
            ->call('saveHero')
            ->assertHasErrors(['heroData.hook' => 'required']);

        $this->landingJson()
            ->assertJsonPath('data.hero.hook', 'Kompetensi Terstandar untuk Profesional Teknologi Informasi yang Berdaya Saing');
    }

    public function test_feature_reordering_does_not_publish_an_unsaved_heading_draft(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $editor = Livewire::test(ManageSitePages::class)
            ->set('whyData.hook', 'Draf judul yang belum disimpan')
            ->call('moveItem', 0, 1)
            ->assertHasNoErrors();

        $content = SitePage::query()->where('kind', 'landing')->firstOrFail()->landingContent();
        $this->assertNotSame('Draf judul yang belum disimpan', $content['why_us']['hook']);
        $this->assertSame('Sertifikasi Jarak Jauh (SJJ)', $content['why_us']['features'][0]['title']);

        $editor->call('saveWhyHeading')->assertHasNoErrors();
        $this->landingJson()->assertJsonPath('data.why_us.hook', 'Draf judul yang belum disimpan');
    }

    public function test_saving_review_heading_does_not_publish_unsaved_review_items(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(ManageSitePages::class)
            ->set('reviewsData.hook', 'Judul ulasan baru')
            ->set('reviewsData.items.0.name', 'Nama draf')
            ->call('saveReviewHeading')
            ->assertHasNoErrors();

        $content = SitePage::query()->where('kind', 'landing')->firstOrFail()->landingContent();
        $this->assertSame('Judul ulasan baru', $content['reviews']['hook']);
        $this->assertNotSame('Nama draf', $content['reviews']['items'][0]['name']);
    }

    public function test_saving_why_heading_does_not_publish_unsaved_features(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(ManageSitePages::class)
            ->set('whyData.hook', 'Judul keunggulan baru')
            ->set('whyData.features.0.title', 'Poin draf')
            ->call('saveWhyHeading')
            ->assertHasNoErrors();

        $content = SitePage::query()->where('kind', 'landing')->firstOrFail()->landingContent();
        $this->assertSame('Judul keunggulan baru', $content['why_us']['hook']);
        $this->assertNotSame('Poin draf', $content['why_us']['features'][0]['title']);
    }

    public function test_landing_editor_marks_unsaved_sections_and_guards_navigation(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get('/admin/site-pages')
            ->assertSee('editor-unsaved')
            ->assertSee('editor-confirm-leave')
            ->assertSee('guardLeave')
            ->assertSee('Kembali ke navigasi')
            ->assertSee('landing-editor-stack', false)
            ->assertDontSee('landing-editor-pair', false)
            ->assertDontSee('id="statistics"', false);
    }

    public function test_review_items_can_be_added_edited_reordered_and_removed_in_a_modal(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $editor = Livewire::test(ManageSitePages::class)
            ->callAction('editReview', [
                'name' => 'Nama Baru',
                'occupation' => 'Asal Baru',
                'quote' => 'Ulasan baru yang cukup panjang.',
                'visible' => true,
            ], arguments: ['index' => 0])
            ->assertHasNoErrors();

        $this->landingJson()->assertJsonPath('data.reviews.items.0.name', 'Nama Baru');

        $editor->callAction('editReview', [
            'name' => 'Ulasan Tambahan',
            'occupation' => 'Instansi Tambahan',
            'quote' => 'Ulasan tambahan.',
            'visible' => true,
        ])->assertHasNoErrors()->call('moveReview', 3, -1)->assertHasNoErrors();

        $items = SitePage::query()->where('kind', 'landing')->firstOrFail()->landingContent()['reviews']['items'];
        $this->assertCount(4, $items);
        $this->assertSame('Ulasan Tambahan', $items[2]['name']);

        $editor->callAction('removeReview', arguments: ['index' => 2])->assertHasNoErrors();
        $this->assertCount(3, SitePage::query()->where('kind', 'landing')->firstOrFail()->landingContent()['reviews']['items']);
        $this->get('/admin/site-pages')->assertSee('Kelola Daftar Ulasan')->assertSee('reviews-list-modal', false);
    }

    public function test_feature_modal_saves_changes_immediately_and_updates_public_api(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(ManageSitePages::class)->callAction('editFeature', [
            'title' => 'Fitur baru', 'caption' => 'Caption baru', 'icon' => 'shield', 'visible' => true,
        ], arguments: ['index' => 0])->assertHasNoErrors();
        $this->assertSame('Fitur baru', SitePage::query()->where('kind', 'landing')->firstOrFail()->landingContent()['why_us']['features'][0]['title']);

        $this->landingJson()->assertJsonPath('data.why_us.features.0.title', 'Fitur baru')
            ->assertJsonPath('data.why_us.features.0.icon', 'shield');
    }

    public function test_icon_upgrade_changes_only_unchanged_default_features(): void
    {
        $page = SitePage::query()->where('kind', 'landing')->firstOrFail();
        $content = $page->landingContent();
        $content['why_us']['features'][1]['icon'] = 'award';
        $content['why_us']['features'][2]['title'] = 'Jaringan pilihan admin';
        $content['why_us']['features'][2]['icon'] = 'award';
        $page->update(['content' => $content]);

        $migration = require database_path('migrations/2026_09_30_000001_vary_default_landing_feature_icons.php');
        $migration->up();
        $this->landingJson()
            ->assertJsonPath('data.why_us.features.1.icon', 'globe')
            ->assertJsonPath('data.why_us.features.2.title', 'Jaringan pilihan admin')
            ->assertJsonPath('data.why_us.features.2.icon', 'award');
    }

    public function test_landing_editor_removes_redundant_helpers_links_and_badges(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->get('/admin/site-pages')
            ->assertSee('Simpan Mitra')
            ->assertSee('Tambah Poin')
            ->assertSee('Tambah Ulasan')
            ->assertSee('Kelola Daftar Ulasan')
            ->assertSee('Thumbnail')
            ->assertSee('Maksimal 6 skema aktif.')
            ->assertDontSee('Gambar Sampul')
            ->assertDontSee('Gambar Latar Hero')
            ->assertDontSee('Kelola Mitra / TUK')
            ->assertDontSee('Logo dan website mitra berasal dari data TUK yang sama dengan halaman Informasi.')
            ->assertDontSee('perubahan item langsung tersimpan')
            ->assertDontSee('Pilih maksimal 6 skema aktif.')
            ->assertDontSee('Atur judul bagian')
            ->assertDontSee('<h3>Video Profil</h3>', false)
            ->assertDontSee('<h3>Tentang di Beranda</h3>', false)
            ->assertDontSee('<span class="dashboard-status is-success">Tampil</span>', false)
            ->assertDontSee('Lihat riwayat perubahan');
    }

    public function test_partner_heading_and_caption_publish_independently_and_validate(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $editor = Livewire::test(ManageSitePages::class)
            ->fillForm(['hook' => 'Jaringan Mitra', 'description' => 'Bersama mitra pendidikan dan industri.'], 'partnersForm')
            ->call('savePartners')->assertHasNoErrors();
        $this->landingJson()->assertJsonPath('data.partners_section.hook', 'Jaringan Mitra')
            ->assertJsonPath('data.partners_section.description', 'Bersama mitra pendidikan dan industri.')
            ->assertJsonPath('data.hero.title', 'Lembaga Sertifikasi Profesi')->assertJsonCount(1, 'data.partners');
        $editor->fillForm(['hook' => '', 'description' => ''], 'partnersForm')->call('savePartners')
            ->assertHasErrors(['partnersData.hook' => 'required']);
        $this->landingJson()->assertJsonPath('data.partners_section.hook', 'Jaringan Mitra');
    }

    public function test_editor_selects_up_to_six_highlights_in_order_and_rejects_inactive_or_excess_schemes(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $schemes = CertificationScheme::factory()->count(7)->create();
        $ids = [$schemes[2]->id, $schemes[0]->id, $schemes[1]->id, $schemes[4]->id, $schemes[3]->id, $schemes[5]->id];
        $editor = Livewire::test(ManageSitePages::class)->fillForm(['ids' => $ids], 'highlightsForm')->call('saveHighlights')->assertHasNoErrors();
        $this->landingJson()->assertJsonPath('data.highlighted_scheme_ids', array_map('strval', $ids));
        $editor->fillForm(['ids' => $schemes->pluck('id')->all()], 'highlightsForm')->call('saveHighlights')->assertHasErrors();
        $editor->fillForm(['ids' => [$ids[0], $ids[1]]], 'highlightsForm')->call('saveHighlights')->assertHasNoErrors();
        $editor->fillForm(['ids' => []], 'highlightsForm')->call('saveHighlights')->assertHasErrors();
        $inactive = CertificationScheme::factory()->create(['is_active' => false]);
        $editor->fillForm(['ids' => [$ids[0], $ids[1], $inactive->id]], 'highlightsForm')->call('saveHighlights')->assertHasErrors();
        $this->get('/admin/site-pages')->assertDontSee('Simpan Statistik')->assertSee('Skema Highlight');
    }

    public function test_feature_destination_is_configurable_and_rejects_unknown_targets(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $editor = Livewire::test(ManageSitePages::class)->callAction('editFeature', [
            'title' => 'Asesor', 'caption' => 'Asesor berpengalaman', 'icon' => 'users',
            'href' => '/informasi#asesor', 'visible' => true,
        ], arguments: ['index' => 0])->assertHasNoActionErrors()->call('saveWhy')->assertHasNoErrors();
        $this->landingJson()->assertJsonPath('data.why_us.features.0.href', '/informasi#asesor');
        $editor->set('whyData.features.0.href', 'javascript:alert(1)')->call('saveWhy')
            ->assertHasErrors(['features.0.href']);
        $this->landingJson()->assertJsonPath('data.why_us.features.0.href', '/informasi#asesor');
    }

    public function test_social_configuration_is_published_and_rejects_unsafe_links(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $editor = Livewire::test(Identity::class);
        $key = (string) array_key_first($editor->get('data.social_links') ?? []);
        $editor->set("data.social_links.{$key}.url", 'https://www.instagram.com/lspglobal/')->call('save')->assertHasNoErrors();
        $this->landingJson()->assertJsonPath('data.social_links.0.url', 'https://www.instagram.com/lspglobal/');
        $editor->set("data.social_links.{$key}.url", 'javascript:alert(1)')->call('save')->assertHasErrors(["data.social_links.{$key}.url"]);
        $this->landingJson()->assertJsonPath('data.social_links.0.url', 'https://www.instagram.com/lspglobal/');
    }

    public function test_public_site_data_service_survives_serialized_cache_without_allowed_classes(): void
    {
        config()->set('cache.default', 'database');
        config()->set('cache.serializable_classes', false);
        Cache::setDefaultDriver('database');
        Cache::flush();

        $service = app(PublicSiteDataService::class);
        $first = $service->landing();
        $second = $service->landing();

        $this->assertSame($first['identity']['brand_name'], $second['identity']['brand_name']);
        $this->assertSame($service->profile()['updated_at'], $service->profile()['updated_at']);
    }
}
