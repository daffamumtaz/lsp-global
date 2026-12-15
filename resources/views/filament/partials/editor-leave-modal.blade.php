<x-filament::modal
    id="editor-leave"
    alignment="center"
    teleport="body"
    icon="heroicon-o-exclamation-triangle"
    icon-color="warning"
    heading="Perubahan belum disimpan"
    description="Ada perubahan yang belum disimpan. Jika keluar sekarang, perubahan itu akan hilang."
    width="md"
>
    <x-slot name="footer">
        <div class="editor-modal-actions">
            <x-filament::button color="gray" x-on:click="$dispatch('close-modal', { id: 'editor-leave' })">
                Tetap di sini
            </x-filament::button>
            <x-filament::button color="danger" x-on:click="$dispatch('editor-confirm-leave')">
                Keluar tanpa menyimpan
            </x-filament::button>
        </div>
    </x-slot>
</x-filament::modal>
