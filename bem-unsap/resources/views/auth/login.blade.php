@extends('layouts.public')

@section('title', 'Masuk Portal — BEM UNSAP')
@section('page_key', 'login')
@section('hide_login_modal', '1')

@section('content')
<section class="section section--surface" aria-labelledby="standalone-login-title">
    <div class="container" style="display: flex; justify-content: center;">
        <div class="modal__dialog modal__dialog--login" style="max-height: none;">
            <div class="modal__header modal__header--compact">
                <div>
                    <span class="badge badge--gold">Akses Terbatas Ormawa &amp; Admin</span>
                    <h1 id="standalone-login-title" style="margin: 0.45rem 0 0; font-size: 1.25rem; color: var(--navy-900);">
                        Masuk Portal BEM UNSAP
                    </h1>
                </div>
            </div>

            <p class="login-context">
                Khusus Pengurus Ormawa dan Admin BEM. Mahasiswa/Publik dapat mengakses informasi tanpa login.
            </p>

            <form method="POST" action="{{ route('login.store') }}" id="standalone-login-form" class="login-form">
                @csrf

                <div class="form-group">
                    <label for="standalone-email">Email akun</label>
                    <input
                        id="standalone-email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        autocomplete="username"
                        placeholder="email@domain.ac.id"
                    />
                </div>

                <div class="form-group">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem;">
                        <label for="standalone-password">Kata sandi</label>
                        <a href="{{ route('password.request') }}" style="font-size: 0.8rem; font-weight: 700; color: var(--navy-800); text-decoration: none;">
                            Lupa Kata Sandi?
                        </a>
                    </div>
                    <div class="password-field">
                        <input
                            id="standalone-password"
                            name="password"
                            type="password"
                            required
                            autocomplete="current-password"
                            placeholder="Masukkan kata sandi"
                        />
                        <button
                            type="button"
                            class="btn-toggle-pass"
                            data-toggle-password="standalone-password"
                            aria-pressed="false"
                            aria-label="Tampilkan kata sandi"
                        >
                            Lihat
                        </button>
                    </div>
                </div>

                @if (session('status'))
                    <div class="form-feedback form-feedback--success" role="status" aria-live="polite">
                        {{ session('status') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="form-feedback form-feedback--error" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <div class="login-actions">
                    <button type="submit" class="btn btn--navy btn--full">Masuk</button>
                    <a href="{{ url('/') }}" class="btn btn--ghost-dark btn--full">Kembali ke Beranda</a>
                </div>

                <p class="login-support">
                    Belum memiliki akun atau mengalami kendala masuk? Hubungi Sekretariat BEM UNSAP pada jam layanan.
                </p>
            </form>
        </div>
    </div>
</section>
@endsection
