@props(['title', 'caption' => '', 'href', 'index' => 0, 'icon' => null])
@php
    $defaultIcons = ['users', 'globe', 'calendar', 'network'];
    $glyphName = filled($icon) ? (string) $icon : ($defaultIcons[$index] ?? 'check-circle');
@endphp
<a href="{{ url($href) }}" class="benefit-card rounded-xl border border-divider bg-white">
    <div class="benefit-card-icon inline-flex size-16 shrink-0 items-center justify-center rounded-xl bg-brand-blue text-white">
        <x-public.glyph :name="$glyphName" fallback="check-circle" class="size-9" />
    </div>
    <div class="benefit-card-body min-w-0 flex-1">
        <h3 class="text-[length:var(--text-subheading)] leading-snug font-bold text-brand-dark">{{ $title }}</h3>
        @if (filled($caption))
            <p class="mt-2 text-[length:var(--text-body)] leading-relaxed text-muted">{{ $caption }}</p>
        @endif
    </div>
</a>
