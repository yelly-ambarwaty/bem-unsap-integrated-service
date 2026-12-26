@php
    use App\Enums\LetterStatus;

    $statusValue = $status instanceof LetterStatus ? $status->value : (string) $status;
    $badgeClass = match ($statusValue) {
        LetterStatus::TERKIRIM->value => 'status-badge--sent',
        LetterStatus::DALAM_PENINJAUAN->value => 'status-badge--review',
        LetterStatus::PERLU_REVISI->value => 'status-badge--revision',
        LetterStatus::DISETUJUI->value => 'status-badge--approved',
        default => '',
    };
@endphp
<span class="status-badge {{ $badgeClass }}">{{ $statusValue }}</span>
