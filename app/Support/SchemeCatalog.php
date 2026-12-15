<?php

namespace App\Support;

use App\Models\CertificationScheme;
use Collator;

class SchemeCatalog
{
    public const array METHOD_LABELS = [
        'luring' => 'Luring',
        'jarak-jauh' => 'Daring',
    ];

    public const array TYPE_LABELS = CertificationScheme::TYPE_OPTIONS;

    public const array SORTS = [
        'name-asc' => 'Nama A–Z',
        'name-desc' => 'Nama Z–A',
        'price-asc' => 'Harga terendah',
        'price-desc' => 'Harga tertinggi',
        'level-asc' => 'Level terendah',
        'level-desc' => 'Level tertinggi',
    ];

    /**
     * @return array{query: string, methods: array<int, string>, types: array<int, string>, minLevel: int, maxLevel: int, categories: array<int, string>, sort: string, page: int}
     */
    public static function defaultState(): array
    {
        return [
            'query' => '',
            'methods' => [],
            'types' => [],
            'minLevel' => 1,
            'maxLevel' => 9,
            'categories' => [],
            'sort' => 'name-asc',
            'page' => 1,
        ];
    }

    /**
     * Baca query string mentah (mendukung parameter berulang ?metode=a&metode=b maupun ?metode[]=a).
     *
     * @param  array<int, string>  $availableCategories
     * @return array{query: string, methods: array<int, string>, types: array<int, string>, minLevel: int, maxLevel: int, categories: array<int, string>, sort: string, page: int}
     */
    public static function readStateFromQueryString(string $queryString, array $availableCategories = []): array
    {
        $multi = [];
        $single = [];

        foreach (explode('&', ltrim($queryString, '?')) as $pair) {
            if ($pair === '') {
                continue;
            }
            [$rawKey, $rawVal] = array_pad(explode('=', $pair, 2), 2, '');
            $key = urldecode($rawKey);
            $val = urldecode($rawVal);
            $baseKey = str_ends_with($key, '[]') ? substr($key, 0, -2) : (preg_replace('/\[\d+\]$/', '', $key) ?? $key);

            $multi[$baseKey][] = $val;
            $single[$baseKey] = $val;
        }

        return self::normalizeState([
            'query' => $single['q'] ?? '',
            'methods' => $multi['metode'] ?? [],
            'types' => $multi['jenis'] ?? [],
            'minLevel' => $single['level_min'] ?? 1,
            'maxLevel' => $single['level_max'] ?? 9,
            'categories' => $multi['kategori'] ?? [],
            'sort' => $single['urutan'] ?? 'name-asc',
            'page' => $single['halaman'] ?? 1,
        ], $availableCategories);
    }

    /**
     * Normalisasi state filter skema (selaras dengan readSchemeState di schemes.ts).
     *
     * @param  array<string, mixed>  $raw
     * @param  array<int, string>  $availableCategories
     * @return array{query: string, methods: array<int, string>, types: array<int, string>, minLevel: int, maxLevel: int, categories: array<int, string>, sort: string, page: int}
     */
    public static function normalizeState(array $raw, array $availableCategories = []): array
    {
        $parseLevel = static function (mixed $value, int $fallback): int {
            $str = is_scalar($value) ? (string) $value : '';

            return preg_match('/^[1-9]$/', $str) ? (int) $str : $fallback;
        };

        $min = $parseLevel($raw['minLevel'] ?? 1, 1);
        $max = $parseLevel($raw['maxLevel'] ?? 9, 9);

        $methodsInput = is_array($raw['methods'] ?? null) ? $raw['methods'] : (is_string($raw['methods'] ?? null) ? [$raw['methods']] : []);
        $methods = array_values(array_unique(array_filter(
            $methodsInput,
            static fn (mixed $m): bool => is_string($m) && array_key_exists($m, self::METHOD_LABELS),
        )));

        $typesInput = is_array($raw['types'] ?? null) ? $raw['types'] : (is_string($raw['types'] ?? null) ? [$raw['types']] : []);
        $types = array_values(array_unique(array_filter(
            $typesInput,
            static fn (mixed $t): bool => is_string($t) && array_key_exists($t, self::TYPE_LABELS),
        )));

        $categoriesInput = is_array($raw['categories'] ?? null) ? $raw['categories'] : (is_string($raw['categories'] ?? null) ? [$raw['categories']] : []);
        $categories = array_values(array_unique(array_filter(
            $categoriesInput,
            static fn (mixed $c): bool => is_string($c) && in_array($c, $availableCategories, true),
        )));

        $sort = is_string($raw['sort'] ?? null) && array_key_exists($raw['sort'], self::SORTS) ? $raw['sort'] : 'name-asc';

        $rawPage = $raw['page'] ?? 1;
        $page = is_int($rawPage) || (is_string($rawPage) && preg_match('/^[1-9]\d*$/', $rawPage))
            ? max(1, (int) $rawPage)
            : 1;

        return [
            'query' => is_string($raw['query'] ?? null) ? $raw['query'] : '',
            'methods' => $methods,
            'types' => $types,
            'minLevel' => min($min, $max),
            'maxLevel' => max($min, $max),
            'categories' => $categories,
            'sort' => $sort,
            'page' => $page,
        ];
    }

    /**
     * Bangun URL katalog atau detail dengan query filter aktif.
     *
     * @param  array{query: string, methods: array<int, string>, types?: array<int, string>, minLevel: int, maxLevel: int, categories: array<int, string>, sort: string, page: int}  $state
     */
    public static function href(array $state, ?string $slug = null): string
    {
        $parts = [];
        $append = static function (string $key, string $value) use (&$parts): void {
            $parts[] = rawurlencode($key).'='.rawurlencode($value);
        };

        if ($state['query'] !== '') {
            $append('q', $state['query']);
        }
        foreach ($state['methods'] as $method) {
            $append('metode', $method);
        }
        foreach ($state['types'] ?? [] as $type) {
            $append('jenis', $type);
        }
        if ($state['minLevel'] !== 1) {
            $append('level_min', (string) $state['minLevel']);
        }
        if ($state['maxLevel'] !== 9) {
            $append('level_max', (string) $state['maxLevel']);
        }
        foreach ($state['categories'] as $category) {
            $append('kategori', $category);
        }
        if ($state['sort'] !== 'name-asc') {
            $append('urutan', $state['sort']);
        }
        if ($state['page'] > 1) {
            $append('halaman', (string) $state['page']);
        }

        $base = '/skema-sertifikasi'.($slug !== null && $slug !== '' ? '/'.rawurlencode($slug) : '');

        return $parts !== [] ? $base.'?'.implode('&', $parts) : $base;
    }

    /**
     * Filter, urutkan, dan paginasi daftar skema (selaras selectSchemes di schemes.ts).
     *
     * @param  array<int, array<string, mixed>>  $schemes
     * @param  array{query: string, methods: array<int, string>, types?: array<int, string>, minLevel: int, maxLevel: int, categories: array<int, string>, sort: string, page: int}  $state
     * @return array{items: array<int, array<string, mixed>>, total: int, pageCount: int, page: int, start: int, end: int}
     */
    public static function select(array $schemes, array $state, int $pageSize = 6): array
    {
        $query = mb_strtolower(trim($state['query']), 'UTF-8');

        $filtered = array_values(array_filter($schemes, static function (array $scheme) use ($query, $state): bool {
            if ($query !== '') {
                $haystack = mb_strtolower((string) ($scheme['name'] ?? ''), 'UTF-8');
                if (! str_contains($haystack, $query)) {
                    return false;
                }
            }

            if ($state['methods'] !== []) {
                $schemeMethods = $scheme['methods'] ?? [];
                if (array_intersect($state['methods'], $schemeMethods) === []) {
                    return false;
                }
            }

            if (($state['types'] ?? []) !== [] && ! in_array($scheme['type'] ?? '', $state['types'], true)) {
                return false;
            }

            if ($state['categories'] !== [] && ! in_array($scheme['category'] ?? '', $state['categories'], true)) {
                return false;
            }

            $level = (int) ($scheme['level'] ?? 0);
            if ($level > 0) {
                if ($level < $state['minLevel'] || $level > $state['maxLevel']) {
                    return false;
                }
            } elseif ($state['minLevel'] !== 1 || $state['maxLevel'] !== 9) {
                return false;
            }

            return true;
        }));

        $collator = class_exists(Collator::class) ? new Collator('id_ID') : null;
        $collator?->setAttribute(Collator::NUMERIC_COLLATION, Collator::ON);

        $compareText = static function (string $a, string $b) use ($collator): int {
            if ($collator !== null) {
                $res = $collator->compare($a, $b);
                if ($res !== false) {
                    return $res;
                }
            }

            return strnatcasecmp($a, $b);
        };

        $sort = $state['sort'];
        $direction = str_ends_with($sort, 'desc') ? -1 : 1;

        usort($filtered, static function (array $a, array $b) use ($sort, $direction, $compareText): int {
            $nameCmp = $compareText((string) ($a['name'] ?? ''), (string) ($b['name'] ?? ''));
            if ($nameCmp === 0) {
                $nameCmp = strcmp((string) ($a['id'] ?? ''), (string) ($b['id'] ?? ''));
            }

            if (str_starts_with($sort, 'price')) {
                $pa = $a['price'] ?? null;
                $pb = $b['price'] ?? null;
                if ($pa === null || $pb === null) {
                    return $pa === $pb ? $nameCmp : ($pa === null ? 1 : -1);
                }

                $cmp = ($pa <=> $pb) * $direction;

                return $cmp !== 0 ? $cmp : $nameCmp;
            }

            if (str_starts_with($sort, 'level')) {
                $la = (int) ($a['level'] ?? 0);
                $lb = (int) ($b['level'] ?? 0);
                if ($la === 0 || $lb === 0) {
                    return $la === $lb ? $nameCmp : ($la === 0 ? 1 : -1);
                }

                $cmp = ($la <=> $lb) * $direction;

                return $cmp !== 0 ? $cmp : $nameCmp;
            }

            return $nameCmp * $direction;
        });

        $size = max(1, $pageSize);
        $total = count($filtered);
        $pageCount = (int) ceil($total / $size);
        $page = max(1, min($state['page'], $pageCount ?: 1));
        $offset = ($page - 1) * $size;

        return [
            'items' => array_slice($filtered, $offset, $size),
            'total' => $total,
            'pageCount' => $pageCount,
            'page' => $page,
            'start' => $total > 0 ? $offset + 1 : 0,
            'end' => min($offset + $size, $total),
        ];
    }

    /**
     * Daftar kategori unik terurut alfabet Indonesia.
     *
     * @param  array<int, array<string, mixed>>  $schemes
     * @return array<int, string>
     */
    public static function categories(array $schemes): array
    {
        $unique = array_values(array_unique(array_filter(
            array_map(static fn (array $s): string => (string) ($s['category'] ?? ''), $schemes),
            static fn (string $c): bool => $c !== '',
        )));

        $collator = class_exists(Collator::class) ? new Collator('id_ID') : null;
        usort($unique, static fn (string $a, string $b): int => $collator ? (int) $collator->compare($a, $b) : strcasecmp($a, $b));

        return $unique;
    }

    public static function formatPrice(?int $price): string
    {
        if ($price === null) {
            return 'Hubungi kami untuk biaya';
        }

        return 'Rp '.number_format($price, 0, ',', '.');
    }

    public static function registrationHref(?string $url): ?string
    {
        if (! is_string($url) || trim($url) === '') {
            return null;
        }

        $parts = parse_url($url);
        if (! is_array($parts)) {
            return null;
        }

        $scheme = strtolower($parts['scheme'] ?? '');
        if ($scheme !== 'https' || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        return $url;
    }

    /**
     * @param  array<int, string>  $methods
     */
    public static function formatMethods(array $methods): string
    {
        $labels = [];
        foreach ($methods as $method) {
            if (isset(self::METHOD_LABELS[$method])) {
                $labels[] = self::METHOD_LABELS[$method];
            }
        }

        return implode(' & ', $labels);
    }
}
