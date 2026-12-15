@php
    use App\Filament\Pages\History;

    $subjectType = History::subjectTypeLabel($record->subject_type);
    $subjectName = History::subjectName($record);
    $eventLabel = History::eventLabel($record->event);
    $eventColor = History::eventColor($record->event);
@endphp

<div class="history-detail">
    <dl class="history-detail-meta">
        <div>
            <dt>Waktu</dt>
            <dd>
                {{ $record->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                @if ($record->created_at)
                    <span class="history-detail-sub">{{ $record->created_at->locale('id')->diffForHumans() }}</span>
                @endif
            </dd>
        </div>

        <div>
            <dt>Pelaku</dt>
            <dd>
                {{ $record->causer?->name ?? 'Sistem' }}
                <span class="history-detail-sub">{{ $record->causer ? 'Admin' : 'Otomatis Sistem' }}</span>
            </dd>
        </div>

        <div>
            <dt>Aksi</dt>
            <dd>
                <x-filament::badge :color="$eventColor">{{ $eventLabel }}</x-filament::badge>
            </dd>
        </div>

        <div>
            <dt>Target</dt>
            <dd>
                {{ $subjectType !== '' ? $subjectType : '—' }}
                @if (filled($subjectName))
                    <span class="history-detail-sub">{{ $subjectName }}</span>
                @endif
            </dd>
        </div>
    </dl>

    <div class="history-detail-section">
        <h3>Rincian Perubahan</h3>
        @if (count($rows) > 0)
            <div class="history-diff-list">
                @foreach ($rows as $row)
                    <div class="history-diff-item">
                        <div class="history-diff-field">{{ $row['field'] }}</div>
                        <div class="history-diff-values">
                            <div class="history-diff-box history-diff-before">
                                <span class="history-diff-label">Sebelum</span>
                                <div>{{ $row['before'] }}</div>
                            </div>
                            <div class="history-diff-box history-diff-after">
                                <span class="history-diff-label">Sesudah</span>
                                <div>{{ $row['after'] }}</div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <p class="content-empty">Tidak ada perbedaan atribut yang tercatat.</p>
        @endif
    </div>

    @if (count($extras) > 0)
        <div class="history-detail-section">
            <h3>Informasi Tambahan</h3>
            <div class="history-extra-list">
                @foreach ($extras as $extra)
                    <div class="history-extra-item">
                        <strong>{{ $extra['label'] }}</strong>
                        <pre>{{ $extra['value'] }}</pre>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
