<?php

namespace App\Livewire\Public;

use App\Services\ContentDirectoryService;
use App\Support\SchemeCatalog;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

class SchemeBrowser extends Component
{
    #[Url(as: 'q')]
    public string $query = '';

    public string $searchInput = '';

    /** @var array<int, string> */
    #[Url(as: 'metode')]
    public array $methods = [];

    /** @var array<int, string> */
    #[Url(as: 'jenis')]
    public array $types = [];

    #[Url(as: 'level_min')]
    public int $minLevel = 1;

    #[Url(as: 'level_max')]
    public int $maxLevel = 9;

    /** @var array<int, string> */
    #[Url(as: 'kategori')]
    public array $categories = [];

    #[Url(as: 'urutan')]
    public string $sort = 'name-asc';

    #[Url(as: 'halaman')]
    public int $page = 1;

    #[Url(as: 'tampilan')]
    public string $viewMode = '';

    public function mount(ContentDirectoryService $directoryService): void
    {
        $schemes = $this->schemes($directoryService);
        $available = SchemeCatalog::categories($schemes);
        $rawQuery = (string) request()->server('QUERY_STRING', '');

        if ($rawQuery !== '') {
            $state = SchemeCatalog::readStateFromQueryString($rawQuery, $available);
            $this->query = $state['query'];
            $this->methods = $state['methods'];
            $this->types = $state['types'];
            $this->minLevel = $state['minLevel'];
            $this->maxLevel = $state['maxLevel'];
            $this->categories = $state['categories'];
            $this->sort = $state['sort'];
            $this->page = $state['page'];
        } else {
            $this->normalize($available);
        }

        $this->searchInput = $this->query;
    }

    public function search(): void
    {
        $this->query = trim($this->searchInput);
        $this->page = 1;
        $this->dispatch('scheme-results-updated');
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['methods', 'types', 'minLevel', 'maxLevel', 'categories', 'sort'], true)
            || str_starts_with($property, 'methods.')
            || str_starts_with($property, 'types.')
            || str_starts_with($property, 'categories.')) {
            $this->page = 1;
            if ($property === 'minLevel' || $property === 'maxLevel') {
                $min = max(1, min(9, $this->minLevel));
                $max = max(1, min(9, $this->maxLevel));
                $this->minLevel = min($min, $max);
                $this->maxLevel = max($min, $max);
            }
            $this->dispatch('scheme-results-updated');
        }
    }

    public function goToPage(int $page): void
    {
        $this->viewMode = '';
        $this->page = max(1, $page);
        $this->dispatch('scheme-results-updated');
    }

    public function showAll(): void
    {
        $this->viewMode = 'semua';
        $this->page = 1;
        $this->dispatch('scheme-results-updated');
    }

    public function resetFilters(): void
    {
        $this->query = '';
        $this->searchInput = '';
        $this->methods = [];
        $this->types = [];
        $this->minLevel = 1;
        $this->maxLevel = 9;
        $this->categories = [];
        $this->sort = 'name-asc';
        $this->page = 1;
        $this->viewMode = '';
        $this->dispatch('scheme-filters-reset');
        $this->dispatch('scheme-results-updated');
    }

    public function render(ContentDirectoryService $directoryService): View
    {
        $schemes = $this->schemes($directoryService);
        $availableCategories = SchemeCatalog::categories($schemes);
        $state = $this->normalize($availableCategories);
        $showAll = $this->viewMode === 'semua';

        $result = SchemeCatalog::select(
            $schemes,
            $showAll ? [...$state, 'page' => 1] : $state,
            $showAll ? max(1, count($schemes)) : 6,
        );

        $pageCount = (int) ceil($result['total'] / 6);

        $pageHref = static function (int|string $target, ?string $slug = null) use ($state): string {
            $href = SchemeCatalog::href([...$state, 'page' => $target === 'all' ? 1 : (int) $target], $slug);

            return $target === 'all' ? $href.(str_contains($href, '?') ? '&' : '?').'tampilan=semua' : $href;
        };

        $activeFilters = [
            ...($state['query'] !== '' ? ["Pencarian: {$state['query']}"] : []),
            ...array_map(static fn (string $m): string => SchemeCatalog::METHOD_LABELS[$m], $state['methods']),
            ...array_map(static fn (string $t): string => SchemeCatalog::TYPE_LABELS[$t], $state['types']),
            ...($state['minLevel'] !== 1 || $state['maxLevel'] !== 9 ? ["KKNI {$state['minLevel']}–{$state['maxLevel']}"] : []),
            ...$state['categories'],
        ];

        return view('livewire.public.scheme-browser', [
            'availableCategories' => $availableCategories,
            'state' => $state,
            'showAll' => $showAll,
            'result' => $result,
            'pageCount' => $pageCount,
            'pageHref' => $pageHref,
            'activeFilters' => $activeFilters,
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function schemes(ContentDirectoryService $directoryService): array
    {
        return $directoryService->directory(request()->getSchemeAndHttpHost())['data']['schemes'] ?? [];
    }

    /**
     * @param  array<int, string>  $availableCategories
     * @return array{query: string, methods: array<int, string>, types: array<int, string>, minLevel: int, maxLevel: int, categories: array<int, string>, sort: string, page: int}
     */
    private function normalize(array $availableCategories): array
    {
        $state = SchemeCatalog::normalizeState([
            'query' => $this->query,
            'methods' => $this->methods,
            'types' => $this->types,
            'minLevel' => $this->minLevel,
            'maxLevel' => $this->maxLevel,
            'categories' => $this->categories,
            'sort' => $this->sort,
            'page' => $this->page,
        ], $availableCategories);

        $this->query = $state['query'];
        $this->methods = $state['methods'];
        $this->types = $state['types'];
        $this->minLevel = $state['minLevel'];
        $this->maxLevel = $state['maxLevel'];
        $this->categories = $state['categories'];
        $this->sort = $state['sort'];
        $this->page = $state['page'];

        return $state;
    }
}
