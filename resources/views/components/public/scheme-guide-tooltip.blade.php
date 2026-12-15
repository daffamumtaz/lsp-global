@props([
    'guide',
    'id',
])
@php
    $guides = [
        'level-kkni' => [
            'triggerLabel' => 'Informasi Jenjang Kualifikasi KKNI',
            'ariaLabel' => 'Jenjang Kualifikasi (KKNI)',
            'title' => 'Jenjang Kualifikasi (KKNI)',
            'description' => 'Tingkat kedalaman kompetensi, tanggung jawab, dan kemandirian kerja pada Level 1 sampai 9.',
            'items' => [
                ['label' => 'Level 1–3 (Operator):', 'text' => 'Pelaksanaan tugas operasional rutin sesuai prosedur baku.'],
                ['label' => 'Level 4–6 (Teknisi / Analis):', 'text' => 'Analisis dan penyelesaian masalah teknis secara mandiri.'],
                ['label' => 'Level 7–9 (Ahli):', 'text' => 'Perumusan strategi, tata kelola, dan keputusan manajerial atau kepakaran.'],
            ],
        ],
        'jenis-skema' => [
            'triggerLabel' => 'Informasi Jenis Skema Sertifikasi',
            'ariaLabel' => 'Jenis Skema Sertifikasi',
            'title' => 'Jenis Skema Sertifikasi',
            'description' => 'Cakupan unit kompetensi yang diujikan sesuai standar BNSP.',
            'items' => [
                ['label' => 'KKNI:', 'text' => 'Pengakuan kompetensi menyeluruh berdasarkan jenjang kualifikasi nasional.'],
                ['label' => 'Okupasi:', 'text' => 'Pengakuan kompetensi untuk satu jabatan kerja tertentu di industri.'],
                ['label' => 'Klaster:', 'text' => 'Pengakuan kompetensi pada lingkup keterampilan atau proses kerja spesifik.'],
            ],
        ],
        'status-lisensi' => [
            'triggerLabel' => 'Informasi Status Lisensi',
            'ariaLabel' => 'Status Lisensi dan Pengesahan',
            'title' => 'Status Lisensi & Pengesahan',
            'description' => 'Otoritas pengesahan skema dan identitas lembaga pada sertifikat kompetensi.',
            'items' => [
                ['label' => 'Skema Okupasi Nasional:', 'text' => 'Skema yang ditetapkan bersama oleh BNSP dan Komdigi, dengan logo kedua lembaga pada sertifikat.'],
                ['label' => 'Skema Verifikasi BNSP:', 'text' => 'Skema resmi LSP yang diverifikasi dan disahkan oleh BNSP.'],
            ],
        ],
    ];
    $config = $guides[$guide] ?? null;
@endphp
@if ($config !== null)
    <span class="scheme-guide-anchor" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
        <button
            type="button"
            class="scheme-guide-trigger"
            aria-label="{{ $config['triggerLabel'] }}"
            aria-controls="{{ $id }}"
            :aria-expanded="String(open)"
            @click="open = !open"
        >
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="size-4">
                <circle cx="12" cy="12" r="10" />
                <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3" />
                <path d="M12 17h.01" />
            </svg>
        </button>
        <div id="{{ $id }}" class="scheme-guide-popover" role="region" aria-label="{{ $config['ariaLabel'] }}" x-show="open" x-cloak>
            <div class="scheme-guide-header">
                <strong>{{ $config['title'] }}</strong>
                <button type="button" class="scheme-guide-close" aria-label="Tutup" @click="open = false">×</button>
            </div>
            <div class="scheme-guide-item">
                <p>{{ $config['description'] }}</p>
                <ul>
                    @foreach ($config['items'] as $item)
                        <li><strong>{{ $item['label'] }}</strong> {{ $item['text'] }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </span>
@endif
