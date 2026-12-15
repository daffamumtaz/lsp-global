<?php

namespace App\Livewire\Public;

use App\Services\ContentDirectoryService;
use App\Services\PublicSiteDataService;
use App\Support\GalleryCatalog;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

class GalleryBrowser extends Component
{
    #[Url(as: 'jenis', keep: true)]
    public string $typeParam = 'foto';

    #[Url(as: 'tahun')]
    public ?int $year = null;

    #[Url(as: 'q')]
    public string $query = '';

    #[Url(as: 'urutan')]
    public string $sort = 'newest';

    #[Url(as: 'halaman')]
    public int $page = 1;

    public function mount(): void
    {
        $rawQuery = (string) request()->server('QUERY_STRING', '');
        $state = GalleryCatalog::readStateFromQueryString($rawQuery);

        $this->typeParam = $state['type'] === 'video' ? 'video' : 'foto';
        $this->year = $state['year'];
        $this->query = $state['query'];
        $this->sort = $state['sort'];
        $this->page = $state['page'];
    }

    public function selectType(string $type): void
    {
        $this->typeParam = $type === 'video' ? 'video' : 'foto';
        $this->year = null;
        $this->query = '';
        $this->sort = 'newest';
        $this->page = 1;
        $this->dispatch('gallery-close-viewer');
    }

    public function openYear(int $year): void
    {
        $this->year = ($year >= 1900 && $year <= 2100) ? $year : null;
        $this->query = '';
        $this->sort = 'newest';
        $this->page = 1;
        $this->dispatch('gallery-close-viewer');
    }

    public function clearYear(): void
    {
        $this->year = null;
        $this->query = '';
        $this->sort = 'newest';
        $this->page = 1;
        $this->dispatch('gallery-close-viewer');
    }

    public function resetQuery(): void
    {
        $this->query = '';
        $this->page = 1;
        $this->dispatch('gallery-close-viewer');
    }

    public function goToPage(int $page): void
    {
        $this->page = max(1, $page);
        $this->dispatch('gallery-close-viewer');
        $this->dispatch('gallery-page-changed');
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['query', 'sort'], true)) {
            $this->page = 1;
            $this->dispatch('gallery-close-viewer');
        }
    }

    public function render(ContentDirectoryService $directoryService, PublicSiteDataService $siteData): View
    {
        $activities = $directoryService->directory(request()->getSchemeAndHttpHost())['data']['gallery'] ?? [];
        $sections = $siteData->landing()['sections'] ?? [];

        $state = GalleryCatalog::normalizeState([
            'type' => $this->typeParam === 'video' ? 'video' : 'photo',
            'year' => $this->year,
            'query' => $this->query,
            'sort' => $this->sort,
            'page' => $this->page,
        ]);

        $this->typeParam = $state['type'] === 'video' ? 'video' : 'foto';
        $this->year = $state['year'];
        $this->query = $state['query'];
        $this->sort = $state['sort'];
        $this->page = $state['page'];

        $result = GalleryCatalog::select($activities, $state);
        $this->page = $result['page'];

        return view('livewire.public.gallery-browser', [
            'state' => $state,
            'result' => $result,
            'mediaLabel' => $state['type'] === 'video' ? 'video' : 'foto',
            'heading' => $sections['gallery_albums'] ?? ['title' => 'Album {media} per tahun', 'subtitle' => ''],
            'yearHeading' => $sections['gallery_year'] ?? ['title' => 'Album {media} tahun {year}', 'subtitle' => ''],
        ]);
    }
}
