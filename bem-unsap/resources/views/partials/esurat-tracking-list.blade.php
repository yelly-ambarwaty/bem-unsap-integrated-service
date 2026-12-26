@php
    use App\Enums\LetterStatus;
@endphp
<ol class="timeline">
    @forelse ($trackingSurat as $item)
        @php
            $stage = $item->status_tahapan instanceof LetterStatus
                ? $item->status_tahapan
                : LetterStatus::tryFrom((string) $item->status_tahapan);

            $itemModifier = match ($stage) {
                LetterStatus::PERLU_REVISI => 'timeline-item--revision',
                LetterStatus::DISETUJUI => 'timeline-item--approved',
                default => '',
            };
        @endphp
        <li class="timeline-item {{ $itemModifier }}">
            <div class="timeline-item__top">
                <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                    @include('partials.esurat-status-badge', ['status' => $item->status_tahapan])
                    <strong style="font-size: 0.8rem; color: var(--navy-900);">Versi {{ $item->versi }}</strong>
                </div>
                <time class="timeline-item__time">
                    {{ $item->waktu_update?->setTimezone('Asia/Jakarta')->format('d M Y H:i') }} WIB
                </time>
            </div>
            <p class="timeline-item__desc">{{ $item->aksi }}</p>
            <p class="timeline-item__actor">
                Aktor:
                {{ $item->actor?->asal_organisasi ? ($item->actor->nama_lengkap . ' — ' . $item->actor->asal_organisasi) : ($item->actor?->nama_lengkap ?? '-') }}
            </p>
            @if ($item->catatan_revisi)
                <div class="timeline-note">
                    <strong>Catatan Revisi:</strong> {{ $item->catatan_revisi }}
                </div>
            @endif
        </li>
    @empty
        <li>
            @include('partials.empty-state', ['message' => 'Belum ada riwayat tracking tercatat.'])
        </li>
    @endforelse
</ol>
