<?php

namespace Tests\Feature;

use App\Filament\Pages\Profile;
use App\Models\SitePage;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class ProfilePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_profile_returns_defaults_without_creating_a_record(): void
    {
        $this->profileJson()->assertOk()
            ->assertJsonCount(3, 'data.certificates')
            ->assertJsonMissingPath('data.profile.photo_path');
        $this->assertDatabaseMissing('site_pages', ['kind' => 'profile']);
    }

    public function test_guest_cannot_access_profile_editor(): void
    {
        $this->get('/admin/profile')->assertRedirect('/admin/login');
    }

    public function test_editor_saves_profile_and_logs_the_change_without_changing_other_sections(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(Profile::class)->set('profileData.hook', 'Profil Baru')->call('saveProfile')->assertHasNoErrors();

        $this->profileJson()->assertJsonPath('data.profile.hook', 'Profil Baru');
        $this->assertSame('Mengubah Tentang Kami', Activity::query()->latest('id')->firstOrFail()->description);
    }

    public function test_editor_rejects_empty_profile_title_without_publishing(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(Profile::class)->set('profileData.hook', '')->call('saveProfile')->assertHasErrors(['profileData.hook' => 'required']);

        $this->profileJson()->assertJsonPath('data.profile.hook', 'Lembaga Sertifikasi Profesi Teknologi Informasi dan Komunikasi Global (LSP TIK Global)');
    }

    public function test_missing_collage_slots_do_not_move_the_other_photos(): void
    {
        $content = SitePage::defaultProfileContent();
        $content['profile']['photo_two_path'] = 'profile/photos/second.webp';
        SitePage::factory()->create(['kind' => 'profile', 'content' => $content]);
        $this->profileJson()->assertJsonCount(3, 'data.profile.photo_urls')
            ->assertJsonPath('data.profile.photo_urls.0', null)
            ->assertJsonPath('data.profile.photo_urls.1', url('/storage/profile/photos/second.webp'))
            ->assertJsonPath('data.profile.photo_urls.2', null);
    }

    public function test_hidden_certificates_are_excluded(): void
    {
        $content = SitePage::defaultProfileContent();
        $content['certificates'][1]['visible'] = false;
        SitePage::factory()->create(['kind' => 'profile', 'content' => $content]);

        $this->profileJson()->assertJsonCount(2, 'data.certificates');
    }

    public function test_api_sanitizes_rich_text_and_returns_absolute_media_urls(): void
    {
        $content = SitePage::defaultProfileContent();
        $content['profile']['description'] = '<p>Profil aman</p><script>alert(1)</script><img src="x" onerror="alert(1)">';
        $content['profile']['photo_path'] = 'profile/photos/profile.webp';
        SitePage::factory()->create(['kind' => 'profile', 'content' => $content]);

        $response = $this->profileJson()->assertOk()
            ->assertJsonPath('data.profile.photo_urls.0', url('/storage/profile/photos/profile.webp'));
        $this->assertStringNotContainsString('<script', $response->json('data.profile.description'));
        $this->assertStringNotContainsString('onerror', $response->json('data.profile.description'));
    }

    public function test_certificate_edits_and_reordering_are_published(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(Profile::class)->callAction('editCertificate', [
            'title' => 'Lisensi Baru', 'number' => 'LSP-123', 'description' => 'Deskripsi baru', 'visible' => true,
        ], arguments: ['index' => 0])->assertHasNoErrors()->call('moveCertificate', 0, 1)->call('saveCertificates')->assertHasNoErrors();

        $this->profileJson()->assertJsonPath('data.certificates.1.title', 'Lisensi Baru')->assertJsonPath('data.certificates.1.number', 'LSP-123');
    }

    public function test_stale_tab_certificate_move_does_not_overwrite_newer_data(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $staleTab = Livewire::test(Profile::class);

        $otherTab = Livewire::test(Profile::class)
            ->callAction('editCertificate', [
                'title' => 'Dokumen tab lain', 'visible' => true,
            ], arguments: ['id' => 1])->assertHasNoErrors();

        $staleTab->call('moveCertificateById', 1, 1)->assertHasNoErrors();

        $content = SitePage::query()->where('kind', 'profile')->firstOrFail()->profileContent();
        $edited = collect($content['certificates'])->firstWhere('id', 1);
        $this->assertSame('Dokumen tab lain', $edited['title']);
        $this->assertSame([2, 1, 3], array_column($content['certificates'], 'id'));

        $refreshed = Livewire::test(Profile::class)->get('certificatesData');
        $this->assertSame([2, 1, 3], array_column($refreshed, 'id'));
        $this->assertSame('Dokumen tab lain', $refreshed[1]['title']);
    }

    public function test_stale_tab_certificate_action_on_deleted_item_reloads_without_overwriting(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $staleTab = Livewire::test(Profile::class);

        Livewire::test(Profile::class)
            ->callAction('deleteCertificate', arguments: ['id' => 3])->assertHasNoErrors();

        $staleTab->call('moveCertificateById', 3, -1)->assertHasNoErrors();

        $content = SitePage::query()->where('kind', 'profile')->firstOrFail()->profileContent();
        $this->assertSame([1, 2], array_column($content['certificates'], 'id'));
        $this->assertSame([1, 2], array_column($staleTab->get('certificatesData'), 'id'));
    }

    public function test_stale_tab_bulk_save_is_blocked_and_reloads_the_list(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $staleTab = Livewire::test(Profile::class);

        Livewire::test(Profile::class)
            ->callAction('editCertificate', [
                'title' => 'Perubahan tab lain', 'visible' => true,
            ], arguments: ['id' => 2])->assertHasNoErrors();

        $staleTab->call('saveCertificates')->assertHasNoErrors();

        $content = SitePage::query()->where('kind', 'profile')->firstOrFail()->profileContent();
        $this->assertSame('Perubahan tab lain', $content['certificates'][1]['title']);
        $this->assertSame('Perubahan tab lain', $staleTab->get('certificatesData')[1]['title']);
    }

    public function test_about_editor_marks_dirty_sections_and_guards_links(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get('/admin/profile')
            ->assertSee('editor-unsaved')
            ->assertSee('editor-confirm-leave')
            ->assertSee('guardLeave')
            ->assertSee('Kembali ke navigasi')
            ->assertSee('moveCertificateById')
            ->assertDontSee('id="organization"', false)
            ->assertDontSee('Kelola Struktur Organisasi')
            ->assertDontSee('Alamat halaman')
            ->assertDontSee('Alamat bagian')
            ->assertDontSee('Slot foto yang dibiarkan kosong')
            ->assertDontSee('Atur judul')
            ->assertDontSee('Dokumen unggahan')
            ->assertDontSee('Dokumen bawaan')
            ->assertDontSee('Lihat dokumen')
            ->assertDontSee('3 sertifikat')
            ->assertDontSee('<span class="dashboard-status is-success">Tampil</span>', false);
    }
}
