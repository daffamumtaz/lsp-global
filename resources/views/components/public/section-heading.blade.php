@props(['subtitle' => null])
<div class="section-heading relative mx-auto max-w-[953px] text-center">
    <h2 class="relative text-[length:var(--text-section)] leading-[1.15] font-extrabold tracking-[-0.03em] text-brand-dark">{{ $slot }}</h2>
    @if (filled($subtitle))
        <p class="relative mx-auto mt-4 max-w-[60ch] text-[length:var(--text-intro)] leading-relaxed text-muted">{{ $subtitle }}</p>
    @endif
</div>
