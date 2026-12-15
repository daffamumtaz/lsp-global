@props([
    'name' => 'check-circle',
    'fallback' => 'check-circle',
    'strokeWidth' => '2',
])
<svg {{ $attributes->merge(['aria-hidden' => 'true', 'viewBox' => '0 0 24 24', 'fill' => 'none', 'stroke' => 'currentColor', 'stroke-width' => $strokeWidth, 'stroke-linecap' => 'round', 'stroke-linejoin' => 'round']) }}>
    {!! \App\Support\GlyphLibrary::paths($name, $fallback) !!}
</svg>
