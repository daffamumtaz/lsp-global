<?php

namespace Tests\Unit;

use App\Support\GalleryCatalog;
use PHPUnit\Framework\TestCase;

class GalleryCatalogTest extends TestCase
{
    /** @return array<string, mixed> */
    private function media(string $id, string $type = 'photo'): array
    {
        return [
            'id' => $id,
            'type' => $type,
            'src' => "/{$id}.jpg",
            'thumbnail' => "/{$id}.jpg",
            'alt' => $id,
            'width' => 1200,
            'height' => 800,
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function sampleActivities(): array
    {
        return [
            [
                'id' => 'a',
                'title' => 'Zeta',
                'year' => 2025,
                'date' => '2025-09-17',
                'location' => 'Jakarta',
                'description' => '',
                'media' => [$this->media('a1'), $this->media('a2')],
            ],
            [
                'id' => 'b',
                'title' => 'Alpha',
                'year' => 2025,
                'date' => '2025-02-01',
                'location' => 'Bandung',
                'description' => '',
                'media' => [$this->media('b1')],
            ],
            [
                'id' => 'c',
                'title' => 'Beta',
                'year' => 2024,
                'date' => '2024-03-01',
                'location' => 'Surabaya',
                'description' => '',
                'media' => [$this->media('c1')],
            ],
            [
                'id' => 'v',
                'title' => 'Video',
                'year' => 2023,
                'date' => null,
                'location' => '',
                'description' => '',
                'media' => [$this->media('v1', 'video')],
            ],
        ];
    }

    public function test_url_state_round_trips_and_rejects_invalid_kinds_years_sorting_and_page_numbers(): void
    {
        $defaults = GalleryCatalog::defaultState();
        $state = [
            ...$defaults,
            'type' => 'video',
            'year' => 2025,
            'query' => 'Riset & TIK',
            'sort' => 'title-desc',
            'page' => 2,
        ];

        $href = GalleryCatalog::href($state);
        $rawQuery = parse_url($href, PHP_URL_QUERY) ?? '';

        $this->assertSame($state, GalleryCatalog::readStateFromQueryString($rawQuery));
        $this->assertSame($defaults, GalleryCatalog::readStateFromQueryString('jenis=bad&tahun=x&urutan=bad&halaman=-2'));
        $this->assertSame(1, GalleryCatalog::readStateFromQueryString('halaman=1.5')['page']);
        $this->assertNull(GalleryCatalog::readStateFromQueryString('tahun=2025oops')['year']);
    }

    public function test_groups_photo_albums_by_year_and_searches_years_without_mixing_in_videos(): void
    {
        $defaults = GalleryCatalog::defaultState();
        $activities = $this->sampleActivities();

        $result = GalleryCatalog::select($activities, $defaults);
        $this->assertSame([2025, 2024], array_column($result['items'], 'year'));
        $this->assertSame(3, $result['items'][0]['count']);

        $searched = GalleryCatalog::select($activities, [...$defaults, 'query' => '2024']);
        $this->assertSame([2024], array_column($searched['items'], 'year'));
    }

    public function test_filters_activities_by_type_and_year_searches_location_and_sorts_by_title_or_date(): void
    {
        $defaults = GalleryCatalog::defaultState();
        $activities = $this->sampleActivities();

        $this->assertSame(['a', 'b'], array_column(GalleryCatalog::select($activities, [...$defaults, 'year' => 2025])['items'], 'id'));
        $this->assertSame(['b', 'a'], array_column(GalleryCatalog::select($activities, [...$defaults, 'year' => 2025, 'sort' => 'title-asc'])['items'], 'id'));
        $this->assertSame(['b'], array_column(GalleryCatalog::select($activities, [...$defaults, 'year' => 2025, 'query' => ' BANDUNG '])['items'], 'id'));
        $this->assertSame(0, GalleryCatalog::select($activities, [...$defaults, 'type' => 'video', 'year' => 2025])['total']);
    }

    public function test_paginates_using_actual_totals_clamps_stale_pages_and_keeps_source_arrays_unchanged(): void
    {
        $defaults = GalleryCatalog::defaultState();
        $activities = $this->sampleActivities();
        $before = $activities;

        $result = GalleryCatalog::select($activities, [...$defaults, 'year' => 2025, 'page' => 99], 1);
        $this->assertSame(2, $result['page']);
        $this->assertSame(2, $result['pageCount']);
        $this->assertSame('b', $result['items'][0]['id']);
        $this->assertSame(2, $result['total']);
        $this->assertSame($before, $activities);
    }

    public function test_year_media_groups_album_covers_and_clamps_navigation_and_zoom(): void
    {
        $activities = $this->sampleActivities();

        $this->assertSame(
            ['a1', 'a2', 'b1'],
            array_map(static fn (array $item): string => $item['media']['id'], GalleryCatalog::yearMedia($activities, 2025, 'photo'))
        );
        $this->assertSame([], GalleryCatalog::yearMedia($activities, 2024, 'video'));

        $this->assertSame(0, GalleryCatalog::moveMediaIndex(0, -1, 3));
        $this->assertSame(2, GalleryCatalog::moveMediaIndex(2, 1, 3));
        $this->assertSame(2, GalleryCatalog::moveMediaIndex(1, 1, 3));

        $this->assertSame(100, GalleryCatalog::nextZoom(100, -25));
        $this->assertSame(300, GalleryCatalog::nextZoom(300, 25));
        $this->assertSame(125, GalleryCatalog::nextZoom(100, 25));

        $this->assertSame('Tanggal belum tersedia', GalleryCatalog::formatDate(null));
        $this->assertSame('Tanggal belum tersedia', GalleryCatalog::formatDate('2025-99-99'));
        $this->assertStringContainsString('2025', GalleryCatalog::formatDate('2025-08-12'));
    }

    public function test_mixed_media_activity_has_separate_photo_and_video_cards_with_accurate_counts(): void
    {
        $defaults = GalleryCatalog::defaultState();
        $activities = $this->sampleActivities();
        $mixed = [[
            ...$activities[0],
            'media' => [
                $this->media('p1'),
                $this->media('p2'),
                $this->media('v1', 'video'),
                $this->media('v2', 'video'),
            ],
        ]];

        foreach (['photo', 'video'] as $type) {
            $cards = GalleryCatalog::select($mixed, [...$defaults, 'type' => $type, 'year' => 2025])['items'];
            $this->assertCount(1, $cards);
            $this->assertSame(2, $cards[0]['count']);
            $this->assertSame($type, $cards[0]['cover']['type']);
            $this->assertSame('Zeta', $cards[0]['activity']['title']);
        }
    }
}
