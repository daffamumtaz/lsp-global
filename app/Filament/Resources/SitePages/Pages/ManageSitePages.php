<?php

namespace App\Filament\Resources\SitePages\Pages;

use App\Filament\Resources\SitePages\SitePageResource;
use App\Models\CertificationScheme;
use App\Models\SitePage;
use App\Support\GlyphLibrary;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ManageSitePages extends Page
{
    protected static string $resource = SitePageResource::class;

    public const array FEATURE_DESTINATIONS = [
        '/tentang-kami#lisensi' => 'Lisensi & Legalitas',
        '/informasi#tuk' => 'Tempat Uji Kompetensi (TUK)',
        '/informasi#asesor' => 'Asesor Kompetensi',
        '/informasi#alur-asesmen' => 'Alur Asesmen Daring (SJJ)',
        '/skema-sertifikasi' => 'Skema Sertifikasi',
        '/kontak' => 'Kontak',
    ];

    protected static ?string $title = 'Landing Page';

    protected string $view = 'filament.resources.site-pages.pages.manage-site-pages';

    /** @var array<string, mixed> */
    public ?array $heroData = [];

    /** @var array<string, mixed> */
    public ?array $videoData = [];

    /** @var array<string, mixed> */
    public ?array $whyData = [];

    public ?array $aboutData = [];

    /** @var array<string, mixed> */
    public ?array $highlightsData = [];

    /** @var array<string, mixed> */
    public ?array $reviewsData = [];

    public ?array $partnersData = [];

    public function mount(): void
    {
        $content = $this->landingPage()->landingContent();

        $this->heroForm->fill($content['hero']);
        $this->videoForm->fill($content['hero']);
        $this->whyForm->fill($content['why_us']);
        $this->aboutForm->fill([
            'hook' => $content['about']['hook'],
            'description' => SitePage::formatRichText($content['about']['description'] ?? ''),
        ]);
        $this->highlightsForm->fill(['ids' => $content['highlighted_scheme_ids']]);
        $this->reviewsForm->fill($content['reviews']);
        $this->partnersForm->fill($content['partners_section']);
        $this->whyData['features'] = $content['why_us']['features'];
        $this->reviewsData['items'] = $content['reviews']['items'];
    }

    public function heroForm(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->label('Label Atas (Eyebrow)')->required()->maxLength(80),
            TextInput::make('hook')->label('Headline Utama')->required()->maxLength(120),
            Textarea::make('description')->label('Deskripsi Hero')->rows(3)->maxLength(400),
            Repeater::make('strengths')->label('5 Poin Ceklis di Kanan Hero')
                ->simple(TextInput::make('title')->required()->maxLength(120))
                ->required()->minItems(5)->maxItems(5)->reorderableWithButtons(),
        ])->statePath('heroData');
    }

    public function videoForm(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(2)->schema([
                FileUpload::make('video_path')->label('Video Profil')->disk('public')->visibility('public')->directory('landing/hero')->acceptedFileTypes(['video/mp4', 'video/webm'])->maxSize(fn (): int => config('filesystems.max_upload_size_kb'))->openable()->helperText(fn (): string => 'MP4 atau WebM, maks. '.(config('filesystems.max_upload_size_kb') / 1024).' MB (disarankan 1080p, 16:9).'),
                FileUpload::make('poster_path')->label('Thumbnail')->disk('public')->visibility('public')->directory('landing/hero')->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(5120)->openable()->helperText('JPEG, PNG, atau WebP, maks. 5 MB (disarankan 1920×1080 px, 16:9).'),
            ]),
        ])->statePath('videoData');
    }

    public function saveVideo(): void
    {
        $this->saveSection('hero', $this->videoForm->getState(), 'hero-media');
    }

    public function aboutForm(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('hook')->label('Judul Bagian')->required()->maxLength(120),
            RichEditor::make('description')
                ->label('Deskripsi')
                ->required()
                ->maxLength(20000)
                ->toolbarButtons(['bold', 'italic', 'strike', 'link', 'bulletList', 'orderedList', 'undo', 'redo']),
        ])->statePath('aboutData');
    }

    public function saveAbout(): void
    {
        $this->saveSection('about', $this->aboutForm->getState(), 'about');
    }

    public function whyForm(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('hook')->label('Judul Bagian')->required()->maxLength(120),
            Textarea::make('description')->label('Deskripsi')->rows(3)->maxLength(400),
        ])->statePath('whyData');
    }

    public function highlightsForm(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('ids')->hiddenLabel()->multiple()->searchable()->reorderable()
                ->required(fn (): bool => CertificationScheme::query()->where('is_active', true)->whereNotNull('slug')->exists())
                ->options(fn (): array => CertificationScheme::query()->where('is_active', true)->whereNotNull('slug')->orderBy('name')->pluck('name', 'id')->all())
                ->minItems(1)->maxItems(6),
        ])->statePath('highlightsData');
    }

    public function reviewsForm(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('hook')->label('Judul Bagian')->required()->maxLength(120),
            Textarea::make('description')->label('Deskripsi')->rows(2)->maxLength(300),
        ])->statePath('reviewsData');
    }

    public function editFeatureAction(): Action
    {
        return Action::make('editFeature')->label('Edit')->modalHeading('Poin Mengapa Kami')
            ->modalSubmitActionLabel('Simpan')
            ->color('success')
            ->fillForm(fn (array $arguments): array => $this->whyData['features'][$arguments['index'] ?? -1] ?? ['visible' => true, 'icon' => 'award', 'href' => '/tentang-kami#lisensi'])
            ->schema([
                TextInput::make('title')->label('Judul')->required()->maxLength(120),
                Textarea::make('caption')->label('Caption')->rows(3)->maxLength(300),
                Select::make('icon')->label('Simbol (Glyph)')->options(GlyphLibrary::options())
                    ->searchable()
                    ->live()
                    ->prefixIcon(fn (?string $state): Heroicon => GlyphLibrary::heroicon($state, 'award'))
                    ->required(),
                Select::make('href')->label('Tujuan Klik')->options(self::FEATURE_DESTINATIONS)->default('/tentang-kami#lisensi')->required(),
                Toggle::make('visible')->label('Tampilkan')->default(true),
            ])->action(function (array $data, array $arguments): void {
                $features = $this->freshFeatures();
                if (isset($arguments['index'])) {
                    $index = (int) $arguments['index'];
                    abort_unless(isset($features[$index]), 404);
                    $features[$index] = [...$features[$index], ...$data];
                } else {
                    $features[] = [...$data, 'href' => $data['href'] ?? '/tentang-kami#lisensi'];
                }
                $this->persistFeatures($features);
            });
    }

    public function removeItemAction(): Action
    {
        return Action::make('removeItem')->label('Hapus')->color('danger')
            ->modalHeading('Hapus poin dari daftar?')
            ->modalDescription('Poin akan langsung dihapus dari halaman Landing Page.')
            ->modalIcon('heroicon-o-trash')
            ->modalIconColor('danger')
            ->modalSubmitActionLabel('Hapus')
            ->modalCancelActionLabel('Batal')
            ->requiresConfirmation()
            ->action(function (array $arguments): void {
                $features = $this->freshFeatures();
                abort_unless(isset($features[(int) ($arguments['index'] ?? -1)]), 404);
                unset($features[(int) $arguments['index']]);
                $this->persistFeatures($features);
            });
    }

    public function moveItem(int $index, int $direction): void
    {
        abort_unless(in_array($direction, [-1, 1], true), 422);
        $features = $this->freshFeatures();
        $target = $index + $direction;
        if (isset($features[$index], $features[$target])) {
            [$features[$index], $features[$target]] = [$features[$target], $features[$index]];
            $this->persistFeatures($features);
        }
    }

    public function editReviewAction(): Action
    {
        return Action::make('editReview')->label('Edit')->modalHeading('Ulasan Peserta')
            ->modalSubmitActionLabel('Simpan')
            ->color('success')
            ->fillForm(fn (array $arguments): array => $this->reviewsData['items'][$arguments['index'] ?? -1] ?? ['visible' => true])
            ->schema([
                Grid::make(2)->schema([
                    TextInput::make('name')->label('Nama')->required()->maxLength(120),
                    TextInput::make('occupation')->label('Jabatan atau asal')->required()->maxLength(160),
                ]),
                Textarea::make('quote')->label('Ulasan')->required()->rows(4)->maxLength(600),
                FileUpload::make('photo_path')->label('Foto')->disk('public')->visibility('public')->directory('landing/reviews')->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(5120)->openable()->helperText('JPEG, PNG, atau WebP, maks. 5 MB (disarankan 400×400 px, 1:1).'),
                Toggle::make('visible')->label('Tampilkan')->default(true),
            ])->action(function (array $data, array $arguments): void {
                $items = $this->freshReviews();
                if (isset($arguments['index'])) {
                    $index = (int) $arguments['index'];
                    abort_unless(isset($items[$index]), 404);
                    $items[$index] = [...$items[$index], ...$data];
                } else {
                    $items[] = $data;
                }
                $this->persistReviews($items);
            });
    }

    public function removeReviewAction(): Action
    {
        return Action::make('removeReview')->label('Hapus')->color('danger')
            ->modalHeading('Hapus ulasan dari daftar?')
            ->modalDescription('Ulasan akan langsung hilang dari halaman Landing Page.')
            ->modalIcon('heroicon-o-trash')
            ->modalIconColor('danger')
            ->modalSubmitActionLabel('Hapus')
            ->modalCancelActionLabel('Batal')
            ->requiresConfirmation()
            ->action(function (array $arguments): void {
                $items = $this->freshReviews();
                abort_unless(isset($items[(int) ($arguments['index'] ?? -1)]), 404);
                unset($items[(int) $arguments['index']]);
                $this->persistReviews($items);
            });
    }

    public function moveReview(int $index, int $direction): void
    {
        abort_unless(in_array($direction, [-1, 1], true), 422);
        $items = $this->freshReviews();
        $target = $index + $direction;
        if (isset($items[$index], $items[$target])) {
            [$items[$index], $items[$target]] = [$items[$target], $items[$index]];
            $this->persistReviews($items);
        }
    }

    public function saveHero(): void
    {
        $this->saveSection('hero', $this->heroForm->getState(), 'hero');
    }

    public function saveWhyHeading(): void
    {
        $data = $this->whyForm->getState();
        $this->saveSection('why_us', ['hook' => $data['hook'], 'description' => $data['description'] ?? null], 'why-heading');
    }

    public function saveWhy(): void
    {
        $data = $this->whyForm->getState();
        $features = $this->validateFeatures($this->whyData['features'] ?? []);
        $this->saveSection('why_us', [...$data, 'features' => $features], 'why-heading');
        $this->dispatch('editor-section-saved', section: 'features');
    }

    public function saveReviewHeading(): void
    {
        $data = $this->reviewsForm->getState();
        $this->saveSection('reviews', ['hook' => $data['hook'], 'description' => $data['description'] ?? null], 'reviews-heading');
    }

    public function saveReviews(): void
    {
        $data = $this->reviewsForm->getState();
        $items = $this->validateReviews($this->reviewsData['items'] ?? []);
        $this->saveSection('reviews', [...$data, 'items' => $items], 'reviews-heading');
        $this->dispatch('editor-section-saved', section: 'reviews');
    }

    public function saveHighlights(): void
    {
        $this->saveSection('highlighted_scheme_ids', array_map('strval', $this->highlightsForm->getState()['ids'] ?? []), 'highlights');
    }

    public function partnersForm(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('hook')->label('Judul Bagian')->required()->maxLength(120),
            Textarea::make('description')->label('Caption')->rows(3)->maxLength(400),
        ])->statePath('partnersData');
    }

    public function savePartners(): void
    {
        $this->saveSection('partners_section', $this->partnersForm->getState(), 'partners');
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function freshFeatures(): array
    {
        return array_values($this->landingPage()->landingContent()['why_us']['features']);
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function freshReviews(): array
    {
        return array_values($this->landingPage()->landingContent()['reviews']['items']);
    }

    /**
     * @param  list<array<string, mixed>>  $features
     * @return list<array<string, mixed>>
     */
    protected function validateFeatures(array $features): array
    {
        $validated = Validator::make(['features' => $features], [
            'features' => ['present', 'array', 'max:50'],
            'features.*' => ['array:title,caption,icon,visible,href'],
            'features.*.title' => ['required', 'string', 'max:120'],
            'features.*.caption' => ['nullable', 'string', 'max:300'],
            'features.*.icon' => ['required', Rule::in(GlyphLibrary::keys())],
            'features.*.href' => ['required', Rule::in(array_keys(self::FEATURE_DESTINATIONS))],
            'features.*.visible' => ['required', 'boolean'],
        ])->validate();

        return array_values($validated['features']);
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    protected function validateReviews(array $items): array
    {
        $validated = Validator::make(['items' => $items], [
            'items' => ['present', 'array', 'max:50'],
            'items.*' => ['array:name,occupation,quote,photo_path,visible'],
            'items.*.name' => ['required', 'string', 'max:120'],
            'items.*.occupation' => ['required', 'string', 'max:160'],
            'items.*.quote' => ['required', 'string', 'max:600'],
            'items.*.photo_path' => ['nullable', 'string'],
            'items.*.visible' => ['required', 'boolean'],
        ])->validate();

        return array_values($validated['items']);
    }

    /**
     * @param  list<array<string, mixed>>  $features
     */
    protected function persistFeatures(array $features): void
    {
        $features = $this->validateFeatures($features);
        $page = $this->landingPage();

        DB::transaction(function () use ($page, $features): void {
            $page = SitePage::query()->lockForUpdate()->findOrFail($page->id);
            $content = $page->landingContent();
            $old = $content['why_us']['features'] ?? [];
            $content['why_us']['features'] = $features;
            SitePage::withoutEvents(static fn () => $page->update(['content' => $content]));
            activity()->performedOn($page)->causedBy(auth()->user())->event('updated')->withProperties(['section' => 'why_us'])->withChanges(['old' => ['features' => $old], 'attributes' => ['features' => $features]])->log('Mengubah Mengapa Kami');
        });

        $this->whyData['features'] = $features;
        $this->dispatch('editor-section-saved', section: 'features');
        Notification::make()->success()->title('Daftar poin tersimpan dan langsung tampil di situs.')->send();
    }

    /**
     * @param  list<array<string, mixed>>  $items
     */
    protected function persistReviews(array $items): void
    {
        $items = $this->validateReviews($items);
        $page = $this->landingPage();

        DB::transaction(function () use ($page, $items): void {
            $page = SitePage::query()->lockForUpdate()->findOrFail($page->id);
            $content = $page->landingContent();
            $old = $content['reviews']['items'] ?? [];
            $content['reviews']['items'] = $items;
            SitePage::withoutEvents(static fn () => $page->update(['content' => $content]));
            activity()->performedOn($page)->causedBy(auth()->user())->event('updated')->withProperties(['section' => 'reviews'])->withChanges(['old' => ['items' => $old], 'attributes' => ['items' => $items]])->log('Mengubah Review');
        });

        $this->reviewsData['items'] = $items;
        $this->dispatch('editor-section-saved', section: 'reviews');
        Notification::make()->success()->title('Daftar ulasan tersimpan dan langsung tampil di situs.')->send();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function saveSection(string $section, array $data, string $editorSection): void
    {
        abort_unless(auth()->user()?->canAccessPanel(Filament::getPanel('admin')), 403);
        $page = $this->landingPage();
        $label = [
            'hero' => 'Hero',
            'about' => 'Tentang',
            'why_us' => 'Mengapa Kami',
            'highlighted_scheme_ids' => 'Skema Highlight',
            'reviews' => 'Review',
            'partners_section' => 'Mitra',
            'social_links' => 'Media Sosial',
        ][$section];

        // Baca ulang setelah lock agar penyimpanan satu bagian tidak menimpa bagian lain.
        DB::transaction(function () use ($page, $section, $data, $label): void {
            $page = SitePage::query()->lockForUpdate()->findOrFail($page->id);
            $content = $page->landingContent();
            $old = $content[$section] ?? null;
            $content[$section] = $section === 'highlighted_scheme_ids'
                ? $data
                : array_replace(is_array($content[$section] ?? null) ? $content[$section] : [], $data);
            SitePage::withoutEvents(static fn () => $page->update(['content' => $content]));
            activity()->performedOn($page)->causedBy(auth()->user())->event('updated')->withProperties(['section' => $section])->withChanges(['old' => [$section => $old], 'attributes' => [$section => $data]])->log('Mengubah '.$label);
        });

        $this->dispatch('editor-section-saved', section: $editorSection);
        Notification::make()->success()->title('Perubahan tersimpan dan langsung tampil di situs.')->send();
    }

    protected function landingPage(): SitePage
    {
        return SitePage::query()->firstOrCreate(['kind' => 'landing'], [
            'title' => 'Landing Page',
            'content' => SitePage::defaultContent(),
        ]);
    }

    public function videoUrl(): ?string
    {
        $path = $this->landingPage()->landingContent()['hero']['video_path'];

        return filled($path) ? Storage::disk('public')->url($path) : route('media.profile-video');
    }

    public function posterUrl(): ?string
    {
        $path = $this->landingPage()->landingContent()['hero']['poster_path'];

        return filled($path) ? Storage::disk('public')->url($path) : null;
    }
}
