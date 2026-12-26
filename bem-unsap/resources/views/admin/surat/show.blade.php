@php
    use App\Enums\LetterStatus;

    $activeVersionData = collect($versions)->firstWhere('version', $previewVersion);
@endphp
@extends('layouts.admin')

@section('title', 'Tinjau E-Surat #' . $surat->id_surat . ' — Admin BEM UNSAP')

@section('breadcrumb')
    <li><a href="{{ route('admin.dashboard') }}">Dashboard Admin</a></li>
    <li><a href="{{ route('admin.surat.index') }}">Surat Masuk</a></li>
    <li aria-current="page">{{ $surat->nomor_surat }}</li>
@endsection

@section('content')
    <div class="dash-page-head">
        <div>
            <span class="eyebrow eyebrow--dark">{{ $surat->user?->asal_organisasi ?? 'Ormawa' }}</span>
            <h1>{{ $surat->perihal }}</h1>
            <p>
                Nomor Surat: <strong>{{ $surat->nomor_surat }}</strong> &middot; Versi Terkini: v{{ $surat->current_version }}
            </p>
        </div>
        <div class="dash-page-head__actions">
            <a href="{{ route('admin.surat.index') }}" class="btn btn--ghost-dark btn--sm">
                &larr; Daftar Surat Masuk
            </a>
        </div>
    </div>

    <section class="dash-card" style="margin-bottom: 1.25rem;" aria-labelledby="admin-tracking-title">
        <div class="dash-card__head">
            <div>
                <h2 id="admin-tracking-title">Alur Status Persetujuan E-Surat</h2>
                <small style="color: var(--ink-500);">Tahapan status dokumen dikelola secara berurutan di server</small>
            </div>
            @include('partials.esurat-status-badge', ['status' => $surat->status_terkini])
        </div>

        @include('partials.tracking-flow-bar', [
            'status' => $surat->status_terkini,
            'hadRevision' => $surat->trackingSurat->contains('status_tahapan', LetterStatus::PERLU_REVISI),
        ])
    </section>

    <section class="dash-card" style="margin-bottom: 1.25rem;" aria-labelledby="admin-actions-title">
        <div class="dash-card__head">
            <h2 id="admin-actions-title">Aksi Peninjauan Admin BEM</h2>
            <span class="badge badge--demo">Versi {{ $surat->current_version }}</span>
        </div>

        @if ($surat->status_terkini === LetterStatus::TERKIRIM)
            <p style="margin: 0 0 1rem; font-size: 0.9rem; color: var(--ink-700);">
                Surat berstatus <strong>Terkirim</strong>. Klik tombol di bawah untuk memindahkan status menjadi <strong>Dalam Peninjauan</strong> sebelum memutuskan menyetujui atau meminta revisi.
            </p>
            <form method="POST" action="{{ route('admin.surat.tinjau', $surat) }}">
                @csrf
                <button type="submit" class="btn btn--navy">
                    Mulai Peninjauan Dokumen
                </button>
            </form>
        @elseif ($surat->status_terkini === LetterStatus::DALAM_PENINJAUAN)
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1rem;">
                <form
                    method="POST"
                    action="{{ route('admin.surat.setujui', $surat) }}"
                    enctype="multipart/form-data"
                    data-confirm-badge="Persetujuan Final E-Surat"
                    data-confirm-title="Setujui Surat &amp; Terbitkan PDF?"
                    data-confirm-message="Setujui surat versi {{ $surat->current_version }} dan terbitkan salinan PDF tervalidasi internal? Status Disetujui bersifat final."
                    data-confirm-label="Ya, Setujui &amp; Terbitkan"
                    data-confirm-tone="navy"
                    style="border: 1px solid #9dd8b9; background: var(--success-bg); border-radius: var(--radius-md); padding: 1rem; display: grid; gap: 0.75rem; align-content: start;"
                >
                    @csrf
                    <input type="hidden" name="expected_version" value="{{ $surat->current_version }}" />
                    <h3 style="margin: 0; font-size: 0.96rem; color: var(--success-ink);">Setujui Dokumen (Versi {{ $surat->current_version }})</h3>
                    <p style="margin: 0; font-size: 0.84rem; color: var(--success-ink);">
                        Menerbitkan salinan PDF tervalidasi internal dari versi {{ $surat->current_version }} dengan penanda
                        <strong>VALIDASI DEMONSTRASI &mdash; BUKAN DOKUMEN RESMI</strong>. Salinan asli tetap tersimpan.
                    </p>
                    <div class="form-group">
                        <label for="catatan_bem">Catatan BEM (Opsional, akan terlihat oleh Ormawa)</label>
                        <textarea
                            id="catatan_bem"
                            name="catatan_bem"
                            rows="3"
                            maxlength="2000"
                            placeholder="Contoh: Kami akan menghadiri kegiatan sesuai jadwal..."
                            style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #9dd8b9; border-radius: var(--radius-sm); background: #fff; font: inherit; font-size: 0.88rem;"
                        >{{ old('catatan_bem') }}</textarea>
                        @error('catatan_bem')
                            <small style="color: var(--error-ink); font-weight: 600;">{{ $message }}</small>
                        @enderror
                    </div>
                    <div class="form-group">
                        <label for="file_surat_balasan">Unggah Surat Balasan (Opsional, PDF)</label>
                        <input
                            id="file_surat_balasan"
                            name="file_surat_balasan"
                            type="file"
                            accept="application/pdf,.pdf"
                            style="background: #fff;"
                        />
                        <small style="color: var(--success-ink);">Format PDF, maksimal 10 MB.</small>
                        @error('file_surat_balasan')
                            <small style="color: var(--error-ink); font-weight: 600;">{{ $message }}</small>
                        @enderror
                    </div>
                    <div>
                        <button type="submit" class="btn btn--navy btn--sm">
                            Setujui &amp; Terbitkan PDF Tervalidasi
                        </button>
                    </div>
                </form>

                <form
                    method="POST"
                    action="{{ route('admin.surat.minta-revisi', $surat) }}"
                    style="border: 1px solid rgba(245, 183, 0, 0.6); background: var(--warn-bg); border-radius: var(--radius-md); padding: 1rem; display: grid; gap: 0.75rem;"
                >
                    @csrf
                    <h3 style="margin: 0; font-size: 0.96rem; color: var(--warn-ink);">Minta Revisi ke Ormawa</h3>
                    <div class="form-group">
                        <label for="catatan_revisi">Catatan Permintaan Revisi (Wajib diisi) *</label>
                        <textarea
                            id="catatan_revisi"
                            name="catatan_revisi"
                            rows="3"
                            required
                            minlength="5"
                            maxlength="2000"
                            placeholder="Tuliskan poin perbaikan dokumen secara jelas untuk Ormawa..."
                            style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid rgba(122, 82, 0, 0.3); border-radius: var(--radius-sm); background: #fff; font: inherit; font-size: 0.88rem;"
                        >{{ old('catatan_revisi') }}</textarea>
                    </div>
                    <div>
                        <button type="submit" class="btn btn--gold btn--sm">
                            Kirim Permintaan Revisi
                        </button>
                    </div>
                </form>
            </div>
        @elseif ($surat->status_terkini === LetterStatus::PERLU_REVISI)
            <div class="admin-callout admin-callout--warn" style="margin-bottom: 0;">
                <strong>Menunggu Perbaikan Ormawa:</strong> Surat sedang berada pada tahap <em>Perlu Revisi</em> menunggu unggahan PDF versi terbaru dari organisasi pengaju.
            </div>
        @else
            <div style="border: 1px solid #9dd8b9; background: var(--success-bg); border-radius: var(--radius-md); padding: 1rem;">
                <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 0.85rem;">
                    <div>
                        <strong style="color: var(--success-ink); display: block;">Surat Disetujui (Status Final)</strong>
                        <p style="margin: 0.25rem 0 0; font-size: 0.82rem; color: var(--success-ink);">
                            Disetujui pada {{ $surat->approved_at?->setTimezone('Asia/Jakarta')->format('d M Y H:i') }} WIB
                            oleh {{ $surat->approver?->nama_lengkap ?? 'Admin BEM' }} (Versi {{ $surat->current_version }}).
                        </p>
                        <p style="margin: 0.35rem 0 0; font-size: 0.8rem; font-weight: 700; color: var(--warn-ink);">
                            {{ \App\Services\PdfApprovalService::DEMONSTRATION_DISCLAIMER }}
                        </p>
                    </div>
                    <div class="table-actions">
                        @if ($surat->file_tervalidasi_pdf)
                            <a
                                href="{{ route('admin.surat.approved-document', $surat) }}"
                                target="_blank"
                                rel="noopener"
                                class="btn btn--ghost-dark btn--sm"
                            >
                                Tampilkan PDF Tervalidasi
                            </a>
                            <a
                                href="{{ route('admin.surat.approved-document', [$surat, 'download' => 1]) }}"
                                class="btn btn--navy btn--sm"
                            >
                                Unduh PDF Tervalidasi
                            </a>
                        @endif
                        @if ($surat->file_surat_balasan)
                            <a
                                href="{{ route('admin.surat.balasan', $surat) }}"
                                class="btn btn--gold btn--sm"
                            >
                                Unduh Surat Balasan
                            </a>
                        @endif
                    </div>
                </div>
                @if (! empty($surat->catatan_bem))
                    <div class="admin-callout admin-callout--info" style="margin: 0.85rem 0 0;">
                        <strong>Catatan BEM untuk Ormawa:</strong>
                        <span style="white-space: pre-line;">{{ $surat->catatan_bem }}</span>
                    </div>
                @endif
            </div>
        @endif
    </section>

    <div class="detail-grid">
        <div class="dash-stack">
            <section class="dash-card" aria-labelledby="admin-info-title">
                <div class="dash-card__head">
                    <h2 id="admin-info-title">Informasi Pengajuan</h2>
                </div>
                <dl class="info-kv-grid">
                    <div class="info-kv">
                        <dt>Organisasi Pengaju</dt>
                        <dd>{{ $surat->user?->asal_organisasi ?? '-' }}</dd>
                    </div>
                    <div class="info-kv">
                        <dt>Penanggung Jawab</dt>
                        <dd>{{ $surat->user?->nama_lengkap ?? '-' }}</dd>
                    </div>
                    <div class="info-kv">
                        <dt>Jenis Surat</dt>
                        <dd>{{ $surat->jenis_surat?->value ?? $surat->jenis_surat }}</dd>
                    </div>
                    <div class="info-kv">
                        <dt>Tanggal Pengajuan</dt>
                        <dd>{{ $surat->tgl_pengajuan?->setTimezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</dd>
                    </div>
                </dl>
            </section>

            <section class="dash-card" aria-labelledby="admin-timeline-title">
                <div class="dash-card__head">
                    <h2 id="admin-timeline-title">Riwayat Status &amp; Tracking Surat</h2>
                </div>
                @include('partials.esurat-tracking-list', ['trackingSurat' => $surat->trackingSurat])
            </section>
        </div>

        <section class="dash-card" aria-labelledby="admin-pdf-title">
            <div class="dash-card__head">
                <h2 id="admin-pdf-title">Dokumen PDF (Versi {{ $previewVersion }})</h2>
                <div class="table-actions">
                    @foreach ($versions as $ver)
                        <a
                            href="{{ route('admin.surat.show', [$surat, 'versi' => $ver['version']]) }}"
                            class="btn btn--sm {{ $previewVersion === $ver['version'] ? 'btn--navy' : 'btn--ghost-dark' }}"
                        >
                            v{{ $ver['version'] }}
                        </a>
                    @endforeach
                </div>
            </div>

            @if ($activeVersionData && $activeVersionData['available'])
                <div class="table-actions" style="margin-bottom: 0.75rem;">
                    <a
                        href="{{ route('admin.surat.document', [$surat, $previewVersion]) }}"
                        target="_blank"
                        rel="noopener"
                        class="btn btn--ghost-dark btn--sm"
                    >
                        Buka di Tab Baru
                    </a>
                    <a
                        href="{{ route('admin.surat.document', [$surat, $previewVersion, 'download' => 1]) }}"
                        class="btn btn--navy btn--sm"
                    >
                        Unduh v{{ $previewVersion }}
                    </a>
                </div>
                <div class="pdf-preview-wrap" style="margin-top: 0;">
                    <iframe
                        src="{{ route('admin.surat.document', [$surat, $previewVersion]) }}"
                        title="Tampilan Dokumen PDF Versi {{ $previewVersion }}"
                        class="pdf-embed"
                        style="height: 520px;"
                    ></iframe>
                </div>
            @else
                @include('partials.empty-state', ['message' => 'Berkas dokumen PDF untuk versi ' . $previewVersion . ' tidak ditemukan pada penyimpanan privat.'])
            @endif
        </section>
    </div>
@endsection
