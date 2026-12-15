<?php

namespace App\Filament\Pages;

use App\Jobs\RunBackup;
use App\Support\BackupStorage;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class Backup extends Page
{
    protected string $view = 'filament.pages.backup';

    protected static ?string $title = 'Backup';

    protected static ?string $navigationLabel = 'Backup';

    protected static string|\UnitEnum|null $navigationGroup = 'Administrasi';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCloudArrowUp;

    protected static ?int $navigationSort = 5;

    public ?string $backupError = null;

    public static function canAccess(): bool
    {
        return Gate::allows('manage-admin');
    }

    public function isConfigured(): bool
    {
        return BackupStorage::isConfigured();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('backupDb')
                ->label('Backup Database')
                ->icon(Heroicon::OutlinedCircleStack)
                ->requiresConfirmation()
                ->modalHeading('Mulai backup database?')
                ->modalDescription('Proses backup database ke Google Drive mungkin memerlukan beberapa saat.')
                ->modalSubmitActionLabel('Mulai Backup')
                ->disabled(fn (): bool => ! $this->isConfigured())
                ->action(fn () => $this->runBackup(true, 'Backup database')),
            Action::make('backupFiles')
                ->label('Backup File')
                ->icon(Heroicon::OutlinedFolderArrowDown)
                ->color('gray')
                ->requiresConfirmation()
                ->modalHeading('Mulai backup file?')
                ->modalDescription('Proses backup file ke Google Drive mungkin memerlukan beberapa saat.')
                ->modalSubmitActionLabel('Mulai Backup')
                ->disabled(fn (): bool => ! $this->isConfigured())
                ->action(fn () => $this->runBackup(false, 'Backup file')),
        ];
    }

    public function deleteBackupAction(): Action
    {
        return Action::make('deleteBackup')
            ->label('Hapus')
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading('Hapus file backup?')
            ->modalDescription('File backup yang dihapus dari Google Drive tidak dapat dikembalikan.')
            ->modalSubmitActionLabel('Hapus')
            ->action(fn (array $arguments) => $this->deleteBackup((string) ($arguments['path'] ?? '')));
    }

    /**
     * @return array<int, array{path: string, name: string, size: string, modified_at: string, timestamp: int}>
     */
    public function getBackupsProperty(): array
    {
        $this->backupError = null;

        if (! $this->isConfigured()) {
            return [];
        }

        try {
            $disk = Storage::disk('google');
            $files = $disk->files(BackupStorage::directory());

            $items = [];
            foreach ($files as $path) {
                if (! BackupStorage::contains($path)) {
                    continue;
                }

                $timestamp = (int) $disk->lastModified($path);
                $items[] = [
                    'path' => $path,
                    'name' => basename($path),
                    'size' => $this->formatBytes((int) $disk->size($path)),
                    'modified_at' => CarbonImmutable::createFromTimestamp($timestamp, 'Asia/Jakarta')->format('d M Y H:i'),
                    'timestamp' => $timestamp,
                ];
            }

            usort($items, fn (array $a, array $b): int => $b['timestamp'] <=> $a['timestamp']);

            return $items;
        } catch (Throwable) {
            $this->backupError = 'Gagal terhubung ke Google Drive.';

            return [];
        }
    }

    public function downloadBackup(string $path): ?StreamedResponse
    {
        abort_unless(self::canAccess(), 403);

        if (! $this->isConfigured() || ! BackupStorage::contains($path)) {
            return null;
        }

        try {
            $disk = Storage::disk('google');

            if (! $disk->exists($path)) {
                Notification::make()->title('File backup tidak ditemukan.')->warning()->send();

                return null;
            }

            return $disk->download($path, basename($path));
        } catch (Throwable) {
            Notification::make()->title('Gagal mengunduh backup.')->danger()->send();

            return null;
        }
    }

    public function deleteBackup(string $path): void
    {
        abort_unless(self::canAccess(), 403);

        if (! $this->isConfigured() || ! BackupStorage::contains($path)) {
            return;
        }

        try {
            Storage::disk('google')->delete($path);
            Notification::make()->title('Backup dihapus.')->success()->send();
        } catch (Throwable) {
            Notification::make()->title('Gagal menghapus backup.')->danger()->send();
        }
    }

    private function runBackup(bool $databaseOnly, string $label): void
    {
        abort_unless(self::canAccess(), 403);

        if (! $this->isConfigured()) {
            Notification::make()->title('Google Drive belum dikonfigurasi.')->warning()->send();

            return;
        }

        try {
            RunBackup::dispatch($databaseOnly);
            Notification::make()->title("{$label} masuk antrean.")->success()->send();
        } catch (Throwable) {
            Notification::make()->title("{$label} gagal.")->danger()->send();
        }
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes.' B';
        }

        $units = ['KB', 'MB', 'GB', 'TB'];
        $value = $bytes / 1024;

        foreach ($units as $unit) {
            if ($value < 1024 || $unit === 'TB') {
                return number_format($value, 2).' '.$unit;
            }
            $value /= 1024;
        }

        return $bytes.' B';
    }
}
