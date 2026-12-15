<?php

namespace Tests\Feature;

use App\Filament\Resources\Processes\Pages\EditProcess;
use App\Filament\Resources\Processes\RelationManagers\StagesRelationManager;
use App\Models\Process;
use App\Models\ProcessStage;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProcessCmsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->admin()->create());
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    private function editor(string $class, Process $process): mixed
    {
        return Livewire::test($class, ['ownerRecord' => $process, 'pageClass' => EditProcess::class]);
    }

    public function test_admin_process_editor_has_no_preview_action_or_footer_preview(): void
    {
        $process = Process::factory()->create(['is_active' => false]);
        $editor = Livewire::test(EditProcess::class, ['record' => $process->id]);
        $this->assertNull($editor->instance()->getAction('preview'));
        $editor->assertDontSee('Preview Alur')->assertDontSee('data-admin-preview-kind', false);
    }

    public function test_guests_cannot_open_process_editor(): void
    {
        auth()->logout();
        $this->get('/admin/processes')->assertRedirect('/admin/login');
    }

    public function test_existing_process_can_be_edited_and_disabled_with_stable_slug(): void
    {
        $process = Process::factory()->create(['slug' => 'alur-uji']);
        $this->get('/admin/processes')->assertOk()->assertDontSee('Alamat Alur');
        $this->get("/admin/processes/{$process->id}/edit")->assertOk()->assertDontSee('Alamat Alur (slug)');
        Livewire::test(EditProcess::class, ['record' => $process->id])->fillForm(['title' => 'Alur Diubah', 'is_active' => false])->call('save')->assertHasNoFormErrors()->assertNotified('Alur asesmen berhasil disimpan.');
        $this->assertFalse($process->refresh()->is_active);
        $this->assertSame('Alur Diubah', $process->title);
        $this->assertSame('alur-uji', $process->slug);
    }

    public function test_stage_crud_and_scoped_reordering(): void
    {
        $process = Process::factory()->create();
        $modal = $this->editor(StagesRelationManager::class, $process)->mountAction(TestAction::make('create')->table());
        $this->assertSame('Create Tahap', $modal->instance()->getMountedAction()->getModalHeading());
        $this->editor(StagesRelationManager::class, $process)->callAction(TestAction::make('create')->table(), ['title' => 'Tahap Baru', 'description' => null, 'order' => 1, 'is_active' => true])->assertHasNoActionErrors()->assertNotified('Tahap berhasil ditambahkan.');
        $stage = $process->stages()->firstOrFail();
        $second = ProcessStage::factory()->create(['process_id' => $process->id, 'order' => 2]);
        $this->editor(StagesRelationManager::class, $process)->call('reorderTable', [$second->id, $stage->id]);
        $this->assertSame(1, $second->refresh()->order);
        $this->editor(StagesRelationManager::class, $process)->callAction(TestAction::make('delete')->table($stage))->assertHasNoActionErrors();
        $this->assertModelMissing($stage);
    }

    public function test_stage_narrative_saved_in_filament_is_published_as_markdown(): void
    {
        $stage = ProcessStage::factory()->create();
        $narrative = "Ikuti petunjuk asesor.\n\n- **Kompeten:** penerbitan sertifikat.\n- **Belum kompeten:** tindak lanjut sesuai ketentuan LSP.";
        $this->editor(StagesRelationManager::class, $stage->process)
            ->callAction(TestAction::make('edit')->table($stage), ['title' => 'Narasi CMS', 'description' => $narrative, 'order' => 1, 'is_active' => true])
            ->assertHasNoActionErrors();
        $this->assertSame($narrative, $stage->refresh()->description);
        $result = $this->processGraph($stage->process->slug);
        $this->assertSame('Narasi CMS', $result['stages'][0]['title']);
        $this->assertStringContainsString('<strong>Kompeten:</strong>', $result['stages'][0]['descriptionHtml']);
    }
}
