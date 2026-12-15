<?php

use App\Models\SitePage;
use App\Support\SocialMediaLibrary;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $identity = SitePage::query()->where('kind', 'identity')->first();
        if ($identity && is_array($identity->content)) {
            $content = $identity->content;
            if (array_key_exists('social_links', $content)) {
                $content['social_links'] = SocialMediaLibrary::normalize($content['social_links']);
            }
            if (is_string($content['whatsapp_contact_message'] ?? null) && str_contains($content['whatsapp_contact_message'], 'Preferensi balasan: {preference}')) {
                $content['whatsapp_contact_message'] = "Subjek: {subject}\nNama: {name}\nInstansi: {institution}\nNomor WhatsApp: {phone}\n\n{message}";
            }
            SitePage::withoutEvents(static fn () => $identity->update(['content' => $content]));
        }

        $landing = SitePage::query()->where('kind', 'landing')->first();
        if ($landing && is_array($landing->content) && array_key_exists('social_links', $landing->content)) {
            $landingContent = $landing->content;
            $landingContent['social_links'] = SocialMediaLibrary::normalize($landingContent['social_links']);
            SitePage::withoutEvents(static fn () => $landing->update(['content' => $landingContent]));
        }

        $information = SitePage::query()->where('kind', 'information')->first();
        if ($information && is_array($information->content)) {
            $infoContent = $information->content;
            $tuk = is_array($infoContent['tuk'] ?? null) ? $infoContent['tuk'] : [];
            $tuk['description'] = 'Temukan lokasi tempat uji kompetensi berdasarkan jenis TUK, nama, atau alamat.';
            $tuk['filter_label'] = 'Jenis TUK';
            $tuk['all_filter'] = 'Semua jenis TUK';
            $tuk['search_placeholder'] = 'Nama, kode, jenis, atau alamat…';
            $tuk['kind'] = 'Jenis TUK';
            $infoContent['tuk'] = $tuk;
            SitePage::withoutEvents(static fn () => $information->update(['content' => $infoContent]));
        }

        $sections = SitePage::query()->where('kind', 'sections')->first();
        if ($sections && is_array($sections->content)) {
            $sectionsContent = $sections->content;
            if (($sectionsContent['contact_form']['title'] ?? null) === 'Siapkan pesan Anda') {
                $sectionsContent['contact_form']['title'] = 'Kirim Pesan';
            }
            if (($sectionsContent['contact_info']['subtitle'] ?? null) === 'Gunakan form untuk menyiapkan pesan atau hubungi kami langsung melalui kanal berikut.') {
                $sectionsContent['contact_info']['subtitle'] = 'Gunakan form untuk mengirim pesan atau hubungi kami langsung melalui kanal berikut.';
            }
            SitePage::withoutEvents(static fn () => $sections->update(['content' => $sectionsContent]));
        }
    }

    public function down(): void {}
};
