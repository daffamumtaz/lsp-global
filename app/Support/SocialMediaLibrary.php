<?php

namespace App\Support;

class SocialMediaLibrary
{
    /**
     * Daftar platform media sosial beserta glyph ikon bawaan.
     *
     * @return array<string, array{label: string, placeholder: string, width: int, height: int, path: string}>
     */
    public static function all(): array
    {
        return [
            'instagram' => [
                'label' => 'Instagram',
                'placeholder' => 'https://www.instagram.com/akun/',
                'width' => 448,
                'height' => 512,
                'path' => 'M224.3 141a115 115 0 1 0 -.6 230 115 115 0 1 0 .6-230zm-.6 40.4a74.6 74.6 0 1 1 .6 149.2 74.6 74.6 0 1 1 -.6-149.2zm93.4-45.1a26.8 26.8 0 1 1 53.6 0 26.8 26.8 0 1 1 -53.6 0zm129.7 27.2c-1.7-35.9-9.9-67.7-36.2-93.9-26.2-26.2-58-34.4-93.9-36.2-37-2.1-147.9-2.1-184.9 0-35.8 1.7-67.6 9.9-93.9 36.1s-34.4 58-36.2 93.9c-2.1 37-2.1 147.9 0 184.9 1.7 35.9 9.9 67.7 36.2 93.9s58 34.4 93.9 36.2c37 2.1 147.9 2.1 184.9 0 35.9-1.7 67.7-9.9 93.9-36.2 26.2-26.2 34.4-58 36.2-93.9 2.1-37 2.1-147.8 0-184.8zM399 388c-7.8 19.6-22.9 34.7-42.6 42.6-29.5 11.7-99.5 9-132.1 9s-102.7 2.6-132.1-9c-19.6-7.8-34.7-22.9-42.6-42.6-11.7-29.5-9-99.5-9-132.1s-2.6-102.7 9-132.1c7.8-19.6 22.9-34.7 42.6-42.6 29.5-11.7 99.5-9 132.1-9s102.7-2.6 132.1 9c19.6 7.8 34.7 22.9 42.6 42.6 11.7 29.5 9 99.5 9 132.1s2.7 102.7-9 132.1z',
            ],
            'facebook' => [
                'label' => 'Facebook',
                'placeholder' => 'https://www.facebook.com/halaman/',
                'width' => 320,
                'height' => 512,
                'path' => 'M80 299.3l0 212.7 116 0 0-212.7 86.5 0 18-97.8-104.5 0 0-34.6c0-51.7 20.3-71.5 72.7-71.5 16.3 0 29.4 .4 37 1.2l0-88.7C291.4 4 256.4 0 236.2 0 129.3 0 80 50.5 80 159.4l0 42.1-66 0 0 97.8 66 0z',
            ],
            'youtube' => [
                'label' => 'YouTube',
                'placeholder' => 'https://www.youtube.com/@kanal',
                'width' => 576,
                'height' => 512,
                'path' => 'M549.7 124.1C543.5 100.4 524.9 81.8 501.4 75.5 458.9 64 288.1 64 288.1 64S117.3 64 74.7 75.5C51.2 81.8 32.7 100.4 26.4 124.1 15 167 15 256.4 15 256.4s0 89.4 11.4 132.3c6.3 23.6 24.8 41.5 48.3 47.8 42.6 11.5 213.4 11.5 213.4 11.5s170.8 0 213.4-11.5c23.5-6.3 42-24.2 48.3-47.8 11.4-42.9 11.4-132.3 11.4-132.3s0-89.4-11.4-132.3zM232.2 337.6l0-162.4 142.7 81.2-142.7 81.2z',
            ],
            'x' => [
                'label' => 'X (Twitter)',
                'placeholder' => 'https://x.com/akun',
                'width' => 512,
                'height' => 512,
                'path' => 'M389.2 48h70.6L305.6 224.2 487 464H345L233.7 318.6 106.5 464H35.8L200.7 275.5 26.8 48H172.4L272.9 180.9 389.2 48zM364.4 421.8h39.1L151.1 88h-42L364.4 421.8z',
            ],
            'tiktok' => [
                'label' => 'TikTok',
                'placeholder' => 'https://www.tiktok.com/@akun',
                'width' => 448,
                'height' => 512,
                'path' => 'M448 209.9a210.1 210.1 0 0 1 -122.8-39.3l0 178.8A162.6 162.6 0 1 1 185 188.3l0 89.9a74.6 74.6 0 1 0 52.2 71.2l0-349.4 88 0a121.2 121.2 0 0 0 1.9 22.2 122.2 122.2 0 0 0 53.9 80.2 121.4 121.4 0 0 0 67 20.1l0 87.4z',
            ],
            'linkedin' => [
                'label' => 'LinkedIn',
                'placeholder' => 'https://www.linkedin.com/company/akun/',
                'width' => 448,
                'height' => 512,
                'path' => 'M100.3 448l-92.9 0 0-299.1 92.9 0 0 299.1zM53.8 108.1C24.1 108.1 0 83.5 0 53.8 0 39.5 5.7 25.9 15.8 15.8s23.8-15.8 38-15.8 27.9 5.7 38 15.8 15.8 23.8 15.8 38c0 29.7-24.1 54.3-53.8 54.3zM447.9 448l-92.7 0 0-145.6c0-34.7-.7-79.2-48.3-79.2-48.3 0-55.7 37.7-55.7 76.7l0 148.1-92.8 0 0-299.1 89.1 0 40.8 1.3 0c12.4-23.5 42.7-48.3 87.9-48.3 94 0 111.3 61.9 111.3 142.3l0 164.3-.1 0z',
            ],
            'threads' => [
                'label' => 'Threads',
                'placeholder' => 'https://www.threads.net/@akun',
                'width' => 448,
                'height' => 512,
                'path' => 'M331.5 235.7c2.2 .9 4.2 1.9 6.3 2.8 29.2 14.1 50.6 35.2 61.8 61.4 15.7 36.5 17.2 95.8-30.3 143.2-36.2 36.2-80.3 52.5-142.6 53l-.3 0c-70.2-.5-124.1-24.1-160.4-70.2-32.3-41-48.9-98.1-49.5-169.6l0-.5C17 184.3 33.6 127.2 65.9 86.2 102.2 40.1 156.2 16.5 226.4 16l.3 0c70.3 .5 124.9 24 162.3 69.9 18.4 22.7 32 50 40.6 81.7l-40.4 10.8c-7.1-25.8-17.8-47.8-32.2-65.4-29.2-35.8-73-54.2-130.5-54.6-57 .5-100.1 18.8-128.2 54.4-26.2 33.3-39.8 81.5-40.3 143.2 .5 61.7 14.1 109.9 40.3 143.3 28 35.6 71.2 53.9 128.2 54.4 51.4-.4 85.4-12.6 113.7-40.9 32.3-32.2 31.7-71.8 21.4-95.9-6.1-14.2-17.1-26-31.9-34.9-3.7 26.9-11.8 48.3-24.7 64.8-17.1 21.8-41.4 33.6-72.7 35.3-23.6 1.3-46.3-4.4-63.9-16-20.8-13.8-33-34.8-34.3-59.3-2.5-48.3 35.7-83 95.2-86.4 21.1-1.2 40.9-.3 59.2 2.8-2.4-14.8-7.3-26.6-14.6-35.2-10-11.7-25.6-17.7-46.2-17.8l-.7 0c-16.6 0-39 4.6-53.3 26.3l-34.4-23.6c19.2-29.1 50.3-45.1 87.8-45.1l.8 0c62.6 .4 99.9 39.5 103.7 107.7l-.2 .2zm-156 68.8c1.3 25.1 28.4 36.8 54.6 35.3 25.6-1.4 54.6-11.4 59.5-73.2-13.2-2.9-27.8-4.4-43.4-4.4-4.8 0-9.6 .1-14.4 .4-42.9 2.4-57.2 23.2-56.2 41.8l-.1 .1z',
            ],
            'whatsapp' => [
                'label' => 'WhatsApp',
                'placeholder' => 'https://wa.me/6281234567890',
                'width' => 448,
                'height' => 512,
                'path' => 'M380.9 97.1c-41.9-42-97.7-65.1-157-65.1-122.4 0-222 99.6-222 222 0 39.1 10.2 77.3 29.6 111L0 480 117.7 449.1c32.4 17.7 68.9 27 106.1 27l.1 0c122.3 0 224.1-99.6 224.1-222 0-59.3-25.2-115-67.1-157zm-157 341.6c-33.2 0-65.7-8.9-94-25.7l-6.7-4-69.8 18.3 18.6-68.1-4.4-7c-18.5-29.4-28.2-63.3-28.2-98.2 0-101.7 82.8-184.5 184.6-184.5 49.3 0 95.6 19.2 130.4 54.1s56.2 81.2 56.1 130.5c0 101.8-84.9 184.6-186.6 184.6zM325.1 300.5c-5.5-2.8-32.8-16.2-37.9-18-5.1-1.9-8.8-2.8-12.5 2.8s-14.3 18-17.6 21.8c-3.2 3.7-6.5 4.2-12 1.4-32.6-16.3-54-29.1-75.5-66-5.7-9.8 5.7-9.1 16.3-30.3 1.8-3.7 .9-6.9-.5-9.7s-12.5-30.1-17.1-41.2c-4.5-10.8-9.1-9.3-12.5-9.5-3.2-.2-6.9-.2-10.6-.2s-9.7 1.4-14.8 6.9c-5.1 5.6-19.4 19-19.4 46.3s19.9 53.7 22.6 57.4c2.8 3.7 39.1 59.7 94.8 83.8 35.2 15.2 49 16.5 66.6 13.9 10.7-1.6 32.8-13.4 37.4-26.4s4.6-24.1 3.2-26.4c-1.3-2.5-5-3.9-10.5-6.6z',
            ],
            'telegram' => [
                'label' => 'Telegram',
                'placeholder' => 'https://t.me/akun',
                'width' => 496,
                'height' => 512,
                'path' => 'M248 8C111 8 0 119 0 256S111 504 248 504 496 393 496 256 385 8 248 8zM363 176.7c-3.7 39.2-19.9 134.4-28.1 178.3-3.5 18.6-10.3 24.8-16.9 25.4-14.4 1.3-25.3-9.5-39.3-18.7-21.8-14.3-34.2-23.2-55.3-37.2-24.5-16.1-8.6-25 5.3-39.5 3.7-3.8 67.1-61.5 68.3-66.7 .2-.7 .3-3.1-1.2-4.4s-3.6-.8-5.1-.5q-3.3 .7-104.6 69.1-14.8 10.2-26.9 9.9c-8.9-.2-25.9-5-38.6-9.1-15.5-5-27.9-7.7-26.8-16.3q.8-6.7 18.5-13.7 108.4-47.2 144.6-62.3c68.9-28.6 83.2-33.6 92.5-33.8 2.1 0 6.6 .5 9.6 2.9a10.5 10.5 0 0 1 3.5 6.7A43.8 43.8 0 0 1 363 176.7z',
            ],
            'website' => [
                'label' => 'Website / Tautan',
                'placeholder' => 'https://example.com',
                'width' => 512,
                'height' => 512,
                'path' => 'M352 256c0 22.2-1.2 43.6-3.3 64l-185.3 0c-2.2-20.4-3.3-41.8-3.3-64s1.2-43.6 3.3-64l185.3 0c2.2 20.4 3.3 41.8 3.3 64zm28.8-64l123.1 0c5.3 20.5 8.1 41.9 8.1 64s-2.8 43.5-8.1 64l-123.1 0c2.1-20.6 3.2-42 3.2-64s-1.1-43.4-3.2-64zm112.6-32l-116.7 0c-10-63.9-29.8-117.4-55.3-151.6 78.3 20.7 142 77.5 171.9 151.6zm-149.1 0l-176.6 0c6.1-36.4 15.5-68.6 27-94.7 10.5-23.6 22.2-40.7 33.5-51.5C239.4 3.2 248.7 0 256 0s16.6 3.2 27.8 13.8c11.3 10.8 23 27.9 33.5 51.5 11.6 26 20.9 58.2 27 94.7zm-209 0L18.6 160C48.6 85.9 112.2 29.1 190.6 8.4 165.1 42.6 145.3 96.1 135.3 160zM8.1 192l123.1 0c-2.1 20.6-3.2 42-3.2 64s1.1 43.4 3.2 64L8.1 320C2.8 299.5 0 278.1 0 256s2.8-43.5 8.1-64zM194.7 446.6c-11.6-26-20.9-58.2-27-94.6l176.6 0c-6.1 36.4-15.5 68.6-27 94.6-10.5 23.6-22.2 40.7-33.5 51.5-11.2 10.7-20.5 13.9-27.8 13.9s-16.6-3.2-27.8-13.8c-11.3-10.8-23-27.9-33.5-51.5zM135.3 352c10 63.9 29.8 117.4 55.3 151.6-78.4-20.7-142-77.5-172-151.6l116.7 0zm358.1 0c-30 74.1-93.6 130.9-171.9 151.6 25.5-34.2 45.2-87.7 55.3-151.6l116.6 0z',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_map(static fn (array $item): string => $item['label'], self::all());
    }

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(self::all());
    }

    public static function label(?string $key): string
    {
        $items = self::all();
        $resolved = self::resolveKey($key);

        return $items[$resolved]['label'] ?? 'Media Sosial';
    }

    public static function resolveKey(?string $keyOrName): string
    {
        $normalized = strtolower(trim((string) $keyOrName));
        if ($normalized === 'twitter') {
            return 'x';
        }
        if (array_key_exists($normalized, self::all())) {
            return $normalized;
        }
        foreach (self::all() as $key => $item) {
            if (strtolower($item['label']) === $normalized) {
                return $key;
            }
        }

        return 'website';
    }

    /**
     * @return array{key: string, width: int, height: int, path: string}
     */
    public static function glyph(?string $keyOrName): array
    {
        $key = self::resolveKey($keyOrName);
        $item = self::all()[$key];

        return [
            'key' => $key,
            'width' => $item['width'],
            'height' => $item['height'],
            'path' => $item['path'],
        ];
    }

    /**
     * @return list<array{label: string, icon: string, url: string, enabled: bool}>
     */
    public static function defaultItems(): array
    {
        return [
            [
                'label' => 'Instagram',
                'icon' => 'instagram',
                'url' => 'https://www.instagram.com/lsptikglobal/',
                'enabled' => true,
            ],
        ];
    }

    /**
     * @return list<array{label: string, icon: string, url: string, enabled: bool}>
     */
    public static function normalize(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        if (! array_is_list($raw)) {
            $first = reset($raw);
            if (! is_array($first)) {
                $items = [];
                foreach ($raw as $name => $url) {
                    $trimmedUrl = trim((string) ($url ?? ''));
                    $normalizedUrl = rtrim(strtolower($trimmedUrl), '/');
                    $isPlaceholder = in_array($normalizedUrl, ['https://www.facebook.com', 'https://www.youtube.com'], true);
                    $key = self::resolveKey((string) $name);
                    $items[] = [
                        'label' => trim((string) $name) ?: self::label($key),
                        'icon' => $key,
                        'url' => $trimmedUrl,
                        'enabled' => $trimmedUrl !== '' && ! $isPlaceholder,
                    ];
                }

                return $items;
            }
        }

        $items = [];
        foreach ($raw as $item) {
            if (! is_array($item)) {
                continue;
            }
            $icon = self::resolveKey(is_string($item['icon'] ?? null) ? $item['icon'] : (is_string($item['label'] ?? null) ? $item['label'] : null));
            $label = trim((string) ($item['label'] ?? ''));
            $items[] = [
                'label' => $label !== '' ? $label : self::label($icon),
                'icon' => $icon,
                'url' => trim((string) ($item['url'] ?? '')),
                'enabled' => array_key_exists('enabled', $item) ? (bool) $item['enabled'] : true,
            ];
        }

        return $items;
    }

    /**
     * @return list<array{label: string, icon: string, url: string}>
     */
    public static function activeItems(mixed $raw): array
    {
        $active = [];
        foreach (self::normalize($raw) as $item) {
            if (! $item['enabled'] || $item['url'] === '' || ! str_starts_with(strtolower($item['url']), 'https://')) {
                continue;
            }
            $active[] = [
                'label' => $item['label'],
                'icon' => $item['icon'],
                'url' => $item['url'],
            ];
        }

        return $active;
    }
}
