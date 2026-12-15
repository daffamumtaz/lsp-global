<?php

namespace App\Support;

class InformationCopy
{
    /**
     * @return array<string, array<string, string>>
     */
    public static function defaults(): array
    {
        $path = dirname(__DIR__, 2).'/resources/data/information.json';

        return json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * @param  array<string, mixed>  $value
     * @return array<string, array<string, string>>
     */
    public static function normalize(array $value): array
    {
        $content = self::defaults();

        foreach ($content as $section => $fields) {
            $source = $value[$section] ?? null;
            if (! is_array($source)) {
                continue;
            }
            foreach ($fields as $field => $default) {
                $text = $source[$field] ?? null;
                if (is_string($text)) {
                    $content[$section][$field] = $text;
                }
            }
        }

        return $content;
    }

    /**
     * @param  array<string, string|int>  $values
     */
    public static function text(string $template, array $values): string
    {
        return preg_replace_callback('/\{([a-z_]+)\}/', static function (array $matches) use ($values): string {
            $key = $matches[1];

            return array_key_exists($key, $values) ? (string) $values[$key] : $matches[0];
        }, $template) ?? $template;
    }
}
