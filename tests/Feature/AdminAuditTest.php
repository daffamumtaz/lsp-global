<?php

namespace Tests\Feature;

use App\Filament\Pages\History;
use App\Models\Process;
use App\Models\ProcessActor;
use App\Models\ProcessConnection;
use App\Models\SitePage;
use App\Models\Tuk;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class AdminAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_process_deletion_records_actor_and_cascade_snapshot_once(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        $edge = ProcessConnection::factory()->create();
        $process = $edge->process;
        $process->delete();
        $logs = Activity::query()->where('subject_type', $process::class)->where('subject_id', $process->id)->where('event', 'deleted')->get();
        $this->assertCount(1, $logs);
        $this->assertSame($admin->id, $logs[0]->causer_id);
        $this->assertSame([$edge->id], $logs[0]->properties['cascade']['connection_ids']);
    }

    public function test_actor_deletion_records_steps_that_become_unassigned(): void
    {
        $edge = ProcessConnection::factory()->create();
        $actor = ProcessActor::factory()->create(['process_id' => $edge->process_id]);
        $edge->sourceStep->update(['actor_id' => $actor->id]);
        $actor->delete();
        $log = Activity::query()->where('subject_type', $actor::class)->where('subject_id', $actor->id)->where('event', 'deleted')->firstOrFail();
        $this->assertSame([$edge->source_step_id], $log->properties['cascade']['unassigned_step_ids']);
    }

    public function test_rolled_back_process_change_leaves_no_success_log(): void
    {
        $process = Process::factory()->create();
        $count = Activity::query()->count();
        DB::beginTransaction();
        $process->update(['title' => 'Rolled back']);
        DB::rollBack();
        $this->assertSame($count, Activity::query()->count());
        $this->assertNotSame('Rolled back', $process->refresh()->title);
    }

    public function test_history_is_available_to_admin(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/admin/history')
            ->assertOk()->assertDontSee('Halaman dalam Pengembangan');
    }

    public function test_history_formats_indonesian_descriptions_diffs_and_filters(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Editor Audit']);
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $tuk = Tuk::factory()->create(['name' => 'TUK Merdeka']);
        $tuk->update(['name' => 'TUK Nusantara']);

        $deletedTuk = Tuk::factory()->create(['name' => 'TUK Dihapus']);
        $deletedTuk->delete();

        $page = SitePage::query()->where('kind', 'landing')->firstOrFail();
        $oldAbout = $page->landingContent()['about'];
        $newAbout = [...$oldAbout, 'description' => 'Deskripsi terbaru'];
        activity()
            ->performedOn($page)
            ->causedBy($admin)
            ->event('updated')
            ->withProperties(['section' => 'about'])
            ->withChanges(['old' => ['about' => $oldAbout], 'attributes' => ['about' => $newAbout]])
            ->log('Mengubah Tentang');

        $systemActivity = Activity::query()->where('subject_type', Tuk::class)->where('event', 'created')->firstOrFail();
        $systemActivity->update(['causer_id' => null, 'causer_type' => null]);

        $aboutActivity = Activity::query()->where('subject_type', SitePage::class)->latest('id')->firstOrFail();
        $rows = History::diffRows($aboutActivity);
        $this->assertCount(1, $rows);
        $this->assertSame('Tentang · Deskripsi', $rows[0]['field']);
        $this->assertSame('Deskripsi terbaru', $rows[0]['after']);

        $deletedActivity = Activity::query()->where('subject_type', Tuk::class)->where('event', 'deleted')->latest('id')->firstOrFail();
        $this->assertSame('Menghapus Mitra / TUK', History::formatDescription($deletedActivity));
        $this->assertSame('TUK Dihapus', History::subjectName($deletedActivity));
        $this->assertSame('Berkas Media', History::subjectTypeLabel('Spatie\\MediaLibrary\\MediaCollections\\Models\\Media'));

        $tukUpdateActivity = Activity::query()
            ->where('subject_type', Tuk::class)
            ->where('subject_id', $tuk->id)
            ->latest('id')
            ->firstOrFail();

        Livewire::test(History::class)
            ->assertSee('Menghapus Mitra / TUK')
            ->assertSee('TUK Nusantara')
            ->assertSee('Landing Page · Tentang')
            ->filterTable('source', 'system')
            ->assertCanSeeTableRecords([$systemActivity])
            ->assertCanNotSeeTableRecords([$aboutActivity])
            ->resetTableFilters()
            ->searchTable('Nusantara')
            ->assertCanSeeTableRecords([$tukUpdateActivity])
            ->searchTable('')
            ->mountAction(TestAction::make('view')->table($aboutActivity))
            ->assertMountedActionModalSeeHtml([
                'Rincian Perubahan',
                'Tentang · Deskripsi',
                'Deskripsi terbaru',
            ]);
    }
}
