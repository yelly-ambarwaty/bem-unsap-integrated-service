@extends('layouts.admin')

@section('title', 'Sunting Pusat Informasi & Panduan — Admin BEM UNSAP')

@section('breadcrumb')
    <li><a href="{{ route('admin.dashboard') }}">Dashboard Admin</a></li>
    <li><a href="{{ route('admin.template.index') }}">Pusat Informasi &amp; Panduan</a></li>
    <li aria-current="page">{{ $info->nama_fakultas }}</li>
@endsection

@section('content')
    <div class="dash-page-head">
        <div>
            <span class="eyebrow eyebrow--dark">Sunting Pusat Informasi &amp; Panduan</span>
            <h1>{{ $info->nama_fakultas }}</h1>
        </div>
        <div class="dash-page-head__actions">
            <a href="{{ route('admin.template.index') }}" class="btn btn--ghost-dark btn--sm">&larr; Kembali</a>
        </div>
    </div>

    <section class="dash-card" style="max-width: 780px;">
        <form method="POST" action="{{ route('admin.template.update', $info) }}" enctype="multipart/form-data" class="admin-form-grid">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label for="nama_fakultas">Nama Fakultas / Unit Pengelola *</label>
                <input
                    id="nama_fakultas"
                    name="nama_fakultas"
                    type="text"
                    value="{{ old('nama_fakultas', $info->nama_fakultas) }}"
                    required
                />
            </div>

            <div class="form-group">
                <label for="judul_template">Judul Template Surat Peminjaman *</label>
                <input
                    id="judul_template"
                    name="judul_template"
                    type="text"
                    value="{{ old('judul_template', $info->judul_template) }}"
                    required
                />
            </div>

            <div class="form-group">
                <label for="ketentuan_umum">Ketentuan Umum Peminjaman *</label>
                <textarea id="ketentuan_umum" name="ketentuan_umum" rows="5" required>{{ old('ketentuan_umum', $info->ketentuan_umum) }}</textarea>
            </div>

            <div style="padding: 0.85rem 1rem; border: 1px solid var(--border-200); border-radius: var(--radius-sm); background: var(--navy-50); display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 0.75rem;">
                <span style="font-size: 0.85rem; color: var(--ink-700);">
                    Format berkas saat ini: <strong style="text-transform: uppercase;">{{ pathinfo($info->file_template_surat, PATHINFO_EXTENSION) }}</strong>
                </span>
                <a href="{{ route('admin.template.download', $info) }}" class="btn btn--ghost-dark btn--sm">
                    Unduh Berkas Saat Ini
                </a>
            </div>

            <div class="form-group">
                <label for="file_template_surat">Ganti Berkas Template (Opsional, .docx tanpa makro atau .pdf, maks. 10 MB)</label>
                <input
                    id="file_template_surat"
                    name="file_template_surat"
                    type="file"
                    accept=".docx,.pdf,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                />
            </div>

            <label class="checkbox-row">
                <input type="hidden" name="is_published" value="0" />
                <input type="checkbox" name="is_published" value="1" @checked((bool) old('is_published', (bool) $info->is_published)) />
                <span>Terbitkan di portal publik</span>
            </label>

            <div class="table-actions">
                <button type="submit" class="btn btn--navy">Simpan Perubahan</button>
                <a href="{{ route('admin.template.index') }}" class="btn btn--ghost-dark">Batal</a>
            </div>
        </form>
    </section>
@endsection
