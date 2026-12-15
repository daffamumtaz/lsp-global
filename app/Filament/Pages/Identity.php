<?php

namespace App\Filament\Pages;

use App\Models\SitePage;
use App\Support\GlyphLibrary;
use App\Support\SocialMediaLibrary;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;

class Identity extends Page
{
    protected string $view = 'filament.pages.identity';

    protected static ?string $title = 'Identitas';

    protected static string|\UnitEnum|null $navigationGroup = 'Administrasi';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        return Gate::allows('manage-admin');
    }

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(SitePage::identityContent());
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Branding')->columns(2)->schema([
                TextInput::make('brand_name')->label('Nama Brand')->required()->maxLength(255)->columnSpanFull(),
                FileUpload::make('logo_path')->label('Logo')->disk('public')->visibility('public')->directory('identity')->image()->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])->maxSize(5120)->openable()->helperText('PNG, JPEG, atau WebP, maks. 5 MB (disarankan 800×400 px, 2:1).'),
                FileUpload::make('icon_path')->label('Icon')->disk('public')->visibility('public')->directory('identity')->image()->acceptedFileTypes(['image/png', 'image/webp'])->maxSize(1024)->openable()->helperText('PNG atau WebP, maks. 1 MB (disarankan 512×512 px, 1:1).'),
                FileUpload::make('favicon_path')->label('Favicon Publik')->disk('public')->visibility('public')->directory('identity')->image()->acceptedFileTypes(['image/png', 'image/webp'])->maxSize(1024)->openable()->helperText('PNG atau WebP, maks. 1 MB (disarankan 64×64 px, 1:1).'),
                FileUpload::make('admin_favicon_path')->label('Favicon Admin')->disk('public')->visibility('public')->directory('identity')->image()->acceptedFileTypes(['image/png', 'image/webp'])->maxSize(1024)->openable()->helperText('PNG atau WebP, maks. 1 MB (disarankan 64×64 px, 1:1, domain admin).'),
            ]),
            Section::make('Kontak & Lokasi')->columns(2)->schema([
                TextInput::make('phone')->label('Nomor Telepon')->tel()->required()->regex('/^(?=(?:\D*\d){8,15}\D*$)\+?[0-9 ()-]+$/')->maxLength(24),
                TextInput::make('email')->label('Email')->email()->required()->maxLength(254),
                TextInput::make('whatsapp')->label('Nomor WhatsApp')->tel()->required()->regex('/^(?=(?:\D*\d){8,15}\D*$)(?:\+?62|0)[0-9 ()-]+$/')->maxLength(24)->helperText('Gunakan format +62 atau 08. Link WhatsApp dibuat otomatis.'),
                TextInput::make('working_hours')->label('Jam Layanan')->maxLength(255),
                TextInput::make('maps_url')->label('Link Lokasi Google Maps')->url()->rules(['nullable', 'url:https'])->maxLength(2048)->helperText('Kosongkan untuk membuat link berdasarkan alamat.')->columnSpanFull(),
                Textarea::make('address')->label('Alamat / Lokasi')->required()->maxLength(2000)->columnSpanFull(),
                Textarea::make('whatsapp_message')->label('Template WhatsApp — kontak umum')->required()->maxLength(2000)->helperText('Untuk footer, kontak mengambang, dan halaman Kontak. Variabel: {brand_name}.')->columnSpanFull(),
                Textarea::make('whatsapp_registration_message')->label('Template WhatsApp — pendaftaran skema')->required()->maxLength(2000)->helperText('Variabel: {brand_name}, {scheme_name}.')->columnSpanFull(),
                Textarea::make('whatsapp_contact_message')->label('Template WhatsApp — formulir kontak')->required()->maxLength(2000)->helperText('Variabel: {brand_name}, {subject}, {name}, {institution}, {phone}, {message}.')->columnSpanFull(),
            ]),
            Section::make('Legalitas')->schema([
                TextInput::make('license_number')->label('Nomor Lisensi')->required()->maxLength(255),
            ]),
            Section::make('Banner Perhatian')->columns(2)->schema([
                Toggle::make('registration_closed_notice_enabled')
                    ->label('Aktifkan Banner Perhatian')
                    ->default(true)
                    ->helperText('Menampilkan banner perhatian di bawah menu navigasi pada seluruh halaman publik.')
                    ->columnSpanFull(),
                Select::make('registration_closed_notice_color')
                    ->label('Warna Banner')
                    ->options([
                        'amber' => 'Kuning Peringatan',
                        'blue' => 'Biru Informasi',
                        'red' => 'Merah Penting',
                        'green' => 'Hijau Sukses',
                        'slate' => 'Abu-abu Netral',
                    ])
                    ->default('amber')
                    ->required(),
                Select::make('registration_closed_notice_icon')
                    ->label('Simbol (Glyph)')
                    ->options(GlyphLibrary::options())
                    ->searchable()
                    ->live()
                    ->prefixIcon(fn (?string $state): Heroicon => GlyphLibrary::heroicon($state, 'alert-triangle'))
                    ->default('alert-triangle')
                    ->required(),
                Textarea::make('registration_closed_notice_text')
                    ->label('Teks Banner Perhatian')
                    ->rows(2)
                    ->required()
                    ->maxLength(500)
                    ->helperText('Gunakan format [teks tautan](/kontak) untuk menyisipkan tautan di dalam teks.')
                    ->columnSpanFull(),
            ]),
            Section::make('Footer')->schema([
                TextInput::make('footer_heading')->label('Judul Footer')->required()->maxLength(255),
                Textarea::make('footer_caption')->label('Caption Footer')->required()->maxLength(2000),
                TextInput::make('copyright_text')->label('Teks Hak Cipta')->required()->maxLength(255),
                Textarea::make('footer_description')->label('Deskripsi Brand')->required()->maxLength(2000),
            ]),
            Section::make('Media Sosial')->schema([
                Repeater::make('social_links')
                    ->label('Daftar Media Sosial')
                    ->schema([
                        Select::make('icon')
                            ->label('Platform / Logo')
                            ->options(SocialMediaLibrary::options())
                            ->searchable()
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (?string $state, Get $get, Set $set): void {
                                if (blank($get('label')) && filled($state)) {
                                    $set('label', SocialMediaLibrary::label($state));
                                }
                            }),
                        TextInput::make('label')
                            ->label('Nama Tampilan')
                            ->placeholder('Contoh: Instagram, X, TikTok')
                            ->required()
                            ->maxLength(80),
                        TextInput::make('url')
                            ->label('URL')
                            ->url()
                            ->rules(['nullable', 'url:https'])
                            ->required(fn (Get $get): bool => (bool) $get('enabled'))
                            ->maxLength(2048)
                            ->placeholder('https://...')
                            ->columnSpanFull(),
                        Toggle::make('enabled')
                            ->label('Tampilkan di situs')
                            ->default(true),
                    ])
                    ->columns(2)
                    ->columnSpanFull()
                    ->addActionLabel('Tambah Media Sosial')
                    ->reorderableWithButtons()
                    ->collapsible()
                    ->defaultItems(0)
                    ->itemLabel(fn (array $state): string => (filled($state['label'] ?? null) ? (string) $state['label'] : SocialMediaLibrary::label($state['icon'] ?? null)).(($state['enabled'] ?? false) ? '' : ' (Nonaktif)')),
            ]),
        ])->statePath('data');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('save')
                ->label('Simpan Identitas')
                ->action('save'),
        ];
    }

    public function save(): void
    {
        abort_unless(Gate::allows('manage-admin'), 403);
        $state = $this->form->getState();
        $state['social_links'] = SocialMediaLibrary::normalize($state['social_links'] ?? []);
        SitePage::query()->updateOrCreate(['kind' => 'identity'], ['title' => 'Identitas', 'content' => $state]);
        Notification::make()->success()->title('Identitas tersimpan dan langsung tampil di situs.')->send();
    }
}
