<?php

namespace App\Filament\Resources\CertificationSchemes;

use App\Filament\Exports\ContentExport;
use App\Filament\Resources\CertificationSchemes\Pages\ManageCertificationSchemes;
use App\Models\CertificationScheme;
use App\Models\SchemeCategory;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Support\RawJs;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use pxlrbt\FilamentExcel\Actions\Tables\ExportAction;
use pxlrbt\FilamentExcel\Actions\Tables\ExportBulkAction;

class CertificationSchemeResource extends Resource
{
    protected static ?string $model = CertificationScheme::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|\UnitEnum|null $navigationGroup = 'Data Sertifikasi';

    protected static ?string $navigationLabel = 'Skema Sertifikasi';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Skema Sertifikasi';

    protected static ?string $pluralModelLabel = 'Skema Sertifikasi';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identitas')->columns(2)->columnSpanFull()->schema([
                TextInput::make('name')->label('Nama Skema')->required()->maxLength(255),
                Select::make('category')->label('Kategori')->placeholder('Tanpa kategori')->searchable()->rules(['nullable', 'string', 'max:255', 'exists:scheme_categories,name'])
                    ->options(fn (): array => SchemeCategory::query()->orderBy('name')->pluck('name', 'name')->all())
                    ->belowContent(Action::make('manageCategories')->label('Kelola Kategori')->link()->authorize('manage-admin')
                        ->modalHeading('Kategori Skema Sertifikasi')->modalWidth('4xl')
                        ->schema([Livewire::make(CategoryTable::class)->key('scheme-categories-field')])
                        ->modalSubmitAction(false)->modalCancelActionLabel('Tutup'))
                    ->createOptionForm([TextInput::make('name')->label('Kategori Baru')->required()->maxLength(255)
                        ->mutateStateForValidationUsing(fn (?string $state): string => trim($state ?? ''))
                        ->unique(table: SchemeCategory::class, column: 'name')])
                    ->createOptionUsing(function (array $data): string {
                        $name = SchemeCategory::query()->create(['name' => $data['name']])->name;
                        Notification::make()->success()->title('Kategori skema berhasil ditambahkan.')->send();

                        return $name;
                    }),
                TextInput::make('document_url')->label('Link Dokumen Skema')->url()->maxLength(2048)
                    ->rules(['nullable', 'url:https', 'max:2048'])
                    ->helperText('Tautan Google Drive ke PDF dokumen skema. Tombol "Lihat Dokumen Skema" tampil di katalog dan halaman detail jika diisi.')
                    ->placeholder('https://drive.google.com/file/d/.../view')->columnSpanFull(),
            ]),
            Section::make('Pelaksanaan & Biaya')->columns(2)->columnSpanFull()->schema([
                Select::make('level')->label('Level KKNI')->options(array_combine(range(1, 9), range(1, 9)))->required()->in(range(1, 9)),
                TextInput::make('price')->label('Harga')->prefix('Rp')->mask(RawJs::make(<<<'JS'
                    $money($input, ',', '.', 0)
                    JS))->stripCharacters('.')
                    ->formatStateUsing(fn ($state): ?string => $state === null ? null : number_format((int) $state, 0, ',', '.'))
                    ->inputMode('numeric')->rules(['nullable', 'integer', 'min:0', 'max:4294967295']),
                Select::make('type')->label('Jenis Skema')->default('Okupasi')->required()->searchable()->rules(['string', 'max:255'])
                    ->options(fn (Get $get): array => CertificationScheme::TYPE_OPTIONS + CertificationScheme::query()->distinct()->orderBy('type')->pluck('type', 'type')->all() + (filled($get('type')) ? [$get('type') => $get('type')] : []))
                    ->createOptionForm([TextInput::make('name')->label('Jenis Skema Baru')->required()->maxLength(255)])
                    ->createOptionUsing(function (array $data): string {
                        $type = trim($data['name']);
                        Notification::make()->success()->title('Jenis skema berhasil ditambahkan.')->send();

                        return $type;
                    }),
                Select::make('license_status')->label('Status Lisensi')
                    ->options(CertificationScheme::LICENSE_STATUS_OPTIONS)
                    ->default('Okupasi Nasional')
                    ->required()
                    ->in(array_keys(CertificationScheme::LICENSE_STATUS_OPTIONS)),
                Select::make('methods')->label('Metode')->multiple()->options(['luring' => 'Luring', 'jarak-jauh' => 'Daring'])->required(),
                FileUpload::make('thumbnail')->label('Gambar')->disk('public')->visibility('public')->directory('schemes')->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(5120)->helperText('JPEG, PNG, atau WebP, maks. 5 MB (disarankan 1200×675 px, 16:9).'),
            ]),
            Section::make('Unit Kompetensi')->columnSpanFull()->schema([
                Repeater::make('units')->label('Unit Kompetensi')->schema([TextInput::make('code')->label('Kode')->required()->maxLength(255), TextInput::make('title')->label('Judul')->required()->maxLength(1000), Textarea::make('description')->label('Deskripsi Unit')->maxLength(10000)->columnSpanFull()])->reorderableWithButtons()->columns(2)->columnSpanFull(),
            ]),
            Section::make('Persyaratan')->columnSpanFull()->schema([
                Repeater::make('basic_requirements')->label('Persyaratan Dasar')
                    ->simple(Textarea::make('requirement')->label('Poin persyaratan')->required()->rows(2)->maxLength(2000))
                    ->default(fn (): array => CertificationScheme::defaultBasicRequirements())
                    ->addActionLabel('Tambah Persyaratan Dasar')->reorderableWithButtons()->columnSpanFull(),
                Repeater::make('administrative_requirements')->label('Persyaratan Administrasi')
                    ->simple(Textarea::make('requirement')->label('Poin persyaratan')->required()->rows(2)->maxLength(2000))
                    ->default(['KTP (WNI)/ Paspor dan Kartu Izin Tinggal Terbatas (Kitas) (WNA)', 'Pas Photo 3x4 background merah'])
                    ->addActionLabel('Tambah Persyaratan Administrasi')->reorderableWithButtons()->columnSpanFull(),
                Toggle::make('is_active')->label('Aktif')->default(true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $editAction = EditAction::make()->label('Edit')->modalWidth('5xl')->successNotificationTitle('Skema sertifikasi berhasil diperbarui.');
        $deleteAction = DeleteAction::make()->label('Hapus')->successNotificationTitle('Skema sertifikasi berhasil dihapus.');

        return $table
            ->columns([
                TextColumn::make('name')->label('Skema')->searchable()->sortable(),
                TextColumn::make('category')->label('Kategori')->searchable(),
                TextColumn::make('level')->label('Level')->sortable()->toggleable(),
                TextColumn::make('type')->label('Jenis Skema')->toggleable(),
                TextColumn::make('license_status')->label('Status Lisensi')->toggleable(),
                TextColumn::make('price')->label('Harga')->money('IDR')->sortable()->toggleable()->placeholder('Belum ditetapkan'),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])

            ->recordAction('edit')->filters([TernaryFilter::make('is_active')->label('Status aktif')])
            ->headerActions([ExportAction::make()->label('Ekspor')->exports([ContentExport::make()])->authorize('manage-admin')])
            ->toolbarActions([ExportBulkAction::make()->label('Ekspor terpilih')->exports([ContentExport::make()])->authorize('manage-admin')])
            ->emptyStateHeading('Belum ada data yang sesuai')->emptyStateActions([CreateAction::make()->label('Tambah Skema')->modalWidth('5xl')->successNotificationTitle('Skema sertifikasi berhasil ditambahkan.')])
            ->recordActions([Action::make('deactivate')->label('Nonaktifkan')->color('warning')->requiresConfirmation()->visible(fn ($record) => $record->is_active)->authorize('manage-admin')->action(function ($record): void {
                $record->update(['is_active' => false]);
                Notification::make()->success()->title('Skema sertifikasi berhasil dinonaktifkan.')->send();
            }), $editAction, $deleteAction])
            ->contextMenuActions([$editAction, $deleteAction]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageCertificationSchemes::route('/')];
    }
}
