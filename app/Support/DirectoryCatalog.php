<?php

namespace App\Support;

use Collator;

class DirectoryCatalog
{
    /**
     * @param  array<string, mixed>  $tuk
     * @return array<string, string|int|float|null>
     */
    public static function tukEntry(array $tuk): array
    {
        $hasCoordinates = self::hasCoordinates($tuk);

        return [
            'id' => (string) ($tuk['id'] ?? ''),
            'name' => (string) ($tuk['name'] ?? ''),
            'code' => (string) ($tuk['code'] ?? ''),
            'kind' => (string) ($tuk['kind'] ?? ''),
            'address' => (string) ($tuk['address'] ?? ''),
            'latitude' => $hasCoordinates ? $tuk['latitude'] : null,
            'longitude' => $hasCoordinates ? $tuk['longitude'] : null,
            'maps_url' => (string) ($tuk['maps_url'] ?? ''),
            'maps_href' => SchemeCatalog::registrationHref(is_string($tuk['maps_url'] ?? null) ? $tuk['maps_url'] : null) ?? '',
            'url' => (string) ($tuk['url'] ?? ''),
            'logo_url' => (string) ($tuk['logo_url'] ?? ''),
        ];
    }

    /**
     * @param  array<string, mixed>  $tuk
     */
    public static function hasCoordinates(array $tuk): bool
    {
        $lat = $tuk['latitude'] ?? null;
        $lng = $tuk['longitude'] ?? null;

        return (is_int($lat) || is_float($lat)) && is_finite((float) $lat) && abs((float) $lat) <= 90.0
            && (is_int($lng) || is_float($lng)) && is_finite((float) $lng) && abs((float) $lng) <= 180.0;
    }

    /**
     * @param  array<int, array<string, mixed>>  $entries
     * @return array<int, string>
     */
    public static function filterValues(array $entries, string $filterKey): array
    {
        $values = [];
        foreach ($entries as $entry) {
            $value = trim((string) ($entry[$filterKey] ?? ''));
            if ($value !== '') {
                $values[$value] = true;
            }
        }

        $result = array_keys($values);
        usort($result, static fn (string $a, string $b): int => self::compareStrings($a, $b));

        return $result;
    }

    /**
     * @param  array<int, array<string, mixed>>  $entries
     * @param  array<string, mixed>  $options
     * @return array{rows: array<int, array<string, mixed>>, total: int, pageCount: int, page: int, start: int, end: int}
     */
    public static function select(array $entries, array $options): array
    {
        $query = mb_strtolower(trim((string) ($options['query'] ?? '')), 'UTF-8');
        $filterKey = (string) ($options['filterKey'] ?? '');
        $filter = (string) ($options['filter'] ?? '');
        $sortKey = (string) ($options['sortKey'] ?? 'name');
        $direction = ($options['direction'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
        $selectedIds = is_array($options['selectedIds'] ?? null)
            ? array_flip(array_map('strval', $options['selectedIds']))
            : null;

        $filtered = array_values(array_filter($entries, static function (array $entry) use ($selectedIds, $filter, $filterKey, $query): bool {
            if ($selectedIds !== null && ! isset($selectedIds[(string) ($entry['id'] ?? '')])) {
                return false;
            }
            if ($filter !== '' && (string) ($entry[$filterKey] ?? '') !== $filter) {
                return false;
            }
            if ($query === '') {
                return true;
            }

            foreach ($entry as $key => $value) {
                if ($key === 'id' || ! is_string($value)) {
                    continue;
                }
                if (str_contains(mb_strtolower($value, 'UTF-8'), $query)) {
                    return true;
                }
            }

            return false;
        }));

        usort($filtered, static function (array $a, array $b) use ($sortKey, $direction): int {
            $factor = $direction === 'asc' ? 1 : -1;

            return self::compareStrings((string) ($a[$sortKey] ?? ''), (string) ($b[$sortKey] ?? '')) * $factor;
        });

        $pageSize = max(1, (int) floor((float) ($options['pageSize'] ?? 5)));
        $total = count($filtered);
        $pageCount = (int) ceil($total / $pageSize);
        $page = max(1, min((int) ($options['page'] ?? 1), $pageCount ?: 1));
        $offset = ($page - 1) * $pageSize;

        return [
            'rows' => array_slice($filtered, $offset, $pageSize),
            'total' => $total,
            'pageCount' => $pageCount,
            'page' => $page,
            'start' => $total > 0 ? $offset + 1 : 0,
            'end' => min($offset + $pageSize, $total),
        ];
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
