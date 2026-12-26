@extends('layouts.admin')

@section('title', 'Profil Admin BEM — BEM UNSAP')

@section('breadcrumb')
    <li><a href="{{ route('admin.dashboard') }}">Dashboard Admin</a></li>
    <li aria-current="page">Profil Admin</li>
@endsection

@section('content')
    <div class="dash-page-head">
        <div>
            <span class="eyebrow eyebrow--dark">Pengaturan Akun Internal</span>
            <h1>Profil Admin BEM UNSAP</h1>
            <p>
                Perbarui nama petugas sekretariat dan kata sandi akun pada profil internal. Email sistem, peran otorisasi, dan status akun dikelola secara ketat di server.
            </p>
        </div>
    </div>

    <div class="profile-layout">
        <section class="dash-card" aria-labelledby="admin-profile-title">
            <div class="dash-card__head">
                <h2 id="admin-profile-title">Informasi Petugas Admin BEM</h2>
            </div>

            <form method="POST" action="{{ route('admin.profil.update') }}" class="admin-form-grid">
                @csrf
                @method('PATCH')

                <div class="form-group">
                    <label for="nama_lengkap">Nama Tampil Petugas Admin (Dapat Diubah) *</label>
                    <input
                        type="text"
                        id="nama_lengkap"
                        name="nama_lengkap"
                        value="{{ old('nama_lengkap', $account->nama_lengkap) }}"
                        required
                        minlength="3"
                        maxlength="150"
                    />
                </div>

                <div class="form-group">
                    <label for="asal_organisasi">Organisasi / Unit</label>
                    <input
                        type="text"
                        id="asal_organisasi"
                        class="readonly-field"
                        value="{{ $account->asal_organisasi ?? 'BEM UNSAP' }}"
                        readonly
                    />
                </div>

                <div class="form-group">
                    <label for="email">Email Sistem</label>
                    <input
                        type="email"
                        id="email"
                        class="readonly-field"
                        value="{{ $account->email }}"
                        readonly
                    />
                </div>

                <div class="form-group">
                    <label for="nama_role">Peran Akses</label>
                    <input
                        type="text"
                        id="nama_role"
                        class="readonly-field"
                        value="Admin BEM"
                        readonly
                    />
                </div>

                <div class="form-group">
                    <label for="is_active_label">Status Akun</label>
                    <input
                        type="text"
                        id="is_active_label"
                        class="readonly-field"
                        value="{{ $account->is_active ? 'Aktif' : 'Nonaktif' }}"
                        readonly
                    />
                </div>

                <div class="table-actions">
                    <button type="submit" class="btn btn--navy">Simpan Nama Petugas</button>
                </div>
            </form>
        </section>

        <div style="display: grid; gap: 1.25rem;">
            @include('partials.change-password-card', [
                'action' => route('admin.profil.password'),
                'formClass' => 'admin-form-grid',
            ])

            <section class="dash-card" aria-labelledby="admin-sec-note">
                <div class="dash-card__head">
                    <h2 id="admin-sec-note">Keamanan Otorisasi Admin</h2>
                </div>
                <p style="margin: 0 0 0.85rem; font-size: 0.9rem; color: var(--ink-700);">
                    Peran Admin BEM tidak dapat diubah atau dihapus melalui antarmuka untuk mencegah eskalasi hak akses maupun kehilangan jejak audit validasi dokumen. Anda dapat mengganti kata sandi akun Anda sendiri di sini untuk menjaga keamanan akses admin.
                </p>
                <div class="admin-callout admin-callout--info" style="margin-bottom: 0;">
                    <strong>Perlindungan Audit:</strong> Nama petugas yang diperbarui langsung digunakan pada log aktivitas peninjauan berikutnya.
                </div>
            </section>
        </div>
    </div>
@endsection
