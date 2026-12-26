@php
    $maxMb = round(\App\Rules\ValidPdfDocument::effectiveMaxBytes() / (1024 * 1024), 2);
@endphp
@extends('layouts.ormawa')

@section('title', 'Ajukan E-Surat Baru — BEM UNSAP')

@section('breadcrumb')
    <li><a href="{{ route('ormawa.dashboard') }}">Dashboard</a></li>
    <li aria-current="page">Ajukan E-Surat</li>
@endsection

@section('content')
    <div class="dash-page-head">
        <div>
            <span class="eyebrow eyebrow--dark">{{ auth()->user()->asal_organisasi ?? 'Organisasi Mahasiswa' }}</span>
            <h1>Ajukan E-Surat Baru</h1>
            <p>
                Lengkapi metadata pengajuan surat untuk BEM UNSAP dan unggah berkas dokumen resmi berformat PDF (maksimal {{ $maxMb }} MB).
            </p>
        </div>
        <div class="dash-page-head__actions">
            <a href="{{ route('ormawa.surat.index') }}" class="btn btn--ghost-dark btn--sm">&larr; Riwayat Surat</a>
        </div>
    </div>

    <div class="ormawa-form-layout">
        <section class="dash-card" aria-labelledby="form-pengajuan-title">
            <div class="dash-card__head">
                <h2 id="form-pengajuan-title">Formulir Pengajuan Surat</h2>
            </div>

            <form
                method="POST"
                action="{{ route('ormawa.surat.store') }}"
                enctype="multipart/form-data"
                class="ormawa-form"
            >
                @csrf

                <div class="form-group">
                    <label for="org_pengaju">Organisasi Pengaju</label>
                    <input
                        type="text"
                        id="org_pengaju"
                        class="readonly-field"
                        value="{{ auth()->user()->asal_organisasi ?? '-' }}"
                        readonly
                    />
                </div>

                <div class="form-group">
                    <label for="nomor_surat">Nomor Surat *</label>
                    <input
                        id="nomor_surat"
                        name="nomor_surat"
                        type="text"
                        value="{{ old('nomor_surat') }}"
                        maxlength="120"
                        placeholder="Contoh: 018/ORM-SI/XII/2026"
                        required
                    />
                </div>

                <div class="form-group">
                    <label for="jenis_surat">Jenis Surat *</label>
                    <select id="jenis_surat" name="jenis_surat" required>
                        <option value="">-- Pilih Jenis Surat --</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->value }}" @selected(old('jenis_surat') === $category->value)>
                                {{ $category->value }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label for="perihal">Perihal Surat *</label>
                    <textarea
                        id="perihal"
                        name="perihal"
                        rows="3"
                        maxlength="255"
                        placeholder="Tuliskan perihal surat secara singkat dan jelas"
                        required
                    >{{ old('perihal') }}</textarea>
                </div>

                <div
                    class="form-group"
                    data-pdf-picker
                    data-pdf-preview-frame="pdf-preview-frame"
                    data-pdf-preview-empty="pdf-preview-empty"
                    data-pdf-preview-wrap="pdf-preview-wrap"
                >
                    <label for="file_surat_pdf">Dokumen Surat (PDF, Maksimal {{ $maxMb }} MB) *</label>
                    <div class="dropzone" data-pdf-dropzone>
                        <strong>Seret berkas PDF ke area ini</strong>
                        <p>atau pilih dokumen PDF asli dari perangkat Anda (.pdf, maksimal {{ $maxMb }} MB)</p>
                        <input
                            id="file_surat_pdf"
                            name="file_surat_pdf"
                            type="file"
                            accept="application/pdf,.pdf"
                            required
                            class="sr-only"
                        />
                        <button type="button" class="btn btn--ghost-dark btn--sm" data-pdf-pick>
                            Pilih Berkas PDF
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
                    <button type="submit" class="btn btn--navy">
                        Kirim Pengajuan E-Surat
                    </button>
                    <a href="{{ route('ormawa.dashboard') }}" class="btn btn--ghost-dark">Batal</a>
                </div>
            </form>
        </section>

        <div class="dash-stack">
            <section class="dash-card" aria-labelledby="preview-title">
                <div class="dash-card__head">
                    <h2 id="preview-title">Tampilan Dokumen PDF</h2>
                </div>
                <div id="pdf-preview-empty" class="empty-state empty-state--compact">
                    <p>Tampilan PDF akan muncul di sini setelah Anda memilih berkas dari perangkat.</p>
                </div>
                <div class="pdf-preview-wrap" id="pdf-preview-wrap" hidden>
                    <iframe id="pdf-preview-frame" class="pdf-embed" title="Tampilan berkas PDF yang dipilih"></iframe>
                </div>
            </section>

            <section class="dash-card" aria-labelledby="ketentuan-esurat-title">
                <div class="dash-card__head">
                    <h2 id="ketentuan-esurat-title">Catatan Pengajuan</h2>
                </div>
                <ul class="check-list-clean">
                    <li>Pengajuan ini khusus untuk surat yang ditujukan kepada BEM UNSAP (Undangan, Pemberitahuan, atau Peminjaman Barang/Inventaris BEM).</li>
                    <li>Untuk peminjaman ruangan perkuliahan/aula fakultas, gunakan menu <a href="{{ route('public.template.index') }}" class="card-link">Pusat Informasi &amp; Panduan</a> dan ajukan langsung ke fakultas terkait.</li>
                    <li>Validasi integritas berkas PDF dilakukan penuh di server saat pengiriman. Status awal surat otomatis ditetapkan menjadi Terkirim.</li>
                </ul>
            </section>
        </div>
    </div>
@endsection
