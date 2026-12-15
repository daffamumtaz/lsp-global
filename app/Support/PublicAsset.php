<?php

namespace App\Support;

final class PublicAsset
{
    public static function versioned(string $path): string
    {
        $file = public_path($path);
        $modifiedAt = is_file($file) ? filemtime($file) : false;

        return asset($path).($modifiedAt === false ? '' : '?v='.$modifiedAt);
    }
}
