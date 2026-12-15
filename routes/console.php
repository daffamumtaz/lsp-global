<?php

use App\Support\BackupStorage;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

$googleBackupConfigured = BackupStorage::isConfigured(...);

Schedule::command('backup:clean --isolated')->dailyAt('01:00')->timezone('Asia/Jakarta')->withoutOverlapping()->when($googleBackupConfigured);
Schedule::command('backup:run --only-db --isolated')->dailyAt('01:30')->timezone('Asia/Jakarta')->withoutOverlapping()->when($googleBackupConfigured);
Schedule::command('backup:run --only-files --isolated')->weeklyOn(0, '02:30')->timezone('Asia/Jakarta')->withoutOverlapping()->when($googleBackupConfigured);
Schedule::command('backup:monitor')->dailyAt('03:00')->timezone('Asia/Jakarta')->withoutOverlapping()->when($googleBackupConfigured);

Schedule::command('queue:work database --queue=backups --stop-when-empty --max-time=50 --timeout=300')
    ->everyMinute()
    ->withoutOverlapping(7)
    ->runInBackground()
    ->when($googleBackupConfigured);
