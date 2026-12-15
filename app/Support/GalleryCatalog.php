<?php

namespace App\Support;

use Collator;
use DateTimeImmutable;
use DateTimeZone;
use IntlDateFormatter;

class GalleryCatalog
{
    public const array SORTS = [
        'newest' => 'Terbaru dahulu',
        'oldest' => 'Terlama dahulu',
        'title-asc' => 'Judul A–Z',
        'title-desc' => 'Judul Z–A',
    ];

    /**
     * @return array{type: string, year: ?int, query: string, sort: string, page: int}
     */
    public static function defaultState(): array
    {
        return [
            'type' => 'photo',
            'year' => null,
            'query' => '',
            'sort' => 'newest',
            'page' => 1,
        ];
    }

    /**
     * @return array{type: string, year: ?int, query: string, sort: string, page: int}
     */
    public static function readStateFromQueryString(string $queryString): array
    {
        $single = [];

        foreach (explode('&', ltrim($queryString, '?')) as $pair) {
            if ($pair === '') {
                continue;
            }
            [$rawKey, $rawVal] = array_pad(explode('=', $pair, 2), 2, '');
            $single[urldecode($rawKey)] = urldecode($rawVal);
        }

        return self::normalizeState([
            'type' => $single['jenis'] ?? 'photo',
            'year' => $single['tahun'] ?? null,
            'query' => $single['q'] ?? '',
            'sort' => $single['urutan'] ?? 'newest',
            'page' => $single['halaman'] ?? 1,
        ]);
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array{type: string, year: ?int, query: string, sort: string, page: int}
     */
    public static function normalizeState(array $raw): array
    {
        $rawType = (string) ($raw['type'] ?? 'photo');
        $type = $rawType === 'video' ? 'video' : 'photo';

        $year = null;
        $rawYear = $raw['year'] ?? null;
        if (is_int($rawYear)) {
            if ($rawYear >= 1900 && $rawYear <= 2100) {
                $year = $rawYear;
            }
        } elseif (is_string($rawYear) && preg_match('/^\d{4}$/', $rawYear) === 1) {
            $parsedYear = (int) $rawYear;
            if ($parsedYear >= 1900 && $parsedYear <= 2100) {
                $year = $parsedYear;
            }
        }

        $query = is_string($raw['query'] ?? null) ? $raw['query'] : '';

        $rawSort = (string) ($raw['sort'] ?? 'newest');
        $sort = array_key_exists($rawSort, self::SORTS) ? $rawSort : 'newest';

        $page = 1;
        $rawPage = $raw['page'] ?? 1;
        if (is_int($rawPage)) {
            $page = $rawPage > 0 ? $rawPage : 1;
        } elseif (is_string($rawPage) && preg_match('/^[1-9]\d*$/', $rawPage) === 1) {
            $page = (int) $rawPage;
        }

        return [
            'type' => $type,
            'year' => $year,
            'query' => $query,
            'sort' => $sort,
            'page' => $page,
        ];
    }

    /**
     * @param  array{type: string, year: ?int, query: string, sort: string, page: int}  $state
     */
    public static function href(array $state): string
    {
        $normalized = self::normalizeState($state);
        $params = [
            'jenis' => $normalized['type'] === 'video' ? 'video' : 'foto',
        ];

        if ($normalized['year'] !== null) {
            $params['tahun'] = (string) $normalized['year'];
        }
        if ($normalized['query'] !== '') {
            $params['q'] = $normalized['query'];
        }
        if ($normalized['sort'] !== 'newest') {
            $params['urutan'] = $normalized['sort'];
        }
        if ($normalized['page'] > 1) {
            $params['halaman'] = (string) $normalized['page'];
        }

        return '/galeri?'.http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * @param  array<int, array<string, mixed>>  $activities
     * @return array<int, array{activity: array<string, mixed>, media: array<string, mixed>}>
     */
    public static function yearMedia(array $activities, int $year, string $type): array
    {
        $matching = array_values(array_filter(
            $activities,
            static fn (array $activity): bool => (int) ($activity['year'] ?? 0) === $year
        ));

        usort($matching, static function (array $a, array $b): int {
            $dateCompare = strcmp((string) ($b['date'] ?? ''), (string) ($a['date'] ?? ''));

            return $dateCompare !== 0
                ? $dateCompare
                : self::compareStrings((string) ($a['title'] ?? ''), (string) ($b['title'] ?? ''));
        });

        $items = [];
        foreach ($matching as $activity) {
            foreach ($activity['media'] ?? [] as $media) {
                if (($media['type'] ?? '') === $type && ! empty($media['src'])) {
                    $items[] = [
                        'activity' => $activity,
                        'media' => $media,
                    ];
                }
            }
        }

        return $items;
    }

    /**
     * @param  array<int, array<string, mixed>>  $activities
     * @param  array{type: string, year: ?int, query: string, sort: string, page: int}  $state
     * @return array{items: array<int, array<string, mixed>>, total: int, pageCount: int, page: int}
     */
    public static function select(array $activities, array $state, int $pageSize = 8): array
    {
        $normalized = self::normalizeState($state);
        $query = mb_strtolower(trim($normalized['query']), 'UTF-8');
        $type = $normalized['type'];

        $available = array_values(array_filter($activities, static function (array $activity) use ($type): bool {
            foreach ($activity['media'] ?? [] as $media) {
                if (($media['type'] ?? '') === $type && ! empty($media['src'])) {
                    return true;
                }
            }

            return false;
        }));

        $items = [];

        if ($normalized['year'] === null) {
            $years = array_values(array_unique(array_map(
                static fn (array $activity): int => (int) ($activity['year'] ?? 0),
                $available
            )));
            rsort($years);

            foreach ($years as $year) {
                if ($query !== '' && ! str_contains((string) $year, $query)) {
                    continue;
                }
                $media = self::yearMedia($available, $year, $type);
                if ($media === []) {
                    continue;
                }
                $items[] = [
                    'id' => "year-{$year}",
                    'title' => (string) $year,
                    'year' => $year,
                    'cover' => $media[0]['media'],
                    'count' => count($media),
                    'activity' => null,
                ];
            }
        } else {
            $yearTarget = $normalized['year'];
            $matching = array_values(array_filter($available, static function (array $activity) use ($yearTarget, $query): bool {
                if ((int) ($activity['year'] ?? 0) !== $yearTarget) {
                    return false;
                }
                if ($query === '') {
                    return true;
                }
                $haystack = mb_strtolower(
                    trim((string) ($activity['title'] ?? '').' '.(string) ($activity['location'] ?? '')),
                    'UTF-8'
                );

                return str_contains($haystack, $query);
            }));

            usort($matching, static function (array $a, array $b) use ($normalized): int {
                $sort = $normalized['sort'];
                if (str_starts_with($sort, 'title')) {
                    return self::compareStrings((string) ($a['title'] ?? ''), (string) ($b['title'] ?? ''))
                        * ($sort === 'title-desc' ? -1 : 1);
                }

                $dateCompare = strcmp((string) ($a['date'] ?? ''), (string) ($b['date'] ?? ''))
                    * ($sort === 'oldest' ? 1 : -1);

                return $dateCompare !== 0
                    ? $dateCompare
                    : self::compareStrings((string) ($a['title'] ?? ''), (string) ($b['title'] ?? ''));
            });

            foreach ($matching as $activity) {
                $media = array_values(array_filter(
                    $activity['media'] ?? [],
                    static fn (array $item): bool => ($item['type'] ?? '') === $type && ! empty($item['src'])
                ));
                if ($media === []) {
                    continue;
                }
                $items[] = [
                    'id' => (string) $activity['id'],
                    'title' => (string) $activity['title'],
                    'year' => (int) $activity['year'],
                    'cover' => $media[0],
                    'count' => count($media),
                    'activity' => $activity,
                ];
            }
        }

        $total = count($items);
        $safePageSize = max(1, $pageSize);
        $pageCount = (int) ceil($total / $safePageSize);
        $page = max(1, min($normalized['page'], $pageCount ?: 1));
        $offset = ($page - 1) * $safePageSize;

        return [
            'items' => array_slice($items, $offset, $safePageSize),
            'total' => $total,
            'pageCount' => $pageCount,
            'page' => $page,
        ];
    }

    /**
     * @param  array<string, mixed>  $activity
     * @return array<int, array{activity: array<string, mixed>, media: array<string, mixed>}>
     */
    public static function viewerItemsForActivity(array $activity, string $type): array
    {
        $items = [];
        foreach ($activity['media'] ?? [] as $media) {
            if (($media['type'] ?? '') === $type && ! empty($media['src'])) {
                $items[] = [
                    'activity' => $activity,
                    'media' => $media,
                ];
            }
        }

        return $items;
    }

    public static function moveMediaIndex(int $index, int $change, int $count): int
    {
        if ($count <= 0) {
            return 0;
        }

        return max(0, min($count - 1, $index + $change));
    }

    public static function nextZoom(int $zoom, int $change): int
    {
        return max(100, min(300, $zoom + $change));
    }

    public static function formatDate(?string $date): string
    {
        if ($date === null || trim($date) === '') {
            return 'Tanggal belum tersedia';
        }

        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', trim($date), new DateTimeZone('UTC'));
        $errors = DateTimeImmutable::getLastErrors();

        if ($parsed === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            return 'Tanggal belum tersedia';
        }

        if (class_exists(IntlDateFormatter::class)) {
            $formatter = new IntlDateFormatter(
                'id_ID',
                IntlDateFormatter::LONG,
                IntlDateFormatter::NONE,
                'UTC',
                IntlDateFormatter::GREGORIAN
            );
            $formatted = $formatter->format($parsed);
            if ($formatted !== false) {
                return $formatted;
            }
        }

        return $parsed->format('j F Y');
    }

    private static function compareStrings(string $a, string $b): int
    {
        if (class_exists(Collator::class)) {
            $collator = new Collator('id_ID');
            $collator->setAttribute(Collator::NUMERIC_COLLATION, Collator::ON);
            $result = $collator->compare($a, $b);

            if ($result !== false) {
                return $result;
            }
        }

        return strnatcasecmp($a, $b);
    }
}
