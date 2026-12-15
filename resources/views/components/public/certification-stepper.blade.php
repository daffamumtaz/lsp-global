@props([
    'process' => null,
    'unavailable' => false,
    'preview' => false,
    'copy' => [],
    'headingId' => 'flow-title',
])
@php
    $flowCopy = array_replace([
        'unavailable' => 'Alur asesmen belum dapat dimuat. Silakan muat ulang halaman.',
        'empty' => 'Alur asesmen belum tersedia.',
        'preview_unavailable' => 'Preview tidak dapat dibuka. Tautan mungkin tidak valid atau sudah kedaluwarsa. Buka preview baru dari Filament.',
        'preview' => 'Preview admin · termasuk konten nonaktif · tautan berlaku 10 menit',
    ], $copy);
    $stages = is_array($process['stages'] ?? null) ? array_values($process['stages']) : [];
    $uid = uniqid('stepper-');
@endphp
<div>
    <div class="stepper-heading">
        <h2 id="{{ $headingId }}">{{ $process['title'] ?? 'Alur Sertifikasi Jarak Jauh (SJJ)' }}</h2>
        @if (! empty($process['description']))
            <p>{{ $process['description'] }}</p>
        @endif
    </div>

    @if ($preview && $process !== null)
        <p class="stepper-hint">{{ $flowCopy['preview'] }}</p>
    @endif

    @if ($process !== null)
        @if (count($stages) === 0)
            <p role="status">Tahapan sertifikasi belum tersedia.</p>
        @else
            <div class="stepper" x-data="certificationStepper({{ (int) $stages[0]['id'] }})">
                <ol
                    class="stepper-steps"
                    role="list"
                    aria-label="Tahapan sertifikasi jarak jauh"
                    style="--stage-count: {{ min(count($stages), 6) }};"
                >
                    @foreach ($stages as $index => $stage)
                        @php
                            $stageId = (int) $stage['id'];
                            $panelId = "{$uid}-{$stageId}-detail";
                            $buttonId = "{$uid}-{$stageId}-button";
                            $isFirst = $index === 0;
                        @endphp
                        <li
                            role="listitem"
                            class="stepper-step"
                            data-active="{{ $isFirst ? 'true' : 'false' }}"
                            :data-active="selected === {{ $stageId }} ? 'true' : 'false'"
                        >
                            <button
                                id="{{ $buttonId }}"
                                type="button"
                                class="stepper-step-button"
                                @if ($isFirst) aria-current="step" @endif
                                :aria-current="selected === {{ $stageId }} ? 'step' : null"
                                aria-expanded="{{ $isFirst ? 'true' : 'false' }}"
                                :aria-expanded="selected === {{ $stageId }} ? 'true' : 'false'"
                                aria-controls="{{ $panelId }}"
                                @click="select({{ $stageId }})"
                            >
                                <span class="stepper-marker" aria-hidden="true">{{ $index + 1 }}</span>
                                <span class="stepper-title">
                                    {{ $stage['title'] }}@if ($preview && ! ($stage['isActive'] ?? true)) (Nonaktif)@endif
                                </span>
                            </button>
                            <div
                                id="{{ $panelId }}"
                                role="region"
                                aria-labelledby="{{ $buttonId }}"
                                @if (! $isFirst) hidden @endif
                                :hidden="selected !== {{ $stageId }}"
                                class="stepper-panel"
                            >
                                <p class="stepper-counter">Tahap {{ $index + 1 }} dari {{ count($stages) }}</p>
                                <h3>{{ $stage['title'] }}</h3>
                                @if (! empty($stage['descriptionHtml']))
                                    <div class="stepper-content">{!! $stage['descriptionHtml'] !!}</div>
                                @else
                                    <p class="stepper-plain-text">{{ $stage['description'] ?: 'Detail tahap belum tersedia.' }}</p>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>

                <div class="stepper-closing">
                    <div>
                        <h3>Masih memiliki pertanyaan tentang sertifikasi?</h3>
                        <p>Periksa skema dan persyaratannya sebelum mendaftar. Jika ada yang belum jelas, hubungi tim LSP TIK Global.</p>
                    </div>
                    <div class="stepper-actions">
                        <a href="{{ url('/skema-sertifikasi') }}">Lihat Skema Sertifikasi</a>
                        <a href="{{ url('/kontak') }}">Hubungi Kami</a>
                    </div>
                </div>
            </div>
        @endif
    @else
        <p class="stepper-hint" role="status">
            {{ $unavailable ? ($preview ? $flowCopy['preview_unavailable'] : $flowCopy['unavailable']) : $flowCopy['empty'] }}
        </p>
    @endif
</div>
