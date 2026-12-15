<?php

namespace App\Support;

class PartnerCatalog
{
    /**
     * Normalisasi daftar mitra: trim nama, deduplikasi case-insensitive (id),
     * validasi URL/logo aman, dan fallback logo Jobhun.
     *
     * @param  array<int, array<string, mixed>>  $partners
     * @return array<int, array{name: string, url: ?string, logo_url: ?string}>
     */
    public static function normalize(array $partners): array
    {
        $unique = [];

        foreach ($partners as $partner) {
            $name = trim((string) ($partner['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $url = self::webUrl($partner['url'] ?? null);
            $logo = $partner['logo_url'] ?? null;
            $logoUrl = is_string($logo) && str_starts_with($logo, '/') && ! str_starts_with($logo, '//') && ! str_contains($logo, '\\')
                ? $logo
                : self::webUrl($logo);

            $key = mb_strtolower($name, 'UTF-8');

            if (isset($unique[$key])) {
                $unique[$key]['logo_url'] ??= $logoUrl;
                $unique[$key]['url'] ??= $url;
            } else {
                $unique[$key] = [
                    'name' => $name,
                    'url' => $url,
                    'logo_url' => $logoUrl ?? ($key === 'jobhun' ? '/figma/imgImage20.png' : null),
                ];
            }
        }

        return array_values($unique);
    }

    /**
     * @param  array<int, array{name: string, url: ?string, logo_url: ?string}>  $partners
     * @return array<int, array{name: string, url: ?string, logo_url: ?string}>
     */
    public static function search(array $partners, string $query): array
    {
        $needle = mb_strtolower(trim($query), 'UTF-8');
        if ($needle === '') {
            return array_values($partners);
        }

        return array_values(array_filter(
            $partners,
            static fn (array $partner): bool => str_contains(mb_strtolower($partner['name'], 'UTF-8'), $needle),
        ));
    }

    public static function webUrl(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $parts = parse_url($value);
        if (! is_array($parts)) {
            return null;
        }

        $scheme = strtolower($parts['scheme'] ?? '');
        if (! in_array($scheme, ['http', 'https'], true) || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        return $value;
    }
}
