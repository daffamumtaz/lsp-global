@props(['whatsappUrl'])
<div class="contact-bubble">
    <a
        href="{{ $whatsappUrl }}"
        target="_blank"
        rel="noopener noreferrer"
        class="contact-bubble-trigger"
        aria-label="Hubungi kami melalui WhatsApp (tab baru)"
    >
        <x-public.social-icon name="WhatsApp" />
        <span class="contact-bubble-label">Konsultasi &rarr;</span>
    </a>
</div>
