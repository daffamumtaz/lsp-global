<?php

namespace Tests\Unit;

use App\Support\SchemeCatalog;
use PHPUnit\Framework\TestCase;

class SchemeCatalogTest extends TestCase
{
    /** @return array<int, array<string, mixed>> */
    private function sampleSchemes(): array
    {
        return [
            ['id' => 'a', 'slug' => 'alpha', 'name' => 'Alpha', 'category' => 'Software', 'type' => 'KKNI', 'level' => 2, 'methods' => ['luring', 'jarak-jauh'], 'price' => 1000000],
            ['id' => 'b', 'slug' => 'beta', 'name' => 'Beta', 'category' => 'Data', 'type' => 'Okupasi', 'level' => 5, 'methods' => ['luring'], 'price' => null],
            ['id' => 'c', 'slug' => 'gamma', 'name' => 'Gamma', 'category' => 'Data', 'type' => 'Klaster', 'level' => 3, 'methods' => ['jarak-jauh'], 'price' => 500000],
            ['id' => 'd', 'slug' => 'delta', 'name' => 'Delta', 'category' => 'Software', 'type' => 'Okupasi', 'level' => 3, 'methods' => ['luring'], 'price' => 500000],
        ];
    }

    public function test_url_state_round_trips_normalizes_reversed_levels_and_ignores_invalid_parameters(): void
    {
        $defaults = SchemeCatalog::defaultState();
        $state = [
            ...$defaults,
            'query' => 'Riset & TIK',
            'methods' => ['luring', 'jarak-jauh'],
            'types' => ['KKNI', 'Okupasi'],
            'categories' => ['Data', 'Software'],
            'minLevel' => 2,
            'maxLevel' => 5,
            'sort' => 'price-desc',
            'page' => 2,
        ];

        $href = SchemeCatalog::href($state);
        $rawQuery = parse_url($href, PHP_URL_QUERY) ?? '';

        $this->assertSame($state, SchemeCatalog::readStateFromQueryString($rawQuery, ['Data', 'Software']));
        $this->assertSame($defaults, SchemeCatalog::readStateFromQueryString('metode=invalid&jenis=invalid&level_min=99&halaman=1.5&urutan=bad'));

        $reversed = SchemeCatalog::readStateFromQueryString('level_min=5&level_max=2');
        $this->assertSame(2, $reversed['minLevel']);
        $this->assertSame(5, $reversed['maxLevel']);

        $this->assertSame('/skema-sertifikasi', SchemeCatalog::href($defaults));
        $this->assertSame(['Data'], SchemeCatalog::readStateFromQueryString('kategori=unknown&kategori=Data', ['Data', 'Software'])['categories']);
        $this->assertSame(['Okupasi'], SchemeCatalog::readStateFromQueryString('jenis=unknown&jenis=Okupasi')['types']);
    }

    public function test_categories_and_methods_use_or_within_groups_and_across_groups_with_inclusive_levels(): void
    {
        $defaults = SchemeCatalog::defaultState();
        $schemes = $this->sampleSchemes();

        $result = SchemeCatalog::select($schemes, [
            ...$defaults,
            'categories' => ['Data', 'Software'],
            'methods' => ['jarak-jauh'],
            'minLevel' => 2,
            'maxLevel' => 3,
        ]);

        $this->assertSame(['a', 'c'], array_column($result['items'], 'id'));
        $this->assertSame(['b', 'd', 'c'], array_column(SchemeCatalog::select($schemes, [...$defaults, 'types' => ['Okupasi', 'Klaster']])['items'], 'id'));
        $this->assertSame(['c'], array_column(SchemeCatalog::select($schemes, [...$defaults, 'types' => ['KKNI', 'Klaster'], 'categories' => ['Data']])['items'], 'id'));
        $this->assertSame(0, SchemeCatalog::select($schemes, [...$defaults, 'query' => ' DATA ', 'methods' => ['luring', 'jarak-jauh']])['total']);
        $this->assertSame(['a'], array_column(SchemeCatalog::select($schemes, [...$defaults, 'query' => ' alp ', 'methods' => ['luring', 'jarak-jauh']])['items'], 'id'));
        $this->assertSame(0, SchemeCatalog::select($schemes, [...$defaults, 'categories' => ['unknown']])['total']);
    }

    public function test_pagination_clamps_stale_pages_empty_ranges_are_zero_and_unknown_prices_sort_last(): void
    {
        $defaults = SchemeCatalog::defaultState();
        $schemes = $this->sampleSchemes();
        $before = $schemes;

        $this->assertSame(['d', 'c', 'a', 'b'], array_column(SchemeCatalog::select($schemes, [...$defaults, 'sort' => 'price-asc'])['items'], 'id'));
        $this->assertSame(['a', 'd', 'c', 'b'], array_column(SchemeCatalog::select($schemes, [...$defaults, 'sort' => 'price-desc'])['items'], 'id'));

        $page = SchemeCatalog::select($schemes, [...$defaults, 'page' => 99], 2);
        $this->assertSame(2, $page['page']);
        $this->assertSame(2, $page['pageCount']);
        $this->assertSame(3, $page['start']);
        $this->assertSame(4, $page['end']);

        $empty = SchemeCatalog::select($schemes, [...$defaults, 'query' => 'absent']);
        $this->assertSame(0, $empty['start']);
        $this->assertSame(0, $empty['end']);
        $this->assertSame(0, $empty['pageCount']);
        $this->assertSame($before, $schemes);
    }

    public function test_prices_and_registration_destinations_handle_missing_data_and_unsafe_urls(): void
    {
        $this->assertStringContainsString('1.000.000', SchemeCatalog::formatPrice(1000000));
        $this->assertSame('Hubungi kami untuk biaya', SchemeCatalog::formatPrice(null));
        $this->assertNull(SchemeCatalog::registrationHref('javascript:alert(1)'));
        $this->assertSame('https://example.test/daftar', SchemeCatalog::registrationHref('https://example.test/daftar'));
        $this->assertNull(SchemeCatalog::registrationHref(null));
        $this->assertSame('https://drive.google.com/file/d/abc/view', SchemeCatalog::registrationHref('https://drive.google.com/file/d/abc/view'));
        $this->assertNull(SchemeCatalog::registrationHref('https://user:secret@drive.google.com/file/d/abc/view'));
    }

    public function test_schemes_without_kkni_level_remain_discoverable_until_level_range_is_selected(): void
    {
        $defaults = SchemeCatalog::defaultState();
        $schemes = $this->sampleSchemes();
        $pending = [...$schemes[0], 'id' => 'pending', 'name' => 'Frontend Developer', 'level' => 0, 'category' => '', 'methods' => [], 'price' => null];
        $all = [...$schemes, $pending];

        $this->assertSame(5, SchemeCatalog::select($all, $defaults)['total']);
        $this->assertSame(['pending'], array_column(SchemeCatalog::select($all, [...$defaults, 'query' => 'Frontend'])['items'], 'id'));
        $this->assertSame(4, SchemeCatalog::select($all, [...$defaults, 'minLevel' => 2])['total']);
        $this->assertSame(4, SchemeCatalog::select($all, [...$defaults, 'maxLevel' => 5])['total']);

        $ascItems = SchemeCatalog::select($all, [...$defaults, 'sort' => 'level-asc'])['items'];
        $descItems = SchemeCatalog::select($all, [...$defaults, 'sort' => 'level-desc'])['items'];
        $this->assertSame('pending', $ascItems[count($ascItems) - 1]['id']);
        $this->assertSame('pending', $descItems[count($descItems) - 1]['id']);
    }
}
