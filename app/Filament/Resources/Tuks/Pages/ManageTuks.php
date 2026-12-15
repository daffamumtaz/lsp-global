<?php

namespace App\Filament\Resources\Tuks\Pages;

use App\Filament\Resources\Tuks\TukResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageTuks extends ManageRecords
{
    protected static string $resource = TukResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah TUK')
                ->modalWidth('5xl')
                ->successNotificationTitle('Mitra / TUK berhasil ditambahkan.'),
        ];
    }
}
