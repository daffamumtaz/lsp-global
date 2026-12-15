<?php

namespace App\Filament\Resources\Processes\Pages;

use App\Filament\Resources\Processes\ProcessResource;
use Filament\Resources\Pages\EditRecord;

class EditProcess extends EditRecord
{
    protected static string $resource = ProcessResource::class;

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Alur asesmen berhasil disimpan.';
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
