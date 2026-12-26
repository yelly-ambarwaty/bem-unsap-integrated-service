@php
    use App\Enums\LetterStatus;

    $current = $status instanceof LetterStatus
        ? $status
        : LetterStatus::tryFrom((string) $status);

    $hadRev = (bool) ($hadRevision ?? false);

    $sentClass = match ($current) {
        LetterStatus::TERKIRIM => 'is-current',
        LetterStatus::DALAM_PENINJAUAN, LetterStatus::PERLU_REVISI, LetterStatus::DISETUJUI => 'is-done',
        default => '',
    };

    $reviewClass = match ($current) {
        LetterStatus::DALAM_PENINJAUAN => 'is-current',
        LetterStatus::DISETUJUI => 'is-done',
        LetterStatus::PERLU_REVISI => 'is-done',
        default => '',
    };

    $revisionClass = match ($current) {
        LetterStatus::PERLU_REVISI => 'is-revision',
        LetterStatus::DISETUJUI => $hadRev ? 'is-done' : 'is-skipped',
        default => $hadRev ? 'is-done' : 'is-skipped',
    };

    $approvedClass = $current === LetterStatus::DISETUJUI ? 'is-done' : '';
@endphp
<div class="tracking-flow" aria-label="Diagram status persetujuan E-Surat">
    <div class="tracking-node {{ $sentClass }}">
        <strong>1. Terkirim</strong>
        <small>Surat masuk ke sistem</small>
    </div>
    <div class="tracking-node {{ $reviewClass }}">
        <strong>2. Dalam Peninjauan</strong>
        <small>Pemeriksaan oleh Admin BEM</small>
    </div>
    <div class="tracking-node {{ $revisionClass }}">
        <strong>3. Perlu Revisi</strong>
        <small>{{ $current === LetterStatus::PERLU_REVISI ? 'Menunggu perbaikan PDF' : ($hadRev ? 'Pernah direvisi' : 'Opsional jika diminta') }}</small>
    </div>
    <div class="tracking-node {{ $approvedClass }}">
        <strong>4. Disetujui</strong>
        <small>{{ $current === LetterStatus::DISETUJUI ? 'Status akhir & PDF tervalidasi' : 'Menunggu persetujuan' }}</small>
    </div>
</div>
