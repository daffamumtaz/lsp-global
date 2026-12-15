@props(['review'])
@php
    $name = trim((string) ($review['name'] ?? ''));
    $parts = preg_split('/\s+/u', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $initials = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $initials .= mb_strtoupper(mb_substr($part, 0, 1, 'UTF-8'), 'UTF-8');
    }
    $initials = $initials !== '' ? $initials : 'A';
@endphp
<figure class="review-card flex flex-col rounded-xl border-2 border-divider bg-white">
    <div class="flex gap-1 text-[#b77900]" role="img" aria-label="5 dari 5 bintang">
        @for ($i = 0; $i < 5; $i++)
            <x-heroicon-s-star aria-hidden="true" class="size-6" />
        @endfor
    </div>
    <blockquote class="mt-4 mb-6 text-[length:var(--text-body)] leading-relaxed">{{ $review['quote'] ?? '' }}</blockquote>
    <figcaption class="mt-auto flex items-center gap-4 border-t border-divider pt-4">
        @if (! empty($review['photo_url']))
            <x-public.media-image
                :src="$review['photo_url']"
                fallback=""
                alt="Foto {{ $name }}"
                :width="48"
                :height="48"
                class="shrink-0 rounded-full object-cover"
            />
        @else
            <span class="review-avatar flex size-12 shrink-0 items-center justify-center rounded-full bg-brand-dark text-base font-bold text-white" aria-hidden="true">{{ $initials }}</span>
        @endif
        <div class="min-w-0">
            <p class="text-[length:var(--text-meta)] leading-normal font-semibold">{{ $name }}</p>
            <p class="mt-1 text-[length:var(--text-meta)] leading-normal italic text-muted">{{ $review['occupation'] ?? '' }}</p>
        </div>
    </figcaption>
</figure>
