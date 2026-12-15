@props(['reviews' => []])
@if (count($reviews) > 0)
    @php
        $carouselId = 'review-viewport-'.uniqid();
        $count = count($reviews);
    @endphp
    <div class="review-carousel" x-data="reviewCarousel({{ $count }})">
        <button
            type="button"
            class="review-arrow"
            aria-label="Review sebelumnya"
            aria-controls="{{ $carouselId }}"
            x-on:click="move(-1)"
            @disabled($count < 2)
        >
            <x-heroicon-o-chevron-left aria-hidden="true" />
        </button>

        <div
            id="{{ $carouselId }}"
            x-ref="viewport"
            class="review-viewport"
            role="region"
            aria-label="Review peserta; geser untuk melihat lainnya"
            tabindex="0"
        >
            <div class="reviews-grid mx-auto" x-bind:aria-live="paused ? 'polite' : 'off'" aria-live="off">
                @foreach ($reviews as $review)
                    <x-public.review-card :review="$review" />
                @endforeach
            </div>
        </div>

        <button
            type="button"
            class="review-arrow"
            aria-label="Review berikutnya"
            aria-controls="{{ $carouselId }}"
            x-on:click="move(1)"
            @disabled($count < 2)
        >
            <x-heroicon-o-chevron-right aria-hidden="true" />
        </button>

        <button
            type="button"
            class="carousel-pause"
            x-bind:aria-pressed="String(paused)"
            aria-pressed="false"
            x-on:click="togglePause()"
            x-text="paused ? 'Lanjutkan review otomatis' : 'Jeda review otomatis'"
        >Jeda review otomatis</button>
    </div>
@endif
