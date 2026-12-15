<x-filament-panels::page>
    <p class="content-help">Judul dan subjudul Beranda lainnya tetap dapat diedit di Landing Page; Profil, Visi &amp; Misi di Tentang Kami.</p>
    <form wire:submit="save" class="editor-form">
        {{ $this->form }}
        <div class="editor-actions">
            <x-filament::button type="submit" color="success" icon="heroicon-o-check">Simpan Judul &amp; Subjudul</x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
