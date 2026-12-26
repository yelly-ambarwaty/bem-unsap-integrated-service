@extends('layouts.admin')

@section('title', 'Tambah Pusat Informasi & Panduan — Admin BEM UNSAP')

@section('breadcrumb')
    <li><a href="{{ route('admin.dashboard') }}">Dashboard Admin</a></li>
    <li><a href="{{ route('admin.template.index') }}">Pusat Informasi &amp; Panduan</a></li>
    <li aria-current="page">Tambah Template</li>
@endsection

@section('content')
    <div class="dash-page-head">
        <div>
            <span class="eyebrow eyebrow--dark">Direktori Fakultas</span>
            <h1>Tambah Pusat Informasi &amp; Panduan</h1>
            <p>Unggah dokumen template (.docx tanpa makro atau .pdf, maks. 10 MB) beserta ketentuan peminjaman ruangan fakultas.</p>
        </div>
        <div class="dash-page-head__actions">
            <a href="{{ route('admin.template.index') }}" class="btn btn--ghost-dark btn--sm">&larr; Kembali</a>
        </div>
    </div>

    <section class="dash-card" style="max-width: 780px;">
        <form method="POST" action="{{ route('admin.template.store') }}" enctype="multipart/form-data" class="admin-form-grid">
            @csrf

            <div class="form-group">
                <label for="nama_fakultas">Nama Fakultas / Unit Pengelola *</label>
                <input
                    id="nama_fakultas"
                    name="nama_fakultas"
                    type="text"
                    value="{{ old('nama_fakultas') }}"
                    placeholder="Contoh: Fakultas Teknologi Informasi (FTI)"
                    required
                />
            </div>

            <div class="form-group">
                <label for="judul_template">Judul Template Surat Peminjaman *</label>
                <input
                    id="judul_template"
                    name="judul_template"
                    type="text"
                    value="{{ old('judul_template') }}"
                    placeholder="Contoh: Format Surat Peminjaman Ruang Kuliah / Lab FTI"
                    required
                />
            </div>

            <div class="form-group">
                <label for="ketentuan_umum">Ketentuan Umum Peminjaman *</label>
                <textarea id="ketentuan_umum" name="ketentuan_umum" rows="5" required>{{ old('ketentuan_umum') }}</textarea>
            </div>

            <div class="form-group">
                <label for="file_template_surat">Berkas Template (.docx tanpa makro atau .pdf, maks. 10 MB) *</label>
                <input
                    id="file_template_surat"
                    name="file_template_surat"
                    type="file"
                    required
                    accept=".docx,.pdf,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                />
            </div>

            <label class="checkbox-row">
                <input type="hidden" name="is_published" value="0" />
                <input type="checkbox" name="is_published" value="1" @checked((bool) old('is_published', true)) />
                <span>Terbitkan di portal publik</span>
            </label>

            <div class="table-actions">
                <button type="submit" class="btn btn--navy">Simpan Template</button>
                <a href="{{ route('admin.template.index') }}" class="btn btn--ghost-dark">Batal</a>
            </div>
        </form>
    </section>
@endsection
