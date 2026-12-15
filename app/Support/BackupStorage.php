<?php

namespace App\Support;

final class BackupStorage
{
    public static function isConfigured(): bool
    {
        $disk = config('filesystems.disks.google', []);

        return filled($disk['clientId'] ?? null)
            && filled($disk['clientSecret'] ?? null)
            && filled($disk['refreshToken'] ?? null)
            && filled($disk['folder'] ?? null);
    }

    public static function directory(): string
    {
        return (string) config('backup.backup.name');
    }

    public static function contains(string $path): bool
    {
        return dirname($path) === self::directory()
            && ! str_contains($path, '\\')
            && ! preg_match('/[[:cntrl:]]/', $path)
            && str_ends_with(strtolower($path), '.zip');
    }
}
