<?php

namespace App\Support;

use Filament\Support\Icons\Heroicon;

class GlyphLibrary
{
    /**
     * Daftar simbol (glyph) yang tersedia untuk digunakan pada field konten dan komponen publik.
     *
     * @return array<string, array{label: string, heroicon: Heroicon, paths: string}>
     */
    public static function all(): array
    {
        return [
            'alert-triangle' => [
                'label' => 'Peringatan (Segitiga)',
                'heroicon' => Heroicon::OutlinedExclamationTriangle,
                'paths' => '<path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z" /><path d="M12 9v4" /><path d="M12 17h.01" />',
            ],
            'alert-circle' => [
                'label' => 'Perhatian (Lingkaran)',
                'heroicon' => Heroicon::OutlinedExclamationCircle,
                'paths' => '<circle cx="12" cy="12" r="10" /><path d="M12 8v4" /><path d="M12 16h.01" />',
            ],
            'info' => [
                'label' => 'Informasi',
                'heroicon' => Heroicon::OutlinedInformationCircle,
                'paths' => '<circle cx="12" cy="12" r="10" /><path d="M12 16v-4" /><path d="M12 8h.01" />',
            ],
            'megaphone' => [
                'label' => 'Pengumuman',
                'heroicon' => Heroicon::OutlinedMegaphone,
                'paths' => '<path d="m3 11 18-5v12L3 14v-3z" /><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6" />',
            ],
            'bell' => [
                'label' => 'Notifikasi / Lonceng',
                'heroicon' => Heroicon::OutlinedBell,
                'paths' => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9" /><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0" />',
            ],
            'calendar' => [
                'label' => 'Jadwal / Kalender',
                'heroicon' => Heroicon::OutlinedCalendarDays,
                'paths' => '<path d="M8 2v4" /><path d="M16 2v4" /><rect width="18" height="18" x="3" y="4" rx="2" /><path d="M3 10h18" />',
            ],
            'clock' => [
                'label' => 'Waktu / Jam',
                'heroicon' => Heroicon::OutlinedClock,
                'paths' => '<circle cx="12" cy="12" r="10" /><polyline points="12 6 12 12 16 14" />',
            ],
            'check-circle' => [
                'label' => 'Terverifikasi / Selesai',
                'heroicon' => Heroicon::OutlinedCheckCircle,
                'paths' => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" /><path d="m9 11 3 3L22 4" />',
            ],
            'award' => [
                'label' => 'Penghargaan / Sertifikat',
                'heroicon' => Heroicon::OutlinedTrophy,
                'paths' => '<circle cx="12" cy="8" r="6" /><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11" />',
            ],
            'shield' => [
                'label' => 'Perisai / Standar',
                'heroicon' => Heroicon::OutlinedShieldCheck,
                'paths' => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z" /><path d="m9 12 2 2 4-4" />',
            ],
            'clipboard-check' => [
                'label' => 'Daftar Periksa / SKKNI',
                'heroicon' => Heroicon::OutlinedClipboardDocumentCheck,
                'paths' => '<rect width="8" height="4" x="8" y="2" rx="1" ry="1" /><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2" /><path d="m9 14 2 2 4-4" />',
            ],
            'network' => [
                'label' => 'Jaringan / Lokasi',
                'heroicon' => Heroicon::OutlinedMapPin,
                'paths' => '<path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0" /><circle cx="12" cy="10" r="3" />',
            ],
            'globe' => [
                'label' => 'Global / Nasional',
                'heroicon' => Heroicon::OutlinedGlobeAlt,
                'paths' => '<circle cx="12" cy="12" r="10" /><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20" /><path d="M2 12h20" />',
            ],
            'briefcase' => [
                'label' => 'Industri / Karier',
                'heroicon' => Heroicon::OutlinedBriefcase,
                'paths' => '<path d="M16 20V4a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16" /><rect width="20" height="14" x="2" y="6" rx="2" />',
            ],
            'academic-cap' => [
                'label' => 'Pendidikan / Kompetensi',
                'heroicon' => Heroicon::OutlinedAcademicCap,
                'paths' => '<path d="M21.42 10.922a1 1 0 0 0-.019-1.838L12.83 5.18a2 2 0 0 0-1.66 0L2.6 9.08a1 1 0 0 0 0 1.832l8.57 3.908a2 2 0 0 0 1.66 0z" /><path d="M22 10v6" /><path d="M6 12.5V16a6 3 0 0 0 12 0v-3.5" />',
            ],
            'users' => [
                'label' => 'Tim / Asesor',
                'heroicon' => Heroicon::OutlinedUsers,
                'paths' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" /><circle cx="9" cy="7" r="4" /><path d="M22 21v-2a4 4 0 0 0-3-3.87" /><path d="M16 3.13a4 4 0 0 1 0 7.75" />',
            ],
            'building' => [
                'label' => 'Institusi / TUK',
                'heroicon' => Heroicon::OutlinedBuildingOffice2,
                'paths' => '<path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z" /><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2" /><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2" /><path d="M10 6h4" /><path d="M10 10h4" /><path d="M10 14h4" /><path d="M10 18h4" />',
            ],
            'sparkles' => [
                'label' => 'Unggulan / Kilau',
                'heroicon' => Heroicon::OutlinedSparkles,
                'paths' => '<path d="M9.937 15.5A2 2 0 0 0 8.5 14.063l-6.135-1.582a.5.5 0 0 1 0-.962L8.5 9.936A2 2 0 0 0 9.937 8.5l1.582-6.135a.5.5 0 0 1 .963 0L14.063 8.5A2 2 0 0 0 15.5 9.937l6.135 1.581a.5.5 0 0 1 0 .964L15.5 14.063a2 2 0 0 0-1.437 1.437l-1.582 6.135a.5.5 0 0 1-.963 0z" />',
            ],
            'star' => [
                'label' => 'Bintang',
                'heroicon' => Heroicon::OutlinedStar,
                'paths' => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" />',
            ],
            'book-open' => [
                'label' => 'Panduan / Materi',
                'heroicon' => Heroicon::OutlinedBookOpen,
                'paths' => '<path d="M12 7v14" /><path d="M3 18a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h5a4 4 0 0 1 4 4 4 4 0 0 1 4-4h5a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1h-6a3 3 0 0 0-3 3 3 3 0 0 0-3-3z" />',
            ],
            'lightbulb' => [
                'label' => 'Inovasi / Ide',
                'heroicon' => Heroicon::OutlinedLightBulb,
                'paths' => '<path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5" /><path d="M9 18h6" /><path d="M10 22h4" />',
            ],
            'rocket' => [
                'label' => 'Akselerasi / Peluncuran',
                'heroicon' => Heroicon::OutlinedRocketLaunch,
                'paths' => '<path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09z" /><path d="m12 15-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2z" /><path d="M9 12H4s.55-3.03 2-4c1.62-1.08 5 0 5 0" /><path d="M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5" />',
            ],
            'lock-closed' => [
                'label' => 'Terkunci / Tertutup',
                'heroicon' => Heroicon::OutlinedLockClosed,
                'paths' => '<rect width="18" height="11" x="3" y="11" rx="2" ry="2" /><path d="M7 11V7a5 5 0 0 1 10 0v4" />',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_map(static fn (array $item): string => $item['label'], self::all());
    }

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(self::all());
    }

    public static function heroicon(?string $key, string $fallback = 'alert-triangle'): Heroicon
    {
        $items = self::all();

        return $items[$key]['heroicon'] ?? $items[$fallback]['heroicon'];
    }

    public static function paths(?string $key, string $fallback = 'check-circle'): string
    {
        $items = self::all();

        return $items[$key]['paths'] ?? $items[$fallback]['paths'];
    }
}
