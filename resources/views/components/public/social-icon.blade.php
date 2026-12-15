@props(['name' => null, 'icon' => null, 'class' => ''])
@php
    $glyph = \App\Support\SocialMediaLibrary::glyph($icon ?? $name);
@endphp
<svg
    class="social-icon social-icon-{{ $glyph['key'] }} {{ $class }}"
    width="20"
    height="20"
    viewBox="0 0 {{ $glyph['width'] }} {{ $glyph['height'] }}"
    fill="currentColor"
    aria-hidden="true"
    focusable="false"
>
    <path d="{{ $glyph['path'] }}" />
</svg>
