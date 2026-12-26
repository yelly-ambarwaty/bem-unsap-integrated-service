@extends('layouts.public')

@section('title', 'Atur Ulang Kata Sandi — BEM UNSAP')
@section('page_key', 'reset-password')
@section('hide_login_modal', '1')

@section('content')
<section class="section section--surface" aria-labelledby="reset-password-title">
    <div class="container" style="display: flex; justify-content: center;">
        <div class="dash-card modal__dialog modal__dialog--login" style="max-height: none;">
            <div class="modal__header modal__header--compact">
                <div>
                    <span class="badge badge--gold">Pemulihan Akun Portal</span>
                    <h1 id="reset-password-title" style="margin: 0.45rem 0 0; font-size: 1.25rem; color: var(--navy-900);">
                        Atur Ulang Kata Sandi
                    </h1>
                </div>
            </div>

            <p class="login-context">
                Buat kata sandi baru minimal 8 karakter untuk mengamankan kembali akun Anda.
            </p>

            <form method="POST" action="{{ route('password.store') }}" class="login-form">
                @csrf

                <input type="hidden" name="token" value="{{ $token }}" />

                <div class="form-group">
                    <label for="reset-email">Email akun</label>
                    <input
                        id="reset-email"
                        name="email"
                        type="email"
                        value="{{ old('email', $email) }}"
                        required
                        readonly
                        autocomplete="username"
                        style="background: var(--navy-50); color: var(--ink-700); cursor: not-allowed;"
                    />
                </div>

                <div class="form-group">
                    <label for="reset-password">Kata sandi baru (Min. 8 karakter)</label>
                    <div class="password-field">
                        <input
                            id="reset-password"
                            name="password"
                            type="password"
                            required
                            autofocus
                            minlength="8"
                            maxlength="100"
                            autocomplete="new-password"
                            placeholder="Minimal 8 karakter"
                        />
                        <button
                            type="button"
                            class="btn-toggle-pass"
                            data-toggle-password="reset-password"
                            aria-pressed="false"
                            aria-label="Tampilkan kata sandi baru"
                        >
                            Lihat
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label for="reset-password-confirmation">Konfirmasi kata sandi baru</label>
                    <div class="password-field">
                        <input
                            id="reset-password-confirmation"
                            name="password_confirmation"
                            type="password"
                            required
                            minlength="8"
                            maxlength="100"
                            autocomplete="new-password"
                            placeholder="Ulangi kata sandi baru"
                        />
                        <button
                            type="button"
                            class="btn-toggle-pass"
                            data-toggle-password="reset-password-confirmation"
                            aria-pressed="false"
                            aria-label="Tampilkan konfirmasi kata sandi baru"
                        >
                            Lihat
                        </button>
                    </div>
                </div>

                @if ($errors->any())
                    <div class="form-feedback form-feedback--error" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <div class="login-actions">
                    <button type="submit" class="btn btn--navy btn--full">Simpan Kata Sandi Baru</button>
                    <a href="{{ route('login') }}" class="btn btn--ghost-dark btn--full">Kembali ke Halaman Masuk</a>
                </div>
            </form>
        </div>
    </div>
</section>
@endsection
