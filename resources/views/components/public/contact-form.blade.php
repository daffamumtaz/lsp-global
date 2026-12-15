@props(['destination', 'heading'])
@php
    $subjects = \App\Support\ContactInfo::SUBJECTS;
    $channels = \App\Support\ContactInfo::CHANNELS;
    $turnstile = app(\App\Services\TurnstileVerifier::class);
    $turnstileEnabled = $turnstile->isEnabled();
    $clientDestination = [
        'email' => $destination['email'] ?? 'info@lspglobal.id',
        'whatsappNumber' => $destination['whatsappNumber'] ?? '6285195533360',
        'whatsappContactTemplate' => $destination['whatsappContactTemplate'] ?? '',
        'brandName' => $destination['brandName'] ?? 'LSP TIK Global',
        'turnstileEnabled' => $turnstileEnabled,
        'verifyUrl' => route('public.contact.verify'),
        'csrfToken' => csrf_token(),
    ];
@endphp
@if ($turnstileEnabled)
    @push('scripts')
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endpush
@endif
<form
    class="contact-form"
    novalidate
    x-data="contactForm(@js($clientDestination))"
    x-on:input="markDirty()"
    x-on:change="markDirty()"
    x-on:submit.prevent="submit()"
>
    <h2>{{ $heading['title'] ?? 'Kirim Pesan' }}</h2>
    @if (! empty($heading['subtitle']))
        <p>{{ $heading['subtitle'] }}</p>
    @endif
    <p class="contact-form-intro">Isi form di bawah, lalu klik Kirim Pesan untuk langsung membuka aplikasi Email atau WhatsApp Anda.</p>
    <p class="contact-help">Field bertanda <span class="contact-required" aria-hidden="true">*</span> wajib diisi.</p>

    <fieldset x-bind:aria-describedby="errors.subject ? 'subject-error' : null">
        <legend>Subjek pesan <span class="contact-required" aria-hidden="true">*</span></legend>
        <div class="contact-radio-group">
            @foreach ($subjects as $index => $subject)
                <label>
                    <input type="radio" name="subject" value="{{ $subject }}" @checked($index === 0) required>
                    {{ $subject }}
                </label>
            @endforeach
        </div>
        <p x-show="errors.subject" x-text="errors.subject" x-cloak id="subject-error" class="contact-error"></p>
    </fieldset>

    <div class="contact-field">
        <label for="contact-name">
            Nama lengkap
            <span class="contact-required" aria-hidden="true">*</span>
        </label>
        <input
            id="contact-name"
            name="name"
            type="text"
            autocomplete="name"
            maxlength="100"
            placeholder="Contoh: Andi Budi…"
            required
            x-bind:aria-invalid="errors.name ? 'true' : 'false'"
            aria-invalid="false"
            x-bind:aria-describedby="errors.name ? 'name-error' : null"
        >
        <p x-show="errors.name" x-text="errors.name" x-cloak id="name-error" class="contact-error"></p>
    </div>

    <div class="contact-field">
        <label for="contact-institution">
            Asal instansi
            <span class="contact-required" aria-hidden="true">*</span>
        </label>
        <input
            id="contact-institution"
            name="institution"
            type="text"
            autocomplete="organization"
            maxlength="150"
            placeholder="Contoh: Nama perusahaan atau Mandiri…"
            required
            x-bind:aria-invalid="errors.institution ? 'true' : 'false'"
            aria-invalid="false"
            x-bind:aria-describedby="errors.institution ? 'institution-error' : null"
        >
        <p x-show="errors.institution" x-text="errors.institution" x-cloak id="institution-error" class="contact-error"></p>
    </div>

    <div class="contact-field">
        <label for="contact-channel">
            Hubungi via
            <span class="contact-required" aria-hidden="true">*</span>
        </label>
        <select
            id="contact-channel"
            name="channel"
            x-model="channel"
            x-on:change="onChannelChange()"
            required
            x-bind:aria-invalid="errors.channel ? 'true' : 'false'"
            aria-invalid="false"
            x-bind:aria-describedby="errors.channel ? 'channel-error' : null"
        >
            @foreach ($channels as $channelOption)
                <option value="{{ $channelOption }}">{{ $channelOption }}</option>
            @endforeach
        </select>
        <p x-show="errors.channel" x-text="errors.channel" x-cloak id="channel-error" class="contact-error"></p>
    </div>

    <div class="contact-field" x-show="channel === 'Email'">
        <label for="contact-email">
            Email
            <span class="contact-required" aria-hidden="true">*</span>
        </label>
        <input
            id="contact-email"
            name="email"
            type="email"
            autocomplete="email"
            maxlength="254"
            placeholder="Contoh: nama@instansi.com"
            spellcheck="false"
            x-bind:required="channel === 'Email'"
            x-bind:disabled="channel !== 'Email'"
            x-bind:aria-invalid="errors.email ? 'true' : 'false'"
            aria-invalid="false"
            x-bind:aria-describedby="errors.email ? 'email-help email-error' : 'email-help'"
            aria-describedby="email-help"
        >
        <p id="email-help" class="contact-help">Contoh format: nama@instansi.com</p>
        <p x-show="errors.email" x-text="errors.email" x-cloak id="email-error" class="contact-error"></p>
    </div>

    <div class="contact-field" x-show="channel === 'WhatsApp'" x-cloak>
        <label for="contact-phone">
            Nomor WhatsApp
            <span class="contact-required" aria-hidden="true">*</span>
        </label>
        <input
            id="contact-phone"
            name="phone"
            type="tel"
            autocomplete="tel"
            maxlength="24"
            placeholder="Contoh: 0812-3456-7890 atau 6281234567890"
            x-bind:required="channel === 'WhatsApp'"
            x-bind:disabled="channel !== 'WhatsApp'"
            x-bind:aria-invalid="errors.phone ? 'true' : 'false'"
            aria-invalid="false"
            x-bind:aria-describedby="errors.phone ? 'phone-help phone-error' : 'phone-help'"
            aria-describedby="phone-help"
        >
        <p id="phone-help" class="contact-help">Contoh format: 0812-3456-7890 atau 6281234567890.</p>
        <p x-show="errors.phone" x-text="errors.phone" x-cloak id="phone-error" class="contact-error"></p>
    </div>

    <div class="contact-field">
        <label for="contact-message">Isi pesan <span class="contact-required" aria-hidden="true">*</span></label>
        <textarea
            id="contact-message"
            name="message"
            autocomplete="off"
            rows="6"
            maxlength="5000"
            required
            placeholder="Contoh: Saya ingin mengetahui jadwal sertifikasi…"
            x-model="message"
            x-bind:aria-invalid="errors.message ? 'true' : 'false'"
            aria-invalid="false"
            x-bind:aria-describedby="errors.message ? 'message-help message-error' : 'message-help'"
            aria-describedby="message-help"
        ></textarea>
        <p id="message-help" class="contact-help"><span x-text="wordCount">0</span> / 1.000 kata · <span x-text="message.length">0</span> / 5.000 karakter</p>
        <p x-show="errors.message" x-text="errors.message" x-cloak id="message-error" class="contact-error"></p>
    </div>

    @if ($turnstileEnabled)
        <div class="contact-field">
            <div class="cf-turnstile" data-action="contact" data-sitekey="{{ $turnstile->siteKey() }}"></div>
            <p x-show="errors.turnstile" x-text="errors.turnstile" x-cloak id="turnstile-error" class="contact-error"></p>
        </div>
    @endif

    <p x-show="Object.keys(errors).length > 0" x-cloak role="alert" class="contact-error">Periksa field yang ditandai, lalu kirim pesan kembali.</p>
    <button type="submit" class="contact-primary" x-bind:disabled="verifying">Kirim Pesan</button>
</form>
