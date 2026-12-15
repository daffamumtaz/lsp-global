@props([
    'id',
    'title',
    'white' => false,
])
@php
    $dots = [
        [35, 165], [12, 95], [90, 125], [70, 40], [140, 85], [195, 20], [225, 110],
        [310, 75], [355, 145], [85, 235], [165, 180], [280, 190], [340, 260], [175, 285],
    ];
@endphp
<section class="internal-hero {{ $white ? 'internal-hero--white' : '' }}" aria-labelledby="{{ $id }}">
    @foreach (['internal-hero__left', 'internal-hero__right'] as $sideClass)
        <svg class="{{ $sideClass }}" viewBox="0 0 400 300" fill="none" aria-hidden="true">
            <g stroke="currentColor" stroke-width="1.05">
                <path d="M-20 230 35 165 12 95 90 125 70 40 140 85 195 20 225 110 310 75 355 145 420 105M-20 230 85 235 35 165 90 125 140 85 165 180 225 110 280 190 355 145 340 260 420 225M12 95 70 40 195 20M35 165 165 180 85 235 175 285 280 190 340 260M90 125 225 110 310 75 280 190M165 180 175 285 340 260" />
                <path d="m35 165 55-40-5 110Zm55-40 50-40 25 95Zm105-105 30 90-85-25Zm30 90 85-35-30 115Zm130 35-75 45 60 70Z" fill="currentColor" fill-opacity=".16" />
            </g>
            <g fill="currentColor">
                @foreach ($dots as [$cx, $cy])
                    <circle cx="{{ $cx }}" cy="{{ $cy }}" r="2.8" />
                @endforeach
            </g>
        </svg>
    @endforeach
    <div class="internal-hero__copy">
        <h1 id="{{ $id }}">{{ $title }}</h1>
        @if (trim((string) $slot) !== '')
            <p>{{ $slot }}</p>
        @endif
    </div>
</section>
