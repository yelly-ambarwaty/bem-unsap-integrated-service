@guest
    @php
        $shouldOpenModal = $errors->has('email') || $errors->has('password') || session('open_login', false);
    @endphp
    <div
        class="modal"
        id="login-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="login-modal-title"
        @if (! $shouldOpenModal) hidden @endif
    >
        <div class="modal__backdrop" data-close-modal="login-modal"></div>
        <div class="modal__dialog modal__dialog--login">
            <div class="modal__header modal__header--compact">
                <div>
                    <span class="badge badge--gold">Akses Terbatas Ormawa &amp; Admin</span>
                    <h2 id="login-modal-title">Masuk Portal BEM UNSAP</h2>
                </div>
                <button
                    type="button"
                    class="icon-btn"
                    data-close-modal="login-modal"
                    aria-label="Tutup dialog login"
                >
                    &times;
                </button>
            </div>

            <p class="login-context" id="login-context">
                Khusus Pengurus Ormawa dan Admin BEM. Mahasiswa/Publik dapat mengakses informasi tanpa login.
            </p>

            <form method="POST" action="{{ route('login.store') }}" id="login-form" class="login-form">
                @csrf

                <div class="form-group">
                    <label for="login-email">Email akun</label>
                    <input
                        type="email"
                        id="login-email"
                        name="email"
                        value="{{ old('email') }}"
                        autocomplete="username"
                        placeholder="email@domain.ac.id"
                        required
                    />
                </div>

                <div class="form-group">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem;">
                        <label for="login-password">Kata sandi</label>
                        <a href="{{ route('password.request') }}" style="font-size: 0.8rem; font-weight: 700; color: var(--navy-800); text-decoration: none;">
                            Lupa Kata Sandi?
                        </a>
                    </div>
                    <div class="password-field">
                        <input
                            type="password"
                            id="login-password"
                            name="password"
                            autocomplete="current-password"
                            placeholder="Masukkan kata sandi"
                            required
                        />
                        <button
                            type="button"
                            class="btn-toggle-pass"
                            data-toggle-password="login-password"
                            aria-pressed="false"
                            aria-label="Tampilkan kata sandi"
                        >
                            Lihat
                        </button>
                    </div>
                </div>

                @if ($errors->has('email') || $errors->has('password'))
                    <div class="form-feedback form-feedback--error" id="login-feedback" role="alert">
                        {{ $errors->first('email') ?: $errors->first('password') }}
                    </div>
                @endif

                <div class="login-actions">
                    <button type="submit" class="btn btn--navy btn--full">Masuk</button>
                    <button type="button" class="btn btn--ghost-dark btn--full" data-close-modal="login-modal">
                        Tutup
                    </button>
                </div>

                <p class="login-support">
                    Belum memiliki akun atau mengalami kendala masuk? Hubungi Sekretariat BEM UNSAP pada jam layanan.
                </p>
            </form>
        </div>
    </div>
@endguest
