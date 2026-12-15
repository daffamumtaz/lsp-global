<?php

namespace App\Filament\Resources\Processes\RelationManagers;

use App\Models\ProcessStage;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class StagesRelationManager extends RelationManager
{
    protected static string $relationship = 'stages';

    protected static ?string $title = 'Tahap';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')
                ->label('Judul Tahap')
                ->required()
                ->maxLength(255),
            MarkdownEditor::make('description')
                ->label('Detail Tahap')
                ->maxLength(10000)
                ->fileAttachments(false)
                ->toolbarButtons([['bold', 'italic'], ['bulletList', 'orderedList'], ['undo', 'redo']])
                ->helperText('Tulis seluruh narasi tahap di sini, termasuk persiapan dan hasil asesmen. Gunakan paragraf atau poin-poin.')
                ->columnSpanFull(),
            TextInput::make('order')
                ->label('Urutan')
                ->numeric()
                ->integer()
                ->minValue(1)
                ->maxValue(1000000)
                ->default(1)
                ->required(),
            Toggle::make('is_active')
                ->label('Aktif')
                ->default(true)
                ->required(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function scopeData(array $data): array
    {
        $data['process_id'] = $this->getOwnerRecord()->id;

        return $data;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel('Tahap')
            ->pluralModelLabel('Tahap')
            ->paginated(false)
            ->defaultSort('order')
            ->columns([
                TextColumn::make('title')->label('Judul')->wrap(),
                TextColumn::make('order')->label('Urutan'),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah Tahap')
                    ->mutateFormDataUsing(fn (array $data): array => $this->scopeData($data))
                    ->successNotificationTitle('Tahap berhasil ditambahkan.'),
            ])
            ->recordAction('edit')
            ->recordActions([
                EditAction::make()
                    ->label('Edit')
                    ->mutateFormDataUsing(fn (array $data): array => $this->scopeData($data))
                    ->successNotificationTitle('Tahap berhasil diperbarui.'),
                DeleteAction::make()
                    ->label('Hapus')
                    ->modalDescription(fn (Model $record): string => 'Menghapus tahap ini juga menghapus '.$record->steps()->count().' aktivitas dan hubungan terkait.')
                    ->successNotificationTitle('Tahap berhasil dihapus.'),
            ])
            ->reorderable('order');
    }

    /**
     * @param  array<int, int|string>  $order
     */
    public function reorderTable(array $order, int|string|null $draggedRecordKey = null): void
    {
        abort_unless(auth()->user()?->canAccessPanel(Filament::getPanel('admin')), 403);

        ProcessStage::reorderGroup(['process_id' => $this->getOwnerRecord()->id], $order);
        $this->resetTable();
        Notification::make()->success()->title('Urutan tahap berhasil diperbarui.')->send();
    }
}
