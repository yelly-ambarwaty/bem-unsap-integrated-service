@extends('layouts.admin')

@section('title', 'Unggah Surat BEM — Arsip Admin BEM UNSAP')

@section('breadcrumb')
    <li><a href="{{ route('admin.dashboard') }}">Dashboard Admin</a></li>
    <li><a href="{{ route('admin.arsip.index', ['tab' => 'bem']) }}">Arsip Persuratan</a></li>
    <li aria-current="page">Unggah Surat BEM</li>
@endsection

@section('content')
    <div class="dash-page-head">
        <div>
            <span class="eyebrow eyebrow--dark">Arsip Mandiri BEM</span>
            <h1>Unggah Arsip Surat BEM UNSAP</h1>
            <p>
                Simpan salinan surat masuk eksternal maupun surat keluar resmi BEM UNSAP ke repositori arsip privat.
            </p>
        </div>
        <div class="dash-page-head__actions">
            <a href="{{ route('admin.arsip.index', ['tab' => 'bem']) }}" class="btn btn--ghost-dark btn--sm">&larr; Kembali ke Arsip</a>
        </div>
    </div>

    <section class="dash-card" style="max-width: 760px;">
        <div class="dash-card__head">
            <h2>Formulir Arsip Surat Mandiri BEM</h2>
            <span class="badge badge--gold">Dokumen PDF Privat</span>
        </div>

        <form method="POST" action="{{ route('admin.arsip-bem.store') }}" enctype="multipart/form-data" class="admin-form-grid">
            @csrf

            <div class="admin-form-row-2">
                <div class="form-group">
                    <label for="nomor_surat">Nomor Surat *</label>
                    <input
                        id="nomor_surat"
                        name="nomor_surat"
                        type="text"
                        maxlength="120"
                        value="{{ old('nomor_surat') }}"
                        placeholder="Contoh: 015/BEM-UNSAP/XII/2026"
                        required
                    />
                    @error('nomor_surat')
                        <small style="color: var(--error-ink); font-weight: 600;">{{ $message }}</small>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="jenis_arsip">Jenis Arsip *</label>
                    <select id="jenis_arsip" name="jenis_arsip" required>
                        <option value="">-- Pilih Jenis Arsip --</option>
                        @foreach ($archiveTypes as $type)
                            <option value="{{ $type->value }}" @selected(old('jenis_arsip') === $type->value)>
                                {{ $type->value }}
                            </option>
                        @endforeach
                    </select>
                    @error('jenis_arsip')
                        <small style="color: var(--error-ink); font-weight: 600;">{{ $message }}</small>
                    @enderror
                </div>
            </div>

            <div class="form-group">
                <label for="perihal">Perihal Surat *</label>
                <input
                    id="perihal"
                    name="perihal"
                    type="text"
                    maxlength="255"
                    value="{{ old('perihal') }}"
                    placeholder="Contoh: Undangan Rapat Koordinasi Rektorat"
                    required
                />
                @error('perihal')
                    <small style="color: var(--error-ink); font-weight: 600;">{{ $message }}</small>
                @enderror
            </div>

            <div class="form-group">
                <label for="tgl_surat">Tanggal Surat *</label>
                <input
                    id="tgl_surat"
                    name="tgl_surat"
                    type="date"
                    value="{{ old('tgl_surat', now('Asia/Jakarta')->format('Y-m-d')) }}"
                    required
                />
                @error('tgl_surat')
                    <small style="color: var(--error-ink); font-weight: 600;">{{ $message }}</small>
                @enderror
            </div>

            <div class="form-group">
                <label for="file_pdf">Berkas Surat (PDF, Maks. 10 MB) *</label>
                <input
                    id="file_pdf"
                    name="file_pdf"
                    type="file"
                    accept="application/pdf,.pdf"
                    required
                />
                <small style="color: var(--ink-500);">Hanya file berformat .pdf dengan ukuran maksimal 10 MB. File disimpan di penyimpanan privat server.</small>
                @error('file_pdf')
                    <small style="color: var(--error-ink); font-weight: 600;">{{ $message }}</small>
                @enderror
            </div>

            <div class="table-actions">
                <button type="submit" class="btn btn--navy">Simpan ke Arsip BEM</button>
                <a href="{{ route('admin.arsip.index', ['tab' => 'bem']) }}" class="btn btn--ghost-dark">Batal</a>
            </div>
        </form>
    </section>
@endsection
