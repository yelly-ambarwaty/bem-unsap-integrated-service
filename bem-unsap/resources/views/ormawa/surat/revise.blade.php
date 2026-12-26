@php
    $maxMb = round(\App\Rules\ValidPdfDocument::effectiveMaxBytes() / (1024 * 1024), 2);
@endphp
@extends('layouts.ormawa')

@section('title', 'Revisi E-Surat #' . $surat->id_surat . ' — BEM UNSAP')

@section('breadcrumb')
    <li><a href="{{ route('ormawa.dashboard') }}">Dashboard</a></li>
    <li><a href="{{ route('ormawa.surat.index') }}">Riwayat Surat</a></li>
    <li><a href="{{ route('ormawa.surat.show', $surat) }}">{{ $surat->nomor_surat }}</a></li>
    <li aria-current="page">Unggah Revisi</li>
@endsection

@section('content')
    <div class="dash-page-head">
        <div>
            <span class="eyebrow eyebrow--dark">{{ auth()->user()->asal_organisasi ?? 'Organisasi Mahasiswa' }}</span>
            <h1>Unggah Dokumen Revisi E-Surat</h1>
            <p>
                Perbarui berkas PDF sesuai catatan perbaikan Admin BEM. Versi dokumen sebelumnya tetap tersimpan aman di riwayat.
            </p>
        </div>
        <div class="dash-page-head__actions">
            <a href="{{ route('ormawa.surat.show', $surat) }}" class="btn btn--ghost-dark btn--sm">&larr; Kembali ke Detail</a>
        </div>
    </div>

    @if (! $canRevise)
        <section class="dash-card">
            <div class="empty-state">
                <h3>Revisi Tidak Dapat Dilakukan</h3>
                <p>
                    Surat ini saat ini berstatus <strong>{{ $surat->status_terkini?->value ?? $surat->status_terkini }}</strong>. Unggah revisi hanya diizinkan ketika surat berstatus <strong>Perlu Revisi</strong>.
                </p>
                <a href="{{ route('ormawa.surat.show', $surat) }}" class="btn btn--navy btn--sm">Lihat Detail Surat</a>
            </div>
        </section>
    @else
        <div class="ormawa-form-layout">
            <section class="dash-card" aria-labelledby="rev-form-title">
                <div class="dash-card__head">
                    <h2 id="rev-form-title">Unggah PDF Versi Perbaikan</h2>
                    <span class="badge badge--demo">Versi {{ $surat->current_version + 1 }}</span>
                </div>

                <div class="revision-item" style="margin-bottom: 1rem;">
                    <strong>Catatan Revisi Terbaru Admin BEM</strong>
                    <p style="margin: 0.35rem 0 0;">
                        {{ $latestRevisionNote ?: 'Silakan perbaiki berkas PDF sesuai arahan Admin BEM.' }}
                    </p>
                </div>

                <form
                    method="POST"
                    action="{{ route('ormawa.surat.revise', $surat) }}"
                    enctype="multipart/form-data"
                    class="ormawa-form"
                >
                    @csrf

                    <div
                        class="form-group"
                        data-pdf-picker
                        data-pdf-preview-frame="rev-preview-frame"
                        data-pdf-preview-empty="rev-preview-empty"
                        data-pdf-preview-wrap="rev-preview-wrap"
                    >
                        <label for="file_revisi_pdf">Berkas PDF Perbaikan (Maksimal {{ $maxMb }} MB) *</label>
                        <div class="dropzone" data-pdf-dropzone>
                            <strong>Seret berkas PDF perbaikan ke area ini</strong>
                            <p>atau pilih berkas PDF terbaru dari perangkat Anda (.pdf, maksimal {{ $maxMb }} MB)</p>
                            <input
                                id="file_revisi_pdf"
                                name="file_revisi_pdf"
                                type="file"
                                accept="application/pdf,.pdf"
                                required
                                class="sr-only"
                            />
                            <button type="button" class="btn btn--ghost-dark btn--sm" data-pdf-pick>
                                Pilih Berkas PDF Revisi
                            </button>
                        </div>

                        <div class="file-selected-box" data-pdf-selected hidden>
                            <div class="file-selected-box__meta">
                                <strong data-pdf-filename>-</strong>
                                <small data-pdf-filesize>-</small>
                            </div>
                            <div class="table-actions">
                                <button type="button" class="btn btn--ghost-dark btn--sm" data-pdf-replace>Ganti</button>
                                <button type="button" class="btn btn--ghost-dark btn--sm" data-pdf-remove>Hapus</button>
                            </div>
                        </div>
                    </div>

                    <div class="faculty-actions">
                        <button type="submit" class="btn btn--navy">Kirim Ulang Dokumen Revisi</button>
                        <a href="{{ route('ormawa.surat.show', $surat) }}" class="btn btn--ghost-dark">Batal</a>
                    </div>
                </form>
            </section>

            <div class="dash-stack">
                <section class="dash-card" aria-labelledby="rev-orig-title">
                    <div class="dash-card__head">
                        <h2 id="rev-orig-title">Ringkasan Surat Awal</h2>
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
                        <div class="info-kv" style="grid-column: 1 / -1;">
                            <dt>Perihal</dt>
                            <dd>{{ $surat->perihal }}</dd>
                        </div>
                    </dl>

                    <h3 class="subsection-title" style="margin-top: 1.15rem; margin-bottom: 0.65rem; font-size: 0.94rem;">
                        Versi Dokumen Sebelumnya
                    </h3>
                    <div class="version-list">
                        @foreach ($versions as $ver)
                            <div class="version-row">
                                <div>
                                    <strong style="display: block; font-size: 0.85rem;">{{ $ver['label'] }}</strong>
                                    <small style="color: var(--ink-500);">{{ $ver['timestamp']?->setTimezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</small>
                                </div>
                                @if ($ver['available'])
                                    <a
                                        href="{{ route('ormawa.surat.document', [$surat, $ver['version']]) }}"
                                        target="_blank"
                                        rel="noopener"
                                        class="btn btn--ghost-dark btn--sm"
                                    >
                                        Lihat
                                    </a>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </section>

                <section class="dash-card" aria-labelledby="rev-preview-title">
                    <div class="dash-card__head">
                        <h2 id="rev-preview-title">Tampilan PDF Revisi</h2>
                    </div>
                    <div id="rev-preview-empty" class="empty-state empty-state--compact">
                        <p>Pilih berkas PDF perbaikan untuk memeriksa dokumen sebelum dikirim ulang.</p>
                    </div>
                    <div class="pdf-preview-wrap" id="rev-preview-wrap" hidden>
                        <iframe id="rev-preview-frame" class="pdf-embed" title="Pratinjau PDF Revisi"></iframe>
                    </div>
                </section>
            </div>
        </div>
    @endif
@endsection
