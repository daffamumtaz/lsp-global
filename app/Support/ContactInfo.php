<?php

namespace App\Support;

class ContactInfo
{
    public const array SUBJECTS = [
        'Pendaftaran Sertifikasi',
        'Kerja Sama',
        'Informasi',
        'Masukan dan Saran',
    ];

    public const array CHANNELS = [
        'Email',
        'WhatsApp',
    ];

    public static function countWords(string $text): int
    {
        $trimmed = trim($text);

        return $trimmed === '' ? 0 : count((array) preg_split('/\s+/u', $trimmed));
    }

    /**
     * Validasi form kontak (setara validateContact di contact-form.js).
     *
     * @param  array<string, string>  $input
     * @return array<string, string>
     */
    public static function validate(array $input): array
    {
        $errors = [];
        $subject = (string) ($input['subject'] ?? '');
        $name = trim((string) ($input['name'] ?? ''));
        $institution = trim((string) ($input['institution'] ?? ''));
        $channel = (string) ($input['channel'] ?? '');
        $email = trim((string) ($input['email'] ?? ''));
        $phone = (string) ($input['phone'] ?? '');
        $message = (string) ($input['message'] ?? '');

        if (! in_array($subject, self::SUBJECTS, true)) {
            $errors['subject'] = 'Pilih subjek pesan yang tersedia.';
        }
        if ($name === '' || mb_strlen($name, 'UTF-8') > 100) {
            $errors['name'] = 'Isi nama lengkap, maksimal 100 karakter.';
        }
        if ($institution === '' || mb_strlen($institution, 'UTF-8') > 150) {
            $errors['institution'] = 'Isi instansi atau tulis Mandiri, maksimal 150 karakter.';
        }
        if (! in_array($channel, self::CHANNELS, true)) {
            $errors['channel'] = 'Pilih kanal hubungi yang tersedia.';
        } elseif ($channel === 'Email') {
            if (! preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]+$/', $email) || mb_strlen($email, 'UTF-8') > 254) {
                $errors['email'] = 'Isi alamat email yang valid, misalnya nama@instansi.com.';
            }
        } else {
            $digits = (string) preg_replace('/\D/', '', $phone);
            if (! preg_match('/^[+\d\s()-]+$/', $phone) || strlen($digits) < 8 || strlen($digits) > 15) {
                $errors['phone'] = 'Isi nomor WhatsApp yang valid (8–15 digit), misalnya 0812-3456-7890 atau 6281234567890.';
            }
        }
        if (trim($message) === '' || mb_strlen($message, 'UTF-8') > 5000 || self::countWords($message) > 1000) {
            $errors['message'] = 'Isi pesan, maksimal 1.000 kata dan 5.000 karakter.';
        }

        return $errors;
    }

    /**
     * @param  array<string, string>  $input
     * @param  array<string, mixed>  $destination
     * @return array{channel: string, body: string, whatsappBody: string, email: string, whatsapp: string, url: string}
     */
    public static function draft(array $input, array $destination = []): array
    {
        $name = trim((string) ($input['name'] ?? ''));
        $institution = trim((string) ($input['institution'] ?? ''));
        $channel = in_array((string) ($input['channel'] ?? ''), self::CHANNELS, true) ? (string) $input['channel'] : 'Email';
        $email = trim((string) ($input['email'] ?? ''));
        $phone = trim((string) ($input['phone'] ?? ''));
        $subject = (string) ($input['subject'] ?? '');
        $message = trim((string) ($input['message'] ?? ''));

        $emailBody = implode("\n", [
            "Subjek: {$subject}",
            "Nama: {$name}",
            "Instansi: {$institution}",
            "Email: {$email}",
            '',
            $message,
        ]);

        $defaultWhatsappBody = implode("\n", [
            "Subjek: {$subject}",
            "Nama: {$name}",
            "Instansi: {$institution}",
            "Nomor WhatsApp: {$phone}",
            '',
            $message,
        ]);

        $template = (string) ($destination['whatsappContactTemplate'] ?? '');
        $brandName = (string) ($destination['brandName'] ?? 'LSP TIK Global');
        $whatsappBody = $template !== ''
            ? self::renderWhatsAppTemplate($template, [
                'subject' => $subject,
                'name' => $name,
                'institution' => $institution,
                'email' => $email,
                'phone' => $phone,
                'channel' => $channel,
                'preference' => $channel,
                'message' => $message,
                'brand_name' => $brandName,
            ])
            : $defaultWhatsappBody;

        $destEmail = (string) ($destination['email'] ?? 'info@lspglobal.id');
        $destWa = (string) ($destination['whatsappNumber'] ?? '6285195533360');
        $emailUrl = 'mailto:'.$destEmail.'?subject='.rawurlencode("{$subject} — {$name}").'&body='.rawurlencode($emailBody);
        $whatsappUrl = 'https://wa.me/'.$destWa.'?text='.rawurlencode($whatsappBody);

        return [
            'channel' => $channel,
            'body' => $emailBody,
            'whatsappBody' => $whatsappBody,
            'email' => $emailUrl,
            'whatsapp' => $whatsappUrl,
            'url' => $channel === 'WhatsApp' ? $whatsappUrl : $emailUrl,
        ];
    }

    /**
     * Ganti placeholder `{key}` di template WhatsApp secara aman.
     *
     * @param  array<string, string>  $values
     */
    public static function renderWhatsAppTemplate(string $template, array $values): string
    {
        return (string) preg_replace_callback('/\{([a-z_]+)\}/', static function (array $matches) use ($values): string {
            $key = $matches[1];

            return $values[$key] ?? $matches[0];
        }, $template);
    }

    /**
     * Susun detail kontak dan URL tujuan dari array identitas CMS.
     *
     * @param  array<string, mixed>  $identity
     * @return array{
     *     phone: string,
     *     phoneHref: string,
     *     email: string,
     *     whatsapp: string,
     *     whatsappNumber: string,
     *     address: string,
     *     brandName: string,
     *     whatsappContactTemplate: string,
     *     whatsappUrl: string,
     *     mapsUrl: string,
     *     directionsUrl: string,
     *     mapEmbedUrl: string,
     * }
     */
    public static function fromIdentity(array $identity): array
    {
        $whatsapp = (string) ($identity['whatsapp'] ?? '');
        $digits = (string) preg_replace('/\D/', '', $whatsapp);
        $whatsappNumber = str_starts_with($digits, '0') ? '62'.substr($digits, 1) : $digits;

        $brandName = (string) ($identity['brand_name'] ?? 'LSP TIK Global');
        $address = (string) ($identity['address'] ?? '');
        $phone = (string) ($identity['phone'] ?? '');
        $email = (string) ($identity['email'] ?? '');

        $destination = rawurlencode("{$brandName}, {$address}");
        $whatsappMessage = self::renderWhatsAppTemplate(
            (string) ($identity['whatsapp_message'] ?? 'Halo {brand_name}, saya ingin bertanya tentang sertifikasi.'),
            ['brand_name' => $brandName],
        );

        $mapsUrl = filled($identity['maps_url'] ?? null)
            ? (string) $identity['maps_url']
            : "https://www.google.com/maps/search/?api=1&query={$destination}";

        return [
            'phone' => $phone,
            'phoneHref' => 'tel:'.preg_replace('/[^+\d]/', '', $phone),
            'email' => $email,
            'whatsapp' => $whatsapp,
            'whatsappNumber' => $whatsappNumber,
            'address' => $address,
            'brandName' => $brandName,
            'whatsappContactTemplate' => (string) ($identity['whatsapp_contact_message'] ?? ''),
            'whatsappUrl' => "https://wa.me/{$whatsappNumber}?text=".rawurlencode($whatsappMessage),
            'mapsUrl' => $mapsUrl,
            'directionsUrl' => "https://www.google.com/maps/dir/?api=1&destination={$destination}",
            'mapEmbedUrl' => "https://www.google.com/maps?q={$destination}&output=embed",
        ];
    }

    /**
     * @param  array<string, mixed>  $identity
     */
    public static function registrationUrl(array $identity, string $schemeName): string
    {
        $info = self::fromIdentity($identity);
        $template = (string) ($identity['whatsapp_registration_message'] ?? 'Halo {brand_name}, saya ingin mendaftar sertifikasi skema {scheme_name}.');
        $message = self::renderWhatsAppTemplate($template, [
            'brand_name' => $info['brandName'],
            'scheme_name' => $schemeName,
        ]);

        return 'https://wa.me/'.$info['whatsappNumber'].'?text='.rawurlencode($message);
    }
}
