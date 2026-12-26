@extends('layouts.public')

@section('title', 'Lupa Kata Sandi — BEM UNSAP')
@section('page_key', 'forgot-password')
@section('hide_login_modal', '1')

@section('content')
<section class="section section--surface" aria-labelledby="forgot-password-title">
    <div class="container" style="display: flex; justify-content: center;">
        <div class="dash-card modal__dialog modal__dialog--login" style="max-height: none;">
            <div class="modal__header modal__header--compact">
                <div>
                    <span class="badge badge--gold">Pemulihan Akun Portal</span>
                    <h1 id="forgot-password-title" style="margin: 0.45rem 0 0; font-size: 1.25rem; color: var(--navy-900);">
                        Lupa Kata Sandi
                    </h1>
                </div>
            </div>

            <p class="login-context">
                Masukkan email akun Ormawa atau Admin BEM Anda. Kami akan mengirimkan tautan untuk mengatur ulang kata sandi Anda.
            </p>

            <form method="POST" action="{{ route('password.email') }}" class="login-form">
                @csrf

                <div class="form-group">
                    <label for="forgot-email">Email akun</label>
                    <input
                        id="forgot-email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        autocomplete="username"
                        placeholder="email@domain.ac.id"
                    />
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
                    <button type="submit" class="btn btn--navy btn--full">Kirim Tautan Reset Kata Sandi</button>
                    <a href="{{ route('login') }}" class="btn btn--ghost-dark btn--full">Kembali ke Halaman Masuk</a>
                </div>

                <p class="login-support">
                    Tidak menerima email atau lupa email terdaftar? Hubungi Sekretariat BEM UNSAP pada jam layanan.
                </p>
            </form>
        </div>
    </div>
</section>
@endsection
