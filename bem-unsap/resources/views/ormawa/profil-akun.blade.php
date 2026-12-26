@extends('layouts.ormawa')

@section('title', 'Profil Akun Ormawa — BEM UNSAP')

@section('breadcrumb')
    <li><a href="{{ route('ormawa.dashboard') }}">Dashboard</a></li>
    <li aria-current="page">Profil Akun</li>
@endsection

@section('content')
    <div class="dash-page-head">
        <div>
            <span class="eyebrow eyebrow--dark">{{ $account->asal_organisasi ?? 'Organisasi Mahasiswa' }}</span>
            <h1>Profil Akun Ormawa</h1>
            <p>
                Kelola informasi nama penanggung jawab serta kata sandi akun Anda. Identitas organisasi, email, peran, dan status aktif dikelola terpusat oleh Admin BEM UNSAP.
            </p>
        </div>
    </div>

    <div class="profile-layout">
        <section class="dash-card" aria-labelledby="profile-form-title">
            <div class="dash-card__head">
                <h2 id="profile-form-title">Identitas &amp; Pengaturan Profil</h2>
            </div>

            <form method="POST" action="{{ route('ormawa.profil.update') }}" class="ormawa-form">
                @csrf
                @method('PATCH')

                <div class="form-group">
                    <label for="nama_lengkap">Nama Lengkap Penanggung Jawab (Dapat Diubah) *</label>
                    <input
                        type="text"
                        id="nama_lengkap"
                        name="nama_lengkap"
                        value="{{ old('nama_lengkap', $account->nama_lengkap) }}"
                        minlength="3"
                        maxlength="150"
                        required
                    />
                </div>

                <div class="form-group">
                    <label for="asal_organisasi">Asal Organisasi (Terkunci)</label>
                    <input
                        type="text"
                        id="asal_organisasi"
                        class="readonly-field"
                        value="{{ $account->asal_organisasi ?? '-' }}"
                        readonly
                    />
                </div>

                <div class="form-group">
                    <label for="email">Email Akun (Terkunci)</label>
                    <input
                        type="email"
                        id="email"
                        class="readonly-field"
                        value="{{ $account->email }}"
                        readonly
                    />
                </div>

                <div class="grid-2" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 0.9rem;">
                    <div class="form-group">
                        <label for="nama_role">Peran Akses</label>
                        <input
                            type="text"
                            id="nama_role"
                            class="readonly-field"
                            value="Pengurus Ormawa"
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
                </div>

                <div class="table-actions">
                    <button type="submit" class="btn btn--navy">Simpan Nama Penanggung Jawab</button>
                </div>
            </form>
        </section>

        <div style="display: grid; gap: 1.25rem;">
            @include('partials.change-password-card', [
                'action' => route('ormawa.profil.password'),
                'formClass' => 'ormawa-form',
            ])

            <section class="dash-card" aria-labelledby="profile-info-title">
                <div class="dash-card__head">
                    <h2 id="profile-info-title">Keamanan &amp; Hak Akses</h2>
                </div>
                <p style="margin: 0 0 0.85rem; font-size: 0.9rem; color: var(--ink-700);">
                    Untuk menjaga akuntabilitas pengajuan E-Surat, perubahan organisasi, email akun, atau status aktif hanya dapat dilakukan oleh Admin BEM melalui manajemen akun Ormawa. Anda dapat mengganti kata sandi Anda sendiri di sini. Jika lupa password, silakan hubungi Admin BEM untuk di-reset.
                </p>
                <div class="notice-callout notice-callout--light" style="margin-bottom: 0;">
                    <strong>Perlindungan Akun:</strong> Identitas kepemilikan surat pada arsip BEM selalu merujuk pada akun organisasi terverifikasi Anda.
                </div>
            </section>
        </div>
    </div>
@endsection
