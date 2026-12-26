<section class="dash-card" aria-labelledby="change-password-title">
    <div class="dash-card__head">
        <h2 id="change-password-title">Ganti Kata Sandi</h2>
    </div>
    <p style="margin: 0 0 0.9rem; font-size: 0.88rem; color: var(--ink-700);">
        Perbarui kata sandi akun Anda secara berkala untuk menjaga privasi dan keamanan akses.
    </p>

    <form method="POST" action="{{ $action }}" class="{{ $formClass ?? 'ormawa-form' }}">
        @csrf
        @method('PATCH')

        <div class="form-group">
            <label for="current_password">Kata Sandi Saat Ini *</label>
            <div class="password-field">
                <input
                    type="password"
                    id="current_password"
                    name="current_password"
                    autocomplete="current-password"
                    required
                    placeholder="Masukkan kata sandi saat ini"
                />
                <button
                    type="button"
                    class="btn-toggle-pass"
                    data-toggle-password="current_password"
                    aria-pressed="false"
                    aria-label="Tampilkan kata sandi saat ini"
                >
                    Lihat
                </button>
            </div>
            @error('current_password')
                <small style="color: var(--error-ink); font-weight: 600;">{{ $message }}</small>
            @enderror
        </div>

        <div class="form-group">
            <label for="password">Kata Sandi Baru (Min. 8 karakter) *</label>
            <div class="password-field">
                <input
                    type="password"
                    id="password"
                    name="password"
                    minlength="8"
                    maxlength="100"
                    autocomplete="new-password"
                    required
                    placeholder="Minimal 8 karakter"
                />
                <button
                    type="button"
                    class="btn-toggle-pass"
                    data-toggle-password="password"
                    aria-pressed="false"
                    aria-label="Tampilkan kata sandi baru"
                >
                    Lihat
                </button>
            </div>
            @error('password')
                <small style="color: var(--error-ink); font-weight: 600;">{{ $message }}</small>
            @enderror
        </div>

        <div class="form-group">
            <label for="password_confirmation">Konfirmasi Kata Sandi Baru *</label>
            <div class="password-field">
                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    minlength="8"
                    maxlength="100"
                    autocomplete="new-password"
                    required
                    placeholder="Ulangi kata sandi baru"
                />
                <button
                    type="button"
                    class="btn-toggle-pass"
                    data-toggle-password="password_confirmation"
                    aria-pressed="false"
                    aria-label="Tampilkan konfirmasi kata sandi baru"
                >
                    Lihat
                </button>
            </div>
            @error('password_confirmation')
                <small style="color: var(--error-ink); font-weight: 600;">{{ $message }}</small>
            @enderror
        </div>

        <div class="table-actions">
            <button type="submit" class="btn btn--gold">Simpan Kata Sandi Baru</button>
        </div>
    </form>
</section>
