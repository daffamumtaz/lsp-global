<x-filament-panels::page>
    @if (! $this->isConfigured())
        <x-filament::section>
            <div class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">
                Google Drive belum dikonfigurasi.
            </div>
        </x-filament::section>
    @else
        @php($backups = $this->backups)
        <x-filament::section>
            @if (filled($this->backupError))
                <div class="rounded-lg border border-danger-300 bg-danger-50 p-4 text-sm text-danger-700 dark:border-danger-500/40 dark:bg-danger-500/10 dark:text-danger-300" role="alert">
                    {{ $this->backupError }}
                </div>
            @elseif (count($backups) === 0)
                <div class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">
                    Belum ada file backup.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full table-auto divide-y divide-gray-200 text-start text-sm dark:divide-white/10">
                        <thead>
                            <tr class="text-gray-500 dark:text-gray-400">
                                <th class="px-3 py-2 text-start font-medium">File</th>
                                <th class="px-3 py-2 text-start font-medium">Ukuran</th>
                                <th class="px-3 py-2 text-start font-medium">Waktu</th>
                                <th class="px-3 py-2 text-end font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                            @foreach ($backups as $backup)
                                <tr wire:key="backup-{{ md5($backup['path']) }}">
                                    <td class="px-3 py-2.5 font-mono text-xs text-gray-950 dark:text-white">{{ $backup['name'] }}</td>
                                    <td class="px-3 py-2.5 text-gray-600 dark:text-gray-300">{{ $backup['size'] }}</td>
                                    <td class="px-3 py-2.5 text-gray-600 dark:text-gray-300">{{ $backup['modified_at'] }}</td>
                                    <td class="px-3 py-2.5 text-end">
                                        <div class="inline-flex items-center gap-2">
                                            <x-filament::button
                                                size="xs"
                                                color="gray"
                                                wire:click="downloadBackup(@js($backup['path']))"
                                                wire:loading.attr="disabled"
                                                wire:target="downloadBackup(@js($backup['path']))"
                                            >
                                                <span wire:loading.remove wire:target="downloadBackup(@js($backup['path']))">Unduh</span>
                                                <span wire:loading wire:target="downloadBackup(@js($backup['path']))">Mengunduh...</span>
                                            </x-filament::button>
                                            <x-filament::button
                                                size="xs"
                                                color="danger"
                                                wire:click="mountAction('deleteBackup', { path: @js($backup['path']) })"
                                                wire:loading.attr="disabled"
                                            >
                                                Hapus
                                            </x-filament::button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-filament::section>
    @endif
</x-filament-panels::page>
