@extends('layouts.admin')

@section('title', 'Tambah Akun Ormawa — Admin BEM UNSAP')

@section('breadcrumb')
    <li><a href="{{ route('admin.dashboard') }}">Dashboard Admin</a></li>
    <li><a href="{{ route('admin.akun.index') }}">Akun Ormawa</a></li>
    <li aria-current="page">Tambah Akun</li>
@endsection

@section('content')
    <div class="dash-page-head">
        <div>
            <span class="eyebrow eyebrow--dark">Akun Ormawa Baru</span>
            <h1>Tambah Akun Pengurus Ormawa</h1>
            <p>Buat akun resmi untuk HIMA atau UKM di lingkungan Universitas Sebelas April.</p>
        </div>
        <div class="dash-page-head__actions">
            <a href="{{ route('admin.akun.index') }}" class="btn btn--ghost-dark btn--sm">&larr; Kembali</a>
        </div>
    </div>

    <section class="dash-card" style="max-width: 720px;">
        <form method="POST" action="{{ route('admin.akun.store') }}" class="admin-form-grid">
            @csrf

            <div class="form-group">
                <label for="nama_lengkap">Nama Lengkap Pengurus *</label>
                <input id="nama_lengkap" name="nama_lengkap" type="text" value="{{ old('nama_lengkap') }}" required />
            </div>

            <div class="form-group">
                <label for="asal_organisasi">Asal Organisasi (HIMA / UKM) *</label>
                <input
                    id="asal_organisasi"
                    name="asal_organisasi"
                    type="text"
                    value="{{ old('asal_organisasi') }}"
                    placeholder="Contoh: HIMA Informatika"
                    required
                />
            </div>

            <div class="form-group">
                <label for="email">Email Akun *</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required />
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
                <div class="form-group">
                    <label for="password">Kata Sandi Awal (Min. 8 karakter) *</label>
                    <input id="password" name="password" type="password" required minlength="8" />
                </div>
                <div class="form-group">
                    <label for="password_confirmation">Konfirmasi Kata Sandi *</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" />
                </div>
            </div>

            <label class="checkbox-row">
                <input type="hidden" name="is_active" value="0" />
                <input type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', true)) />
                <span>Akun langsung aktif untuk login</span>
            </label>

            <div class="table-actions">
                <button type="submit" class="btn btn--navy">Simpan Akun Ormawa</button>
                <a href="{{ route('admin.akun.index') }}" class="btn btn--ghost-dark">Batal</a>
            </div>
        </form>
    </section>
@endsection
