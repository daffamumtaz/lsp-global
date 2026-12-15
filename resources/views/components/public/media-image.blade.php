@props([
    'src' => null,
    'fallback',
    'alt',
    'width',
    'height',
    'class' => '',
])
<img
    src="{{ $src ?: asset('figma/'.$fallback) }}"
    alt="{{ $alt }}"
    width="{{ $width }}"
    height="{{ $height }}"
    class="{{ $class }}"
>
