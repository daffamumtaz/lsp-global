<?php

namespace App\Filament\Pages;

use App\Models\SitePage;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Locked;

class Profile extends Page
{
    protected string $view = 'filament.pages.profile';

    protected static ?string $title = 'Tentang Kami';

    protected static ?string $navigationLabel = 'Tentang Kami';

    protected static string|\UnitEnum|null $navigationGroup = 'Konten Website';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedInformationCircle;

    protected static ?int $navigationSort = 2;

    public ?array $profileData = [];

    public ?array $visionData = [];

    #[Locked]
    public array $certificatesData = [];

    #[Locked]
    public string $certificatesHash = '';

    public function mount(): void
    {
        $content = $this->profilePage()->profileContent();
        $this->profileForm->fill($content['profile']);
        $this->visionForm->fill($content['vision']);
        $this->certificatesData = array_values($content['certificates']);
        $this->certificatesHash = $this->hashCertificates($this->certificatesData);
    }

    public function profileForm(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('hook')->label('Judul Profil')->required()->maxLength(200),
            $this->richText('description', 'Deskripsi')->required(false),
            $this->imageUpload('photo_path', 'Foto kiri (tinggi)', 'profile/photos'),
            $this->imageUpload('photo_two_path', 'Foto kanan atas', 'profile/photos'),
            $this->imageUpload('photo_three_path', 'Foto kanan bawah', 'profile/photos'),
        ])->statePath('profileData');
    }

    public function visionForm(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('hook')->label('Judul Bagian')->required()->maxLength(120),
            $this->richText('vision', 'Visi'),
            $this->richText('mission', 'Misi'),
        ])->statePath('visionData');
    }

    protected function richText(string $name, string $label): RichEditor
    {
        return RichEditor::make($name)->label($label)->required()->maxLength(20000)
            ->toolbarButtons(['bold', 'italic', 'strike', 'link', 'bulletList', 'orderedList', 'undo', 'redo']);
    }

    protected function imageUpload(string $name, string $label, string $directory, bool $hasDefault = false): FileUpload
    {
        $helper = match ($name) {
            'photo_path' => 'JPEG, PNG, atau WebP, maks. 5 MB (disarankan 800×1200 px, 2:3).',
            'image_path' => 'JPEG, PNG, atau WebP, maks. 5 MB (disarankan min. 1200 px).',
            default => 'JPEG, PNG, atau WebP, maks. 5 MB (disarankan 1200×800 px, 3:2).',
        };

        return FileUpload::make($name)->label($label)->disk('public')->visibility('public')->directory($directory)
            ->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(5120)->openable()
            ->helperText($hasDefault ? $helper.' Kosongkan untuk memakai foto bawaan.' : $helper);
    }

    public function editCertificateAction(): Action
    {
        return Action::make('editCertificate')->label('Tambah Sertifikat')
            ->modalHeading('Sertifikat & Legalitas')
            ->modalSubmitActionLabel('Simpan')
            ->color('success')
            ->fillForm(fn (array $arguments): array => $this->certificateForForm($arguments))
            ->schema(fn (array $arguments): array => [
                TextInput::make('title')->label('Nama')->required()->maxLength(160),
                TextInput::make('number')->label('Nomor')->maxLength(255),
                Textarea::make('description')->label('Deskripsi')->rows(5)->maxLength(2000),
                $this->imageUpload('image_path', 'Gambar Sertifikat', 'profile/certificates')
                    ->required(empty($this->certificateForForm($arguments)['fallback_image'] ?? null)),
                Toggle::make('visible')->label('Tampilkan')->default(true),
            ])->action(function (array $data, array $arguments): void {
                $certificates = $this->freshCertificates();
                $index = $this->certificateIndex($certificates, $arguments);

                if (isset($arguments['index']) || isset($arguments['id'])) {
                    if ($index === null) {
                        $this->reportMissingCertificate();

                        return;
                    }
                    $certificates[$index] = [...$certificates[$index], ...$data];
                } else {
                    $certificates[] = [...$data, 'id' => $this->nextCertificateId($certificates), 'fallback_image' => null];
                }

                $this->persistCertificates($certificates);
            });
    }

    public function deleteCertificateAction(): Action
    {
        return Action::make('deleteCertificate')->label('Hapus')->color('danger')
            ->modalHeading('Hapus sertifikat dari daftar?')
            ->modalDescription('Sertifikat akan langsung dihapus dari halaman Tentang Kami.')
            ->modalIcon('heroicon-o-trash')
            ->modalIconColor('danger')
            ->modalSubmitActionLabel('Hapus')
            ->modalCancelActionLabel('Batal')
            ->requiresConfirmation()
            ->action(function (array $arguments): void {
                $certificates = $this->freshCertificates();
                $index = $this->certificateIndex($certificates, $arguments);

                if ($index === null) {
                    $this->reportMissingCertificate();

                    return;
                }

                unset($certificates[$index]);
                $this->persistCertificates(array_values($certificates));
            });
    }

    public function moveCertificate(int $index, int $direction): void
    {
        $id = $this->certificatesData[$index]['id'] ?? null;
        if ($id === null) {
            return;
        }

        $this->moveCertificateById((int) $id, $direction);
    }

    public function moveCertificateById(int $id, int $direction): void
    {
        abort_unless(in_array($direction, [-1, 1], true), 422);
        $certificates = $this->freshCertificates();
        $index = $this->certificateIndex($certificates, ['id' => $id]);
        if ($index === null) {
            $this->reportMissingCertificate();

            return;
        }

        $target = $index + $direction;
        if (isset($certificates[$target])) {
            [$certificates[$index], $certificates[$target]] = [$certificates[$target], $certificates[$index]];
            $this->persistCertificates($certificates);
        }
    }

    public function saveProfile(): void
    {
        $this->saveSection('profile', $this->profileForm->getState(), 'Tentang Kami', 'profile');
    }

    public function saveVision(): void
    {
        $this->saveSection('vision', $this->visionForm->getState(), 'Visi dan Misi', 'vision');
    }

    public function saveCertificates(): void
    {
        $fresh = $this->freshCertificates();
        if ($this->certificatesHash !== $this->hashCertificates($fresh)) {
            $this->certificatesData = $fresh;
            $this->certificatesHash = $this->hashCertificates($fresh);
            Notification::make()->warning()->title('Daftar sertifikat sudah diperbarui. Silakan ulangi perubahan Anda.')->send();

            return;
        }

        $this->persistCertificates($this->certificatesData);
    }

    /**
     * @return array<string, mixed>
     */
    protected function certificateForForm(array $arguments): array
    {
        $certificates = $this->freshCertificates();
        $index = $this->certificateIndex($certificates, $arguments);

        return $index === null ? ['visible' => true] : $certificates[$index];
    }

    /**
     * @param  list<array<string, mixed>>  $certificates
     */
    protected function certificateIndex(array $certificates, array $arguments): ?int
    {
        if (array_key_exists('id', $arguments)) {
            foreach ($certificates as $index => $certificate) {
                if ((int) ($certificate['id'] ?? -1) === (int) $arguments['id']) {
                    return (int) $index;
                }
            }

            return null;
        }

        if (! array_key_exists('index', $arguments)) {
            return null;
        }

        $index = (int) $arguments['index'];

        return array_key_exists($index, $certificates) ? $index : null;
    }

    /**
     * @param  list<array<string, mixed>>  $certificates
     */
    protected function nextCertificateId(array $certificates): int
    {
        return max(array_map(static fn (array $certificate): int => (int) ($certificate['id'] ?? 0), $certificates) ?: [0]) + 1;
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function freshCertificates(): array
    {
        return array_values($this->profilePage()->profileContent()['certificates']);
    }

    /**
     * @param  list<array<string, mixed>>  $certificates
     */
    protected function persistCertificates(array $certificates): void
    {
        $certificates = array_values(Validator::make(['certificates' => $certificates], [
            'certificates' => ['present', 'array', 'max:50'],
            'certificates.*' => ['array:id,title,number,description,image_path,fallback_image,visible'],
            'certificates.*.id' => ['required', 'integer', 'min:1'],
            'certificates.*.title' => ['required', 'string', 'max:160'],
            'certificates.*.number' => ['nullable', 'string', 'max:255'],
            'certificates.*.description' => ['nullable', 'string', 'max:2000'],
            'certificates.*.image_path' => ['nullable', 'string'],
            'certificates.*.fallback_image' => ['nullable', 'string'],
            'certificates.*.visible' => ['required', 'boolean'],
        ])->validate()['certificates']);

        $page = $this->profilePage();
        $changedElsewhere = $this->certificatesHash !== $this->hashCertificates($this->freshCertificates());

        DB::transaction(function () use ($page, $certificates): void {
            $page = SitePage::query()->lockForUpdate()->findOrFail($page->id);
            $content = $page->profileContent();
            $old = $content['certificates'] ?? [];
            $content['certificates'] = $certificates;
            SitePage::withoutEvents(static fn () => $page->update(['content' => $content]));
            activity()->performedOn($page)->causedBy(auth()->user())->event('updated')->withProperties(['section' => 'certificates'])->withChanges(['old' => ['certificates' => $old], 'attributes' => ['certificates' => $certificates]])->log('Mengubah Sertifikat');
        });

        $this->certificatesData = $certificates;
        $this->certificatesHash = $this->hashCertificates($certificates);
        $this->dispatch('editor-section-saved', section: 'certificates');

        if ($changedElsewhere) {
            Notification::make()->warning()->title('Daftar sertifikat sempat berubah di tab lain. Perubahan Anda disimpan ke data terbaru.')->send();
        }

        Notification::make()->success()->title('Sertifikat tersimpan dan langsung tampil di situs.')->send();
    }

    protected function reportMissingCertificate(): void
    {
        $this->certificatesData = $this->freshCertificates();
        $this->certificatesHash = $this->hashCertificates($this->certificatesData);
        Notification::make()->warning()->title('Sertifikat tersebut sudah tidak ada. Daftar dimuat ulang, silakan ulangi perubahan.')->send();
    }

    /**
     * @param  list<array<string, mixed>>  $certificates
     */
    protected function hashCertificates(array $certificates): string
    {
        return md5((string) json_encode($certificates));
    }

    protected function saveSection(string $section, array $data, string $label, string $editorSection): void
    {
        abort_unless(auth()->user()?->canAccessPanel(Filament::getPanel('admin')), 403);
        $page = $this->profilePage();
        // Baca ulang setelah lock agar penyimpanan satu bagian tidak menimpa bagian lain.
        DB::transaction(function () use ($page, $section, $data, $label): void {
            $page = SitePage::query()->lockForUpdate()->findOrFail($page->id);
            $content = $page->profileContent();
            $old = $content[$section] ?? null;
            $content[$section] = $data;
            SitePage::withoutEvents(static fn () => $page->update(['content' => $content]));
            activity()->performedOn($page)->causedBy(auth()->user())->event('updated')->withProperties(['section' => $section])->withChanges(['old' => [$section => $old], 'attributes' => [$section => $data]])->log('Mengubah '.$label);
        });
        $this->dispatch('editor-section-saved', section: $editorSection);
        Notification::make()->success()->title('Perubahan tersimpan dan langsung tampil di situs.')->send();
    }

    protected function profilePage(): SitePage
    {
        return SitePage::query()->firstOrCreate(['kind' => 'profile'], ['title' => 'Tentang Kami', 'content' => SitePage::defaultProfileContent()]);
    }
}
