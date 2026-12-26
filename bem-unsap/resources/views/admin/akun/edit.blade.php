@extends('layouts.admin')

@section('title', 'Sunting Akun Ormawa — Admin BEM UNSAP')

@section('breadcrumb')
    <li><a href="{{ route('admin.dashboard') }}">Dashboard Admin</a></li>
    <li><a href="{{ route('admin.akun.index') }}">Akun Ormawa</a></li>
    <li aria-current="page">{{ $account->asal_organisasi }}</li>
@endsection

@section('content')
    <div class="dash-page-head">
        <div>
            <span class="eyebrow eyebrow--dark">Sunting Akun Ormawa</span>
            <h1>{{ $account->asal_organisasi }}</h1>
            <p>Riwayat E-Surat tersimpan: <strong>{{ $letterCount }} surat</strong></p>
        </div>
        <div class="dash-page-head__actions">
            <a href="{{ route('admin.akun.index') }}" class="btn btn--ghost-dark btn--sm">&larr; Daftar Akun</a>
        </div>
    </div>

    <div class="profile-layout">
        <section class="dash-card" aria-labelledby="edit-akun-title">
            <div class="dash-card__head">
                <h2 id="edit-akun-title">Perbarui Data Akun</h2>
            </div>

            <form method="POST" action="{{ route('admin.akun.update', $account) }}" class="admin-form-grid">
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label for="nama_lengkap">Nama Lengkap Pengurus *</label>
                    <input
                        id="nama_lengkap"
                        name="nama_lengkap"
                        type="text"
                        value="{{ old('nama_lengkap', $account->nama_lengkap) }}"
                        required
                    />
                </div>

                <div class="form-group">
                    <label for="asal_organisasi">Asal Organisasi *</label>
                    <input
                        id="asal_organisasi"
                        name="asal_organisasi"
                        type="text"
                        value="{{ old('asal_organisasi', $account->asal_organisasi) }}"
                        required
                        @class(['readonly-field' => $letterCount > 0])
                        @readonly($letterCount > 0)
                    />
                    @if ($letterCount > 0)
                        <small style="color: var(--ink-500);">
                            Nama organisasi dikunci karena akun ini sudah memiliki riwayat E-Surat. Nonaktifkan akun dan buat akun baru bila organisasi berganti.
                        </small>
                    @endif
                </div>

                <div class="form-group">
                    <label for="email">Email Akun *</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $account->email) }}" required />
                </div>

                <label class="checkbox-row">
                    <input type="hidden" name="is_active" value="0" />
                    <input type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', (bool) $account->is_active)) />
                    <span>Akun aktif</span>
                </label>

                <div class="table-actions">
                    <button type="submit" class="btn btn--navy">Simpan Perubahan Profil</button>
                </div>
            </form>
        </section>

        <section class="dash-card" aria-labelledby="reset-pass-title">
            <div class="dash-card__head">
                <h2 id="reset-pass-title">Atur Ulang Kata Sandi</h2>
            </div>
            <p style="margin: 0 0 1rem; font-size: 0.86rem; color: var(--ink-500);">
                Gunakan formulir ini hanya apabila pengurus meminta reset kata sandi.
            </p>

            <form method="POST" action="{{ route('admin.akun.password', $account) }}" class="admin-form-grid">
                @csrf
                @method('PATCH')

                <div class="form-group">
                    <label for="password">Kata Sandi Baru (Min. 8 karakter) *</label>
                    <input id="password" name="password" type="password" required minlength="8" />
                </div>

                <div class="form-group">
                    <label for="password_confirmation">Konfirmasi Kata Sandi *</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" />
                </div>

                <div class="table-actions">
                    <button type="submit" class="btn btn--ghost-dark">Perbarui Kata Sandi</button>
                </div>
            </form>
        </section>
    </div>
@endsection
