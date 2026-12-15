<?php

namespace Tests\Unit;

use App\Support\DirectoryCatalog;
use App\Support\InformationCopy;
use PHPUnit\Framework\TestCase;

class DirectoryAndInformationTest extends TestCase
{
    public function test_information_copy_normalizes_and_replaces_placeholders_literally(): void
    {
        $content = InformationCopy::normalize([
            'hero' => ['title' => 'Baru', 'description' => ''],
            'flow' => ['hint' => null],
        ]);

        $this->assertSame('Baru', $content['hero']['title']);
        $this->assertSame('', $content['hero']['description']);
        $this->assertSame('Geser alur untuk menjelajah. Pilih aktivitas untuk membaca detail.', $content['flow']['hint']);
        $this->assertSame('Nama TUK', $content['tuk']['name']);
        $this->assertSame('Jenis TUK', $content['tuk']['kind']);

        $this->assertSame(
            '$& <b>: 1–3 / 8 {unknown}',
            InformationCopy::text('{title}: {start}–{end} / {total} {unknown}', [
                'title' => '$& <b>',
                'start' => 1,
                'end' => 3,
                'total' => 8,
            ])
        );
    }

    public function test_directory_catalog_filters_sorts_paginates_and_validates_coordinates(): void
    {
        $tuks = [
            ['id' => '1', 'name' => 'TUK 10', 'kind' => 'Mandiri', 'province' => 'Banten', 'city' => 'Serang', 'address' => 'Jl. A', 'latitude' => -6.12, 'longitude' => 106.15, 'maps_url' => 'https://maps.google.com/?q=Serang'],
            ['id' => '2', 'name' => 'TUK 2', 'kind' => 'Sewaktu', 'province' => 'Jawa Timur', 'city' => 'Surabaya', 'address' => 'Jl. B', 'latitude' => -7.25, 'longitude' => 112.75, 'maps_url' => 'javascript:alert(1)'],
            ['id' => '3', 'name' => 'TUK Tanpa Peta', 'kind' => 'Mandiri', 'province' => 'Banten', 'city' => 'Tangerang', 'address' => 'Jl. C', 'latitude' => 95.0, 'longitude' => 106.5, 'maps_url' => null],
        ];

        $this->assertTrue(DirectoryCatalog::hasCoordinates($tuks[0]));
        $this->assertFalse(DirectoryCatalog::hasCoordinates($tuks[2]));
        $this->assertFalse(DirectoryCatalog::hasCoordinates(['latitude' => NAN, 'longitude' => 106.0]));

        $entries = array_map(static fn (array $tuk): array => DirectoryCatalog::tukEntry($tuk), $tuks);
        $this->assertSame('https://maps.google.com/?q=Serang', $entries[0]['maps_href']);
        $this->assertSame('', $entries[1]['maps_href']);
        $this->assertArrayNotHasKey('city', $entries[0]);
        $this->assertArrayNotHasKey('province', $entries[0]);
        $this->assertSame('Mandiri', $entries[0]['kind']);

        $this->assertSame(['Mandiri', 'Sewaktu'], DirectoryCatalog::filterValues($entries, 'kind'));

        $mandiri = DirectoryCatalog::select($entries, [
            'query' => '',
            'filterKey' => 'kind',
            'filter' => 'Mandiri',
            'sortKey' => 'name',
            'direction' => 'asc',
            'page' => 1,
            'pageSize' => 5,
        ]);
        $this->assertSame(2, $mandiri['total']);
        $this->assertSame(['1', '3'], array_column($mandiri['rows'], 'id'));

        $selected = DirectoryCatalog::select($entries, [
            'selectedIds' => ['2'],
            'query' => '',
            'filterKey' => 'kind',
            'filter' => '',
            'sortKey' => 'name',
            'direction' => 'asc',
            'page' => 1,
            'pageSize' => 5,
        ]);
        $this->assertSame(['2'], array_column($selected['rows'], 'id'));
    }
}
