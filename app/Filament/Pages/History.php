<?php

namespace App\Filament\Pages;

use App\Models\OrganizationPosition;
use App\Models\SitePage;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Spatie\Activitylog\Models\Activity;

class History extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.pages.history';

    protected static ?string $title = 'Riwayat Perubahan';

    protected static string|\UnitEnum|null $navigationGroup = 'Administrasi';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?int $navigationSort = 4;

    public static function canAccess(): bool
    {
        return Gate::allows('manage-admin');
    }

    private const array SUBJECT_LABELS = [
        'CertificationScheme' => 'Skema Sertifikasi',
        'SitePage' => 'Halaman Situs',
        'Tuk' => 'Mitra / TUK',
        'Assessor' => 'Asesor',
        'GalleryItem' => 'Galeri',
        'OrganizationPosition' => 'Struktur Organisasi',
        'Process' => 'Alur Asesmen',
        'ProcessStage' => 'Tahap Alur Asesmen',
        'ProcessStep' => 'Langkah Alur Asesmen',
        'ProcessActor' => 'Aktor Alur Asesmen',
        'ProcessConnection' => 'Koneksi Alur Asesmen',
        'User' => 'Akun Admin',
        'SchemeCategory' => 'Kategori Skema',
        'Media' => 'Berkas Media',
    ];

    private const array EVENT_LABELS = [
        'created' => 'Tambah',
        'updated' => 'Ubah',
        'deleted' => 'Hapus',
        'exported' => 'Ekspor',
        'merged' => 'Gabung',
    ];

    private const array EVENT_COLORS = [
        'created' => 'success',
        'updated' => 'warning',
        'deleted' => 'danger',
        'exported' => 'gray',
        'merged' => 'info',
    ];

    private const array SITE_PAGE_LABELS = [
        'landing' => 'Landing Page',
        'profile' => 'Tentang Kami',
        'information' => 'Informasi',
        'identity' => 'Identitas Situs',
        'sections' => 'Judul & Subjudul Section',
    ];

    private const array SECTION_LABELS = [
        'hero' => 'Hero',
        'about' => 'Tentang',
        'why_us' => 'Mengapa Kami',
        'highlighted_scheme_ids' => 'Skema Highlight',
        'reviews' => 'Ulasan',
        'partners_section' => 'Mitra',
        'partners' => 'Mitra',
        'profile' => 'Profil',
        'vision' => 'Visi & Misi',
        'certificates' => 'Sertifikat',
        'social_links' => 'Media Sosial',
        'footer' => 'Footer',
        'tuk' => 'TUK',
        'assessor' => 'Asesor',
        'directory' => 'Direktori',
    ];

    private const array FIELD_LABELS = [
        'name' => 'Nama',
        'title' => 'Judul',
        'hook' => 'Judul Bagian',
        'description' => 'Deskripsi',
        'caption' => 'Keterangan',
        'summary' => 'Ringkasan',
        'body' => 'Isi',
        'slug' => 'Slug',
        'code' => 'Kode',
        'category' => 'Kategori',
        'type' => 'Jenis',
        'kind' => 'Jenis',
        'level' => 'Level KKNI',
        'price' => 'Biaya',
        'methods' => 'Metode',
        'units' => 'Unit Kompetensi',
        'basic_requirements' => 'Persyaratan Dasar',
        'administrative_requirements' => 'Persyaratan Administrasi',
        'document_url' => 'URL Dokumen',
        'registration_url' => 'URL Pendaftaran',
        'website_url' => 'Link Website',
        'maps_url' => 'Link Google Maps',
        'address' => 'Alamat',
        'city' => 'Kabupaten/Kota',
        'province' => 'Provinsi',
        'latitude' => 'Latitude',
        'longitude' => 'Longitude',
        'logo_path' => 'Logo',
        'photo_path' => 'Foto',
        'photo_two_path' => 'Foto Kanan Atas',
        'photo_three_path' => 'Foto Kanan Bawah',
        'video_path' => 'Video Profil',
        'poster_path' => 'Thumbnail',
        'background_path' => 'Gambar Latar',
        'image_path' => 'Gambar',
        'is_active' => 'Status Aktif',
        'is_admin' => 'Akses Admin',
        'visible' => 'Tampil',
        'certificate' => 'Nomor Sertifikat (MET)',
        'expires_on' => 'Masa Berlaku',
        'field' => 'Bidang',
        'import_notes' => 'Catatan',
        'person_name' => 'Nama Pejabat',
        'credentials' => 'Gelar',
        'members' => 'Anggota',
        'order' => 'Urutan',
        'year' => 'Tahun',
        'date' => 'Tanggal',
        'location' => 'Lokasi',
        'media_type' => 'Jenis Media',
        'file_name' => 'Nama Berkas',
        'mime_type' => 'Tipe Berkas',
        'size' => 'Ukuran Berkas',
        'collection_name' => 'Koleksi',
        'model_type' => 'Tipe Target',
        'model_id' => 'ID Target',
        'order_column' => 'Urutan',
        'vision' => 'Visi',
        'mission' => 'Misi',
        'email' => 'Email',
        'phone' => 'Telepon',
        'whatsapp' => 'WhatsApp',
        'strengths' => 'Poin Keunggulan Hero',
        'features' => 'Poin Keunggulan',
        'items' => 'Daftar Item',
        'highlighted_scheme_ids' => 'Skema Highlight',
        'actor_id' => 'ID Pelaksana',
        'stage_id' => 'ID Tahap',
        'source_step_id' => 'Langkah Asal',
        'target_step_id' => 'Langkah Tujuan',
        'label' => 'Label',
        'section' => 'Bagian',
        'subject' => 'Subjek',
    ];

    public static function subjectTypeLabel(?string $type): string
    {
        $base = class_basename($type ?? '');

        return self::SUBJECT_LABELS[$base] ?? $base;
    }

    public static function eventLabel(?string $event): string
    {
        return self::EVENT_LABELS[$event ?? ''] ?? 'Ubah';
    }

    public static function eventColor(?string $event): string
    {
        return self::EVENT_COLORS[$event ?? ''] ?? 'warning';
    }

    public static function sectionLabel(Activity $record): ?string
    {
        $section = $record->properties['section'] ?? null;
        if (! is_string($section) || trim($section) === '') {
            return null;
        }

        return self::SECTION_LABELS[$section] ?? ucfirst(str_replace('_', ' ', $section));
    }

    public static function subjectName(Activity $record): ?string
    {
        $subject = $record->subject;
        $section = self::sectionLabel($record);

        if ($subject instanceof SitePage) {
            $pageName = self::SITE_PAGE_LABELS[$subject->kind] ?? $subject->title ?? 'Halaman Situs';

            return $section ? "{$pageName} · {$section}" : $pageName;
        }

        if ($subject instanceof OrganizationPosition) {
            $title = trim((string) ($subject->title ?? ''));
            $person = trim((string) ($subject->person_name ?? ''));
            if ($title !== '' && $person !== '') {
                return "{$title} — {$person}";
            }

            return $title !== '' ? $title : ($person !== '' ? $person : null);
        }

        if ($subject instanceof Model) {
            foreach (['name', 'title', 'file_name', 'label', 'subject'] as $attribute) {
                $value = $subject->getAttribute($attribute);
                if (is_string($value) && trim($value) !== '') {
                    return trim($value);
                }
            }
        }

        $changes = $record->attribute_changes;
        $data = is_object($changes) && method_exists($changes, 'toArray') ? $changes->toArray() : (array) $changes;
        foreach (['old', 'attributes'] as $bucket) {
            $row = is_array($data[$bucket] ?? null) ? $data[$bucket] : [];
            foreach (['name', 'title', 'file_name', 'label', 'person_name', 'email'] as $attribute) {
                $value = $row[$attribute] ?? null;
                if (is_string($value) && trim($value) !== '') {
                    return trim($value);
                }
            }
        }

        return $section;
    }

    public static function formatDescription(Activity $record): string
    {
        $description = trim((string) $record->description);
        $normalized = strtolower($description);

        if (in_array($normalized, ['created', 'updated', 'deleted', 'merged', 'exported', ''], true)) {
            $event = $record->event ?: $normalized;
            $verb = match ($event) {
                'created' => 'Menambahkan',
                'deleted' => 'Menghapus',
                'merged' => 'Menggabungkan',
                'exported' => 'Mengekspor',
                default => 'Mengubah',
            };
            $type = self::subjectTypeLabel($record->subject_type);

            return $type !== '' ? "{$verb} {$type}" : $verb;
        }

        return $description;
    }

    /**
     * @return list<array{field: string, before: string, after: string}>
     */
    public static function diffRows(Activity $record): array
    {
        $changes = $record->attribute_changes;
        $data = is_object($changes) && method_exists($changes, 'toArray') ? $changes->toArray() : (array) $changes;
        $old = self::flattenAssoc(is_array($data['old'] ?? null) ? $data['old'] : []);
        $new = self::flattenAssoc(is_array($data['attributes'] ?? null) ? $data['attributes'] : []);
        $keys = array_values(array_unique([...array_keys($old), ...array_keys($new)]));

        if ($keys === []) {
            return [];
        }

        $rows = [];
        foreach ($keys as $key) {
            $hasOld = array_key_exists($key, $old);
            $hasNew = array_key_exists($key, $new);
            $beforeRaw = $old[$key] ?? null;
            $afterRaw = $new[$key] ?? null;

            if ($hasOld && $hasNew && self::valuesEqual($beforeRaw, $afterRaw)) {
                continue;
            }

            $rows[] = [
                'field' => self::fieldLabel((string) $key),
                'before' => self::stringifyValue($beforeRaw),
                'after' => self::stringifyValue($afterRaw),
            ];
        }

        return $rows;
    }

    /**
     * @return list<array{label: string, value: string}>
     */
    public static function extraProperties(Activity $record): array
    {
        $data = is_object($record->properties) && method_exists($record->properties, 'toArray')
            ? $record->properties->toArray()
            : (array) $record->properties;

        unset($data['section']);

        if ($data === []) {
            return [];
        }

        $labels = [
            'cascade' => 'Dampak penghapusan',
            'merged_positions' => 'Jabatan yang digabung',
        ];

        $items = [];
        foreach ($data as $key => $value) {
            $items[] = [
                'label' => $labels[$key] ?? self::fieldLabel((string) $key),
                'value' => self::stringifyValue($value),
            ];
        }

        return $items;
    }

    public static function formatChanges(mixed $changes): string
    {
        $data = is_object($changes) && method_exists($changes, 'toArray') ? $changes->toArray() : (array) $changes;
        $old = self::flattenAssoc(is_array($data['old'] ?? null) ? $data['old'] : []);
        $attributes = self::flattenAssoc(is_array($data['attributes'] ?? null) ? $data['attributes'] : []);
        $keys = array_unique([...array_keys($old), ...array_keys($attributes)]);

        if ($keys === []) {
            return 'Tidak ada perubahan atribut.';
        }

        $lines = [];
        foreach ($keys as $key) {
            $hasOld = array_key_exists($key, $old);
            $hasNew = array_key_exists($key, $attributes);
            if ($hasOld && $hasNew && self::valuesEqual($old[$key], $attributes[$key])) {
                continue;
            }
            $before = self::stringifyValue($old[$key] ?? null);
            $after = self::stringifyValue($attributes[$key] ?? null);
            $lines[] = self::fieldLabel((string) $key).": {$before} → {$after}";
        }

        return $lines !== [] ? implode("\n", $lines) : 'Tidak ada perubahan atribut.';
    }

    public static function formatProperties(mixed $properties): string
    {
        $data = is_object($properties) && method_exists($properties, 'toArray') ? $properties->toArray() : (array) $properties;
        if ($data === []) {
            return 'Tidak ada detail tambahan.';
        }

        $lines = [];
        foreach ($data as $key => $value) {
            $lines[] = self::fieldLabel((string) $key).': '.self::stringifyValue($value);
        }

        return implode("\n", $lines);
    }

    /**
     * @param  array<string|int, mixed>  $data
     * @return array<string, mixed>
     */
    private static function flattenAssoc(array $data, string $prefix = ''): array
    {
        $result = [];

        foreach ($data as $key => $value) {
            $fullKey = $prefix !== '' ? "{$prefix}.{$key}" : (string) $key;
            if (is_array($value) && $value !== [] && ! array_is_list($value)) {
                $result += self::flattenAssoc($value, $fullKey);
            } else {
                $result[$fullKey] = $value;
            }
        }

        return $result;
    }

    private static function valuesEqual(mixed $before, mixed $after): bool
    {
        if ($before === $after) {
            return true;
        }

        if (is_array($before) && is_array($after)) {
            return json_encode($before) === json_encode($after);
        }

        return false;
    }

    private static function fieldLabel(string $key): string
    {
        if (str_contains($key, '.')) {
            $parts = explode('.', $key);
            $labels = array_map(
                static fn (string $part): string => self::SECTION_LABELS[$part]
                    ?? self::FIELD_LABELS[$part]
                    ?? ucfirst(str_replace('_', ' ', $part)),
                $parts,
            );

            return implode(' · ', $labels);
        }

        return self::FIELD_LABELS[$key] ?? ucfirst(str_replace('_', ' ', $key));
    }

    private static function stringifyValue(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }
        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }
        if (is_array($value)) {
            if ($value === []) {
                return '—';
            }

            if (array_is_list($value)) {
                $allScalar = true;
                foreach ($value as $item) {
                    if (is_array($item) || is_object($item)) {
                        $allScalar = false;
                        break;
                    }
                }
                if ($allScalar) {
                    return implode("\n", array_map(static fn (mixed $item): string => '• '.self::stringifyValue($item), $value));
                }
            }

            return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) ?: '—';
        }

        return (string) $value;
    }

    public function table(Table $table): Table
    {
        return $table->query(Activity::query()->with(['causer', 'subject']))->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d M Y, H:i')
                    ->timezone('Asia/Jakarta')
                    ->description(fn (Activity $record): string => $record->created_at?->locale('id')->diffForHumans() ?? '')
                    ->sortable(),
                TextColumn::make('causer.name')
                    ->label('Pelaku')
                    ->placeholder('Sistem')
                    ->description(fn (Activity $record): string => $record->causer ? 'Admin' : 'Sistem'),
                TextColumn::make('event')
                    ->label('Aksi')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => self::eventLabel($state))
                    ->color(fn (?string $state): string => self::eventColor($state)),
                TextColumn::make('description')
                    ->label('Aktivitas')
                    ->formatStateUsing(fn (mixed $state, Activity $record): string => self::formatDescription($record))
                    ->description(fn (Activity $record): ?string => self::subjectName($record))
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        $driver = DB::getDriverName();
                        $operator = $driver === 'pgsql' ? 'ILIKE' : 'LIKE';
                        $cleaned = str_replace(['%', '_'], '', trim($search));
                        if ($cleaned === '') {
                            return $query;
                        }
                        $pattern = '%'.$cleaned.'%';

                        return $query->where(function (Builder $query) use ($driver, $operator, $pattern): void {
                            $query->where('description', $operator, $pattern)
                                ->orWhereHas('causer', fn (Builder $q): Builder => $q->where('name', $operator, $pattern))
                                ->orWhereRaw(
                                    $driver === 'pgsql'
                                        ? 'CAST(attribute_changes AS TEXT) ILIKE ?'
                                        : 'attribute_changes LIKE ?',
                                    [$pattern],
                                );
                        });
                    })
                    ->wrap(),
                TextColumn::make('subject_type')
                    ->label('Jenis data')
                    ->formatStateUsing(fn (?string $state): string => self::subjectTypeLabel($state))
                    ->toggleable(),
            ])->filters([
                SelectFilter::make('source')
                    ->label('Pelaku / Sumber')
                    ->options(['admin' => 'Admin', 'system' => 'Sistem'])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'admin' => $query->whereNotNull('causer_id'),
                        'system' => $query->whereNull('causer_id'),
                        default => $query,
                    }),
                SelectFilter::make('causer_id')
                    ->label('Admin')
                    ->options(fn (): array => User::query()->orderBy('name')->pluck('name', 'id')->all()),
                SelectFilter::make('subject_type')
                    ->label('Jenis data')
                    ->options(function (): array {
                        $options = Activity::query()
                            ->whereNotNull('subject_type')
                            ->distinct()
                            ->pluck('subject_type')
                            ->mapWithKeys(fn (string $type): array => [$type => self::subjectTypeLabel($type)])
                            ->all();
                        asort($options);

                        return $options;
                    }),
                SelectFilter::make('event')
                    ->label('Aksi')
                    ->options(self::EVENT_LABELS),
                Filter::make('dates')
                    ->label('Tanggal')
                    ->schema([DatePicker::make('from')->label('Dari'), DatePicker::make('until')->label('Sampai')])
                    ->query(fn (Builder $query, array $data): Builder => $query->when($data['from'] ?? null, fn (Builder $query, string $date): Builder => $query->where('created_at', '>=', CarbonImmutable::parse($date, 'Asia/Jakarta')->utc()))->when($data['until'] ?? null, fn (Builder $query, string $date): Builder => $query->where('created_at', '<', CarbonImmutable::parse($date, 'Asia/Jakarta')->addDay()->utc())))
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['from'] ?? null) {
                            $indicators[] = 'Dari: '.CarbonImmutable::parse($data['from'])->format('d M Y');
                        }
                        if ($data['until'] ?? null) {
                            $indicators[] = 'Sampai: '.CarbonImmutable::parse($data['until'])->format('d M Y');
                        }

                        return $indicators;
                    }),
            ])
            ->defaultPaginationPageOption(15)
            ->paginated([15, 25, 50])
            ->recordAction('view')
            ->recordActions([
                ViewAction::make('view')
                    ->label('Detail')
                    ->modalHeading(fn (Activity $record): string => self::formatDescription($record))
                    ->modalWidth('3xl')
                    ->schema([])
                    ->modalContent(fn (Activity $record): View => view('filament.pages.history-detail', [
                        'record' => $record,
                        'rows' => self::diffRows($record),
                        'extras' => self::extraProperties($record),
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup'),
            ])
            ->emptyStateHeading('Belum ada riwayat perubahan')
            ->emptyStateDescription('Perubahan konten dan akses admin akan tercatat di sini.');
    }
}
