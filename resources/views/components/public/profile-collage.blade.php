@props([
    'photos' => [],
])
@php
    $crops = [
        ['left' => 15, 'top' => 24, 'width' => 278, 'height' => 402],
        ['left' => 315, 'top' => 72, 'width' => 278, 'height' => 238],
        ['left' => 315, 'top' => 331, 'width' => 278, 'height' => 238],
    ];
    $items = [];
    foreach ($crops as $index => $crop) {
        $custom = $photos[$index] ?? null;
        $src = $custom ?: '/figma/profile-company.png';
        $title = 'Dokumentasi kegiatan LSP TIK Global '.($index + 1);
        $media = [
            'id' => (string) $index,
            'type' => 'photo',
            'src' => $src,
            'thumbnail' => $src,
            'alt' => $title,
            'width' => 634,
            'height' => 601,
        ];
        if (! $custom) {
            $media['crop'] = $crop;
        }
        $items[] = [
            'activity' => [
                'id' => (string) $index,
                'title' => $title,
                'description' => '',
                'year' => 0,
                'date' => null,
                'location' => '',
                'media' => [],
            ],
            'media' => $media,
        ];
    }
@endphp
<div class="about-profile-visual" x-data>
    @foreach ($items as $entry)
        @php
            $media = $entry['media'];
            $crop = $media['crop'] ?? null;
        @endphp
        <button
            type="button"
            class="about-profile-photo"
            aria-label="Lihat {{ $media['alt'] }} fullscreen"
            @click="$dispatch('open-gallery-viewer', { items: @js($items), initialMediaId: @js($media['id']), opener: $el, showMetadata: false })"
        >
            @if ($crop)
                @php
                    $bgSize = (634 / $crop['width'] * 100).'% '.(601 / $crop['height'] * 100).'%';
                    $bgPos = ($crop['left'] / (634 - $crop['width']) * 100).'% '.($crop['top'] / (601 - $crop['height']) * 100).'%';
                @endphp
                <span
                    class="about-default-photo"
                    style="background-image: url({{ json_encode($media['src'], JSON_UNESCAPED_SLASHES) }}); background-size: {{ $bgSize }}; background-position: {{ $bgPos }};"
                    role="img"
                    aria-label="{{ $media['alt'] }}"
                ></span>
            @else
                <img
                    src="{{ $media['src'] }}"
                    alt="{{ $media['alt'] }}"
                    class="about-profile-image"
                    loading="lazy"
                >
            @endif
            <span class="about-photo-hint" aria-hidden="true">Lihat foto ↗</span>
        </button>
    @endforeach
</div>
