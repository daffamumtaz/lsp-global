<?php

namespace Tests\Unit;

use App\Support\ContactInfo;
use PHPUnit\Framework\TestCase;

class ContactInfoTest extends TestCase
{
    /** @var array<string, string> */
    private array $validEmail = [
        'subject' => 'Informasi',
        'name' => 'Andi',
        'institution' => 'Mandiri',
        'channel' => 'Email',
        'email' => 'andi@example.test',
        'phone' => '',
        'message' => 'Saya ingin mengetahui jadwal sertifikasi.',
    ];

    /** @var array<string, string> */
    private array $validWhatsapp = [
        'subject' => 'Informasi',
        'name' => 'Andi',
        'institution' => 'Mandiri',
        'channel' => 'WhatsApp',
        'email' => '',
        'phone' => '0812-3456-7890',
        'message' => 'Saya ingin mengetahui jadwal sertifikasi.',
    ];

    public function test_contact_validation_trims_required_fields_and_enforces_mutually_exclusive_channels(): void
    {
        $this->assertSame([], ContactInfo::validate($this->validEmail));
        $this->assertSame([], ContactInfo::validate($this->validWhatsapp));

        $emailErrors = ContactInfo::validate([
            ...$this->validEmail,
            'name' => '  ',
            'email' => 'invalid',
        ]);
        $this->assertArrayHasKey('name', $emailErrors);
        $this->assertArrayHasKey('email', $emailErrors);
        $this->assertArrayNotHasKey('phone', $emailErrors);

        $waErrors = ContactInfo::validate([
            ...$this->validWhatsapp,
            'phone' => '123',
        ]);
        $this->assertArrayHasKey('phone', $waErrors);
        $this->assertArrayNotHasKey('email', $waErrors);

        $this->assertArrayHasKey('subject', ContactInfo::validate([...$this->validEmail, 'subject' => 'unknown']));
        $this->assertArrayHasKey('channel', ContactInfo::validate([...$this->validEmail, 'channel' => 'Telepon']));
    }

    public function test_message_limits_and_encoded_drafts_preserve_content(): void
    {
        $this->assertSame(2, ContactInfo::countWords("  satu\n dua  "));
        $this->assertArrayHasKey('message', ContactInfo::validate([...$this->validEmail, 'message' => str_repeat('word ', 1001)]));
        $this->assertArrayHasKey('message', ContactInfo::validate([...$this->validEmail, 'message' => str_repeat('x', 5001)]));

        $emailDraft = ContactInfo::draft([...$this->validEmail, 'message' => "Riset & TIK?\nBaris kedua."]);
        $this->assertSame('Email', $emailDraft['channel']);
        $this->assertStringStartsWith('mailto:info@lspglobal.id?', $emailDraft['email']);
        $this->assertSame($emailDraft['email'], $emailDraft['url']);
        parse_str((string) parse_url($emailDraft['email'], PHP_URL_QUERY), $emailQuery);
        $this->assertMatchesRegularExpression('/Riset & TIK\?\nBaris kedua\./', (string) ($emailQuery['body'] ?? ''));
        $this->assertStringNotContainsString('Preferensi balasan', (string) ($emailQuery['body'] ?? ''));

        $waDraft = ContactInfo::draft([...$this->validWhatsapp, 'message' => "Halo\nLSP"]);
        $this->assertSame('WhatsApp', $waDraft['channel']);
        $this->assertSame($waDraft['whatsapp'], $waDraft['url']);
        parse_str((string) parse_url($waDraft['whatsapp'], PHP_URL_QUERY), $waQuery);
        $this->assertStringContainsString('Nomor WhatsApp: 0812-3456-7890', (string) ($waQuery['text'] ?? ''));
        $this->assertStringNotContainsString('Preferensi balasan', (string) ($waQuery['text'] ?? ''));
        $this->assertSame('wa.me', parse_url($waDraft['whatsapp'], PHP_URL_HOST));
    }

    public function test_identity_supplies_normalized_contacts_map_links_and_templates(): void
    {
        $identity = [
            'brand_name' => 'LSP Uji',
            'phone' => '021-12345678',
            'email' => 'kontak@example.com',
            'whatsapp' => '0812-3456-7890',
            'address' => 'Jalan Uji & Jakarta',
            'maps_url' => null,
            'whatsapp_message' => 'Halo {brand_name}',
            'whatsapp_registration_message' => 'Daftar {scheme_name} — {brand_name}',
            'whatsapp_contact_message' => 'Dari {name} ({phone}): {message}',
        ];

        $contact = ContactInfo::fromIdentity($identity);
        $this->assertSame('tel:02112345678', $contact['phoneHref']);
        $this->assertSame('6281234567890', $contact['whatsappNumber']);

        parse_str((string) parse_url($contact['whatsappUrl'], PHP_URL_QUERY), $waQuery);
        $this->assertSame('Halo LSP Uji', $waQuery['text'] ?? '');

        parse_str((string) parse_url($contact['mapsUrl'], PHP_URL_QUERY), $mapsQuery);
        $this->assertSame('LSP Uji, Jalan Uji & Jakarta', $mapsQuery['query'] ?? '');

        parse_str((string) parse_url(ContactInfo::registrationUrl($identity, 'TIK & Data?'), PHP_URL_QUERY), $regQuery);
        $this->assertSame('Daftar TIK & Data? — LSP Uji', $regQuery['text'] ?? '');

        $draft = ContactInfo::draft([...$this->validWhatsapp, 'message' => 'Isi {name} & pertanyaan?'], $contact);
        $this->assertSame('Dari Andi (0812-3456-7890): Isi {name} & pertanyaan?', $draft['whatsappBody']);
    }
}
