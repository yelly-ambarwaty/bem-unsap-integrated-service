@extends('layouts.public')

@section('title', 'Layanan E-Surat — BEM UNSAP')
@section('page_key', 'esurat')

@section('content')
    <section class="page-banner">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <ol>
                    <li><a href="{{ url('/') }}">Beranda</a></li>
                    <li aria-current="page">Layanan E-Surat</li>
                </ol>
            </nav>
            <div class="page-banner__head">
                <div>
                    <span class="eyebrow">Administrasi Persuratan Ormawa</span>
                    <h1>Layanan E-Surat BEM UNSAP</h1>
                    <p>
                        Sarana pengajuan, peninjauan, dan pengarsipan surat organisasi mahasiswa (Ormawa) secara tertib dan mudah dipantau.
                    </p>
                </div>
                @auth
                    <a
                        href="{{ auth()->user()->hasRole(\App\Enums\RoleName::ADMIN) ? route('admin.surat.index') : route('ormawa.surat.create') }}"
                        class="btn btn--gold"
                    >
                        Buka Layanan E-Surat
                    </a>
                @else
                    <button type="button" class="btn btn--gold" data-open-login="esurat">
                        Ajukan E-Surat
                    </button>
                @endauth
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="esurat-info-grid">
                <article class="info-box">
                    <span class="badge badge--navy">Pengguna Berwenang</span>
                    <h2>Siapa yang Dapat Menggunakan E-Surat?</h2>
                    <p>
                        Layanan E-Surat diperuntukkan bagi <strong>Pengurus Ormawa</strong> di lingkungan Universitas Sebelas April untuk mengajukan surat kepada BEM UNSAP, serta <strong>Admin BEM</strong> sebagai peninjau dan pengelola arsip. Pengunjung <strong>Mahasiswa / Publik</strong> membaca informasi layanan secara terbuka tanpa memerlukan akun atau login.
                    </p>
                    <p class="mt-sm">
                        Akun organisasi dibuat dan dikelola oleh Admin BEM. Organisasi yang belum memiliki akun dapat menghubungi Sekretariat BEM UNSAP untuk aktivasi akun resmi organisasi.
                    </p>
                </article>

                <article class="info-box">
                    <span class="badge badge--navy">Persyaratan Pengajuan</span>
                    <h2>Kelengkapan Sebelum Mengajukan Surat</h2>
                    <ul class="check-list-clean">
                        <li>Memiliki akun Pengurus Ormawa yang aktif.</li>
                        <li>Menyiapkan nomor surat, kategori surat, dan perihal yang jelas.</li>
                        <li>Menyiapkan naskah surat lengkap dalam format dokumen <strong>PDF</strong> (ukuran maksimal 10 MB).</li>
                        <li>Memastikan isi surat telah disetujui secara internal oleh pengurus organisasi pengaju.</li>
                    </ul>
                </article>
            </div>

            <div class="categories-block">
                <h2>Kategori Surat yang Dilayani</h2>
                <div class="services-grid">
                    <article class="service-card">
                        <h3>1. Surat Undangan</h3>
                        <p>
                            Pengajuan undangan resmi kegiatan Ormawa yang ditujukan kepada pengurus atau perwakilan BEM UNSAP.
                        </p>
                    </article>
                    <article class="service-card">
                        <h3>2. Surat Pemberitahuan</h3>
                        <p>
                            Penyampaian pemberitahuan pelaksanaan agenda, kepanitiaan, atau informasi administratif organisasi kepada BEM UNSAP.
                        </p>
                    </article>
                    <article class="service-card">
                        <h3>3. Surat Peminjaman Barang / Inventaris BEM</h3>
                        <p>
                            Permohonan peminjaman perlengkapan atau sarana inventaris milik BEM UNSAP untuk mendukung kegiatan Ormawa.
                        </p>
                    </article>
                </div>
            </div>
        </div>
    </section>

    <section class="section section--surface" aria-labelledby="alur-persetujuan-title">
        <div class="container">
            <div class="section-head">
                <span class="eyebrow eyebrow--dark">Alur Layanan</span>
                <h2 id="alur-persetujuan-title">Status &amp; Alur Peninjauan E-Surat</h2>
                <p>
                    Setiap pengajuan surat memiliki status yang jelas sehingga pengurus Ormawa tidak perlu menanyakan perkembangan berkas berulang kali.
                </p>
            </div>

            <div class="workflow-grid">
                <article class="workflow-card">
                    <span class="status-tag status-tag--sent">Terkirim</span>
                    <h3>Pengajuan Diterima Sistem</h3>
                    <p>
                        Surat baru yang dikirim oleh pengurus Ormawa tercatat dengan status <strong>Terkirim</strong> dan masuk ke daftar antrean peninjauan Sekretariat BEM.
                    </p>
                </article>

                <article class="workflow-card">
                    <span class="status-tag status-tag--review">Dalam Peninjauan</span>
                    <h3>Pemeriksaan oleh Admin BEM</h3>
                    <p>
                        Admin BEM membuka dan membaca dokumen PDF yang diajukan untuk memastikan kesesuaian format, nomor surat, perihal, dan isi permohonan.
                    </p>
                </article>

                <article class="workflow-card">
                    <span class="status-tag status-tag--revision">Perlu Revisi</span>
                    <h3>Perbaikan Hanya Jika Diminta</h3>
                    <p>
                        Status ini muncul <strong>hanya apabila Admin BEM meminta perbaikan</strong> disertai catatan revisi. Setelah Ormawa mengunggah berkas perbaikan, status surat kembali menjadi <strong>Terkirim</strong> untuk ditinjau ulang.
                    </p>
                </article>

                <article class="workflow-card">
                    <span class="status-tag status-tag--approved">Disetujui</span>
                    <h3>Salinan Tervalidasi Internal</h3>
                    <p>
                        Surat yang disetujui menghasilkan salinan PDF baru bertanda validasi internal BEM UNSAP yang dapat diunduh langsung oleh pemilik surat dan tersimpan di arsip.
                    </p>
                </article>
            </div>

            <div class="revision-guidance">
                <div>
                    <h3>Panduan Saat Surat Berstatus &ldquo;Perlu Revisi&rdquo;</h3>
                    <ol class="numbered-list">
                        <li>Buka detail pengajuan surat pada akun Ormawa dan baca catatan perbaikan dari Admin BEM.</li>
                        <li>Perbaiki isi dokumen sesuai catatan lalu simpan kembali sebagai berkas PDF terbaru.</li>
                        <li>Unggah berkas perbaikan pada surat yang sama (dokumen versi sebelumnya tetap tersimpan dalam riwayat).</li>
                        <li>Setelah dikirim ulang, status otomatis kembali ke <strong>Terkirim</strong> hingga ditinjau dan disetujui.</li>
                    </ol>
                </div>
                <div class="revision-guidance__cta">
                    <h3>Siap Mengajukan Surat?</h3>
                    <p>
                        Masuk menggunakan akun Pengurus Ormawa Anda untuk mengakses layanan pengajuan dan pemantauan E-Surat.
                    </p>
                    @auth
                        <a
                            href="{{ auth()->user()->hasRole(\App\Enums\RoleName::ADMIN) ? route('admin.surat.index') : route('ormawa.surat.create') }}"
                            class="btn btn--navy btn--full"
                        >
                            Buka Panel E-Surat
                        </a>
                    @else
                        <button type="button" class="btn btn--navy btn--full" data-open-login="esurat">
                            Ajukan E-Surat
                        </button>
                    @endauth
                </div>
            </div>
        </div>
    </section>
@endsection
