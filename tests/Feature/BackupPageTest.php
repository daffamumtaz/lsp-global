<?php

namespace Tests\Feature;

use App\Filament\Pages\Backup;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BackupPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_backup_page(): void
    {
        $this->get('/admin/backup')->assertRedirect('/admin/login');
    }

    public function test_regular_user_cannot_access_backup_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin/backup')->assertForbidden();
    }

    public function test_admin_can_access_backup_page_and_sees_unconfigured_state(): void
    {
        config([
            'filesystems.disks.google.clientId' => null,
            'filesystems.disks.google.clientSecret' => null,
            'filesystems.disks.google.refreshToken' => null,
        ]);

        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->get('/admin/backup')
            ->assertOk()
            ->assertSee('Google Drive belum dikonfigurasi.');

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::actingAs($admin)
            ->test(Backup::class)
            ->assertOk()
            ->assertSee('Google Drive belum dikonfigurasi.');
    }
}
