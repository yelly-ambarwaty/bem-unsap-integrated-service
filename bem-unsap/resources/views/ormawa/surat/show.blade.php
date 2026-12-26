@php
    use App\Enums\LetterStatus;

    $latestVersion = collect($versions)->firstWhere('version', $surat->current_version)
        ?? collect($versions)->last();
@endphp
@extends('layouts.ormawa')

@section('title', 'Detail E-Surat #' . $surat->id_surat . ' — BEM UNSAP')

@section('breadcrumb')
    <li><a href="{{ route('ormawa.dashboard') }}">Dashboard</a></li>
    <li><a href="{{ route('ormawa.surat.index') }}">Riwayat Surat</a></li>
    <li aria-current="page">{{ $surat->nomor_surat }}</li>
@endsection

@section('content')
    <div class="dash-page-head">
        <div>
            <span class="eyebrow eyebrow--dark">{{ $surat->jenis_surat?->value ?? $surat->jenis_surat }}</span>
            <h1>{{ $surat->perihal }}</h1>
            <p>Nomor Surat: <strong>{{ $surat->nomor_surat }}</strong> &middot; Versi {{ $surat->current_version }}</p>
        </div>
        <div class="dash-page-head__actions">
            @if ($surat->status_terkini === LetterStatus::PERLU_REVISI)
                <a href="{{ route('ormawa.surat.revise-form', $surat) }}" class="btn btn--navy btn--sm">
                    Unggah Dokumen Revisi
                </a>
            @endif
            <a href="{{ route('ormawa.surat.index') }}" class="btn btn--ghost-dark btn--sm">
                &larr; Kembali ke Riwayat
            </a>
        </div>
    </div>

    <section class="dash-card" style="margin-bottom: 1.25rem;" aria-labelledby="tracking-bar-title">
        <div class="dash-card__head">
            <div>
                <h2 id="tracking-bar-title">Status &amp; Alur Persetujuan</h2>
                <small style="color: var(--ink-500);">Diperbarui sesuai catatan peninjauan Admin BEM</small>
            </div>
            @include('partials.esurat-status-badge', ['status' => $surat->status_terkini])
        </div>

        @include('partials.tracking-flow-bar', [
            'status' => $surat->status_terkini,
            'hadRevision' => $surat->trackingSurat->contains('status_tahapan', LetterStatus::PERLU_REVISI),
        ])

        <p style="margin: 0; font-size: 0.8rem; color: var(--ink-500);">
            Tahap <em>Perlu Revisi</em> hanya dilalui apabila diminta Admin BEM. Setelah berkas revisi diunggah, status kembali ke <em>Terkirim</em> untuk ditinjau ulang.
        </p>
    </section>

    @if ($surat->status_terkini === LetterStatus::PERLU_REVISI)
        <section class="dash-card" style="margin-bottom: 1.25rem; border-left: 4px solid #d97706; background: var(--warn-bg);">
            <div class="dash-card__head" style="margin-bottom: 0.5rem;">
                <h2>Permintaan Revisi dari Admin BEM</h2>
                <a href="{{ route('ormawa.surat.revise-form', $surat) }}" class="btn btn--navy btn--sm">
                    Buka Halaman Revisi PDF
                </a>
            </div>
            <p style="margin: 0; font-size: 0.92rem; color: var(--ink-900);">
                <strong>Catatan Revisi:</strong>
                {{ $latestRevisionNote ?: 'Silakan perbaiki dokumen PDF sesuai arahan Admin BEM.' }}
            </p>
        </section>
    @elseif ($surat->status_terkini === LetterStatus::DISETUJUI)
        <section class="dash-card" style="margin-bottom: 1.25rem; border-left: 4px solid var(--success-ink); background: var(--success-bg);">
            <div class="dash-card__head" style="margin-bottom: 0.5rem;">
                <div>
                    <h2>Surat Telah Disetujui (Status Akhir)</h2>
                    <small style="color: var(--success-ink);">
                        Disetujui pada {{ $surat->approved_at?->setTimezone('Asia/Jakarta')->format('d M Y H:i') }} WIB
                        oleh {{ $surat->approver?->nama_lengkap ?? 'Admin BEM' }} &middot; Versi {{ $surat->current_version }}.
                    </small>
                </div>
                <div class="table-actions">
                    @if ($surat->file_tervalidasi_pdf)
                        <a
                            href="{{ route('ormawa.surat.approved-document', $surat) }}"
                            target="_blank"
                            rel="noopener"
                            class="btn btn--ghost-dark btn--sm"
                        >
                            Lihat Salinan PDF
                        </a>
                        <a
                            href="{{ route('ormawa.surat.approved-document', [$surat, 'download' => 1]) }}"
                            class="btn btn--navy btn--sm"
                        >
                            Unduh PDF Tervalidasi
                        </a>
                    @endif
                    @if ($surat->file_surat_balasan)
                        <a
                            href="{{ route('ormawa.surat.balasan', $surat) }}"
                            class="btn btn--gold btn--sm"
                        >
                            Unduh Surat Balasan
                        </a>
                    @endif
                </div>
            </div>
            <p style="margin: 0; font-size: 0.82rem; color: var(--success-ink);">
                <strong>{{ \App\Services\PdfApprovalService::DEMONSTRATION_DISCLAIMER }}</strong>
            </p>
            @if (! empty($surat->catatan_bem))
                <div class="admin-callout admin-callout--info" role="note" style="margin: 0.85rem 0 0; border-left: 4px solid var(--info-ink); background: var(--info-bg); border-radius: var(--radius-sm); padding: 0.85rem 1rem; color: var(--ink-900); font-size: 0.9rem;">
                    <strong style="color: var(--info-ink); display: block; margin-bottom: 0.25rem;">Catatan dari BEM:</strong>
                    <span style="white-space: pre-line;">{{ $surat->catatan_bem }}</span>
                </div>
            @endif
        </section>
    @endif

    <div class="detail-grid">
        <div class="dash-stack">
            <section class="dash-card" aria-labelledby="info-surat-title">
                <div class="dash-card__head">
                    <h2 id="info-surat-title">Informasi Surat</h2>
                </div>
                <dl class="info-kv-grid">
                    <div class="info-kv">
                        <dt>Nomor Surat</dt>
                        <dd>{{ $surat->nomor_surat }}</dd>
                    </div>
                    <div class="info-kv">
                        <dt>Jenis Surat</dt>
                        <dd>{{ $surat->jenis_surat?->value ?? $surat->jenis_surat }}</dd>
                    </div>
                    <div class="info-kv">
                        <dt>Organisasi Pengaju</dt>
                        <dd>{{ $surat->user?->asal_organisasi ?? '-' }}</dd>
                    </div>
                    <div class="info-kv">
                        <dt>Tanggal Pengajuan</dt>
                        <dd>{{ $surat->tgl_pengajuan?->setTimezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</dd>
                    </div>
                    <div class="info-kv">
                        <dt>Versi Dokumen Aktif</dt>
                        <dd>Versi {{ $surat->current_version }}</dd>
                    </div>
                    <div class="info-kv">
                        <dt>Status Terkini</dt>
                        <dd>@include('partials.esurat-status-badge', ['status' => $surat->status_terkini])</dd>
                    </div>
                </dl>
            </section>

            <section class="dash-card" aria-labelledby="timeline-title">
                <div class="dash-card__head">
                    <h2 id="timeline-title">Riwayat Status &amp; Tracking Surat</h2>
                </div>
                @include('partials.esurat-tracking-list', ['trackingSurat' => $surat->trackingSurat])
            </section>
        </div>

        <div class="dash-stack">
            <section class="dash-card" aria-labelledby="preview-active-title">
                <div class="dash-card__head">
                    <h2 id="preview-active-title">Pratinjau Dokumen Aktif</h2>
                    @if ($latestVersion && $latestVersion['available'])
                        <a
                            href="{{ route('ormawa.surat.document', [$surat, $latestVersion['version'], 'download' => 1]) }}"
                            class="btn btn--ghost-dark btn--sm"
                        >
                            Unduh v{{ $latestVersion['version'] }}
                        </a>
                    @endif
                </div>
                @if ($latestVersion && $latestVersion['available'])
                    <div class="pdf-preview-wrap" style="margin-top: 0;">
                        <iframe
                            src="{{ route('ormawa.surat.document', [$surat, $latestVersion['version']]) }}"
                            class="pdf-embed"
                            title="Pratinjau Dokumen PDF E-Surat"
                        ></iframe>
                    </div>
                @else
                    @include('partials.empty-state', ['message' => 'Berkas pratinjau tidak tersedia pada penyimpanan privat.'])
                @endif
            </section>

            <section class="dash-card" aria-labelledby="versions-title">
                <div class="dash-card__head">
                    <h2 id="versions-title">Versi Dokumen PDF Tersimpan</h2>
                </div>
                <div class="version-list">
                    @foreach ($versions as $ver)
                        <div class="version-row">
                            <div>
                                <strong style="display: block; font-size: 0.86rem; color: var(--navy-900);">{{ $ver['label'] }}</strong>
                                <small style="font-size: 0.76rem; color: var(--ink-500);">
                                    {{ $ver['timestamp']?->setTimezone('Asia/Jakarta')->format('d M Y H:i') }} WIB
                                </small>
                            </div>
                            <div class="table-actions">
                                @if ($ver['available'])
                                    <a
                                        href="{{ route('ormawa.surat.document', [$surat, $ver['version']]) }}"
                                        target="_blank"
                                        rel="noopener"
                                        class="btn btn--ghost-dark btn--sm"
                                    >
                                        Lihat
                                    </a>
                                    <a
                                        href="{{ route('ormawa.surat.document', [$surat, $ver['version'], 'download' => 1]) }}"
                                        class="btn btn--navy btn--sm"
                                    >
                                        Unduh
                                    </a>
                                @else
                                    <span style="font-size: 0.78rem; color: var(--error-ink);">Tidak tersedia</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>
    </div>
@endsection
