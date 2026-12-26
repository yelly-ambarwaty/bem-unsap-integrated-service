<footer class="site-footer">
    <div class="container footer__grid">
        <div>
            <div class="brand brand--footer">
                <img src="{{ asset('assets/emblem-bem-unsap.svg') }}" alt="Logo BEM UNSAP" width="36" height="36" class="brand__logo" />
                <span class="brand__text">
                    <strong>BEM Universitas Sebelas April</strong>
                    <small>Sistem Informasi Layanan Terpadu</small>
                </span>
            </div>
            <p class="footer__desc">
                Portal informasi dan administrasi kemahasiswaan Universitas Sebelas April untuk mendukung keterbukaan program kerja dan tertib persuratan organisasi mahasiswa.
            </p>
        </div>

        <div>
            <h4>Halaman Publik</h4>
            <ul class="footer__links">
                <li><a href="{{ url('/') }}">Beranda</a></li>
                <li><a href="{{ route('public.profil') }}">Profil &amp; Kabinet</a></li>
                <li><a href="{{ route('public.berita.index') }}">Berita &amp; Kegiatan</a></li>
                <li><a href="{{ route('public.kalender') }}">Kalender Proker</a></li>
                <li><a href="{{ Route::has('public.layanan-esurat') ? route('public.layanan-esurat') : route('login') }}">Layanan E-Surat</a></li>
                <li><a href="{{ route('public.template.index') }}">Pusat Informasi &amp; Panduan</a></li>
            </ul>
        </div>

        <div>
            <h4>Kontak Sekretariat</h4>
            @if (isset($footerKontak) && $footerKontak->isNotEmpty())
                <ul class="footer__links">
                    @foreach ($footerKontak as $contactItem)
                        <li>
                            <strong style="color: var(--white);">{{ $contactItem->judul }}:</strong>
                            <span style="white-space: pre-line;">{{ \Illuminate\Support\Str::limit(trim($contactItem->isi_konten), 140) }}</span>
                        </li>
                    @endforeach
                    <li><a href="{{ route('public.profil') }}#kontak-sekretariat">Lihat Direktori Kontak &rarr;</a></li>
                </ul>
            @else
                <ul class="footer__links">
                    <li>Sekretariat BEM UNSAP, Kampus Universitas Sebelas April</li>
                    <li>Informasi kontak resmi: <a href="{{ route('public.profil') }}#kontak-sekretariat">Lihat Direktori Kontak</a></li>
                    <li>Jam Layanan: Mengikuti jadwal operasional Sekretariat BEM</li>
                </ul>
            @endif
        </div>
    </div>

    <div class="container footer__bottom">
        <p>&copy; {{ date('Y') }} Badan Eksekutif Mahasiswa Universitas Sebelas April.</p>
        <p>Portal Informasi, Layanan E-Surat Ormawa, dan Pusat Informasi &amp; Panduan.</p>
        <p style="flex-basis: 100%; font-size: 0.75rem; color: rgba(255, 255, 255, 0.56); padding-top: 0.65rem; border-top: 1px solid rgba(255, 255, 255, 0.08); text-align: center;">
            &copy; @Kelompok 1 Sistem Informasi 2026
        </p>
    </div>
</footer>
