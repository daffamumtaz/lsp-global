<?php

namespace App\Jobs;

use App\Support\BackupStorage;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Artisan;
use RuntimeException;

class RunBackup implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $timeout = 300;

    public int $tries = 1;

    public int $uniqueFor = 3600;

    public function __construct(public readonly bool $databaseOnly)
    {
        $this->onConnection('database')->onQueue('backups');
    }

    public function uniqueId(): string
    {
        return $this->databaseOnly ? 'database' : 'files';
    }

    public function handle(): void
    {
        if (! BackupStorage::isConfigured()) {
            throw new RuntimeException('Konfigurasi Google Drive untuk backup belum lengkap.');
        }

        $exitCode = Artisan::call('backup:run', [
            $this->databaseOnly ? '--only-db' : '--only-files' => true,
            '--isolated' => 75,
        ]);

        if ($exitCode !== 0) {
            throw new RuntimeException('Backup Google Drive gagal atau masih berjalan.');
        }

    }
}
