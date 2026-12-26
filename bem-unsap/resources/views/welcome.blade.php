@extends('layouts.public')

@section('title', 'BEM UNSAP — Pusat Informasi & Layanan Administrasi Terpadu')
@section('page_key', 'beranda')

@section('content')
    <section class="hero" id="beranda">
        <div class="container hero__grid">
            <div class="hero__content">
                <span class="eyebrow">Badan Eksekutif Mahasiswa &middot; Universitas Sebelas April</span>
                <h1>Pusat Informasi &amp; Layanan Administrasi Terpadu BEM UNSAP.</h1>
                <p class="hero__lead">
                    Satu pintu akses informasi organisasi, program kerja, dan layanan administrasi kemahasiswaan yang lebih mudah, transparan, dan terintegrasi.
                </p>

                <div class="hero__cta">
                    @auth
                        <a
                            href="{{ auth()->user()->hasRole(\App\Enums\RoleName::ADMIN) ? route('admin.surat.index') : route('ormawa.surat.create') }}"
                            class="btn btn--gold"
                        >
                            Ajukan E-Surat
                        </a>
                    @else
                        <button type="button" class="btn btn--gold" data-open-login="esurat">
                            Ajukan E-Surat
                        </button>
                    @endauth
                    <a href="{{ route('public.kalender') }}" class="btn btn--outline-light">
                        Lihat Program Kerja
                    </a>
                </div>

                <ul class="hero__highlights" aria-label="Cakupan layanan portal">
                    <li>Portal publik informasi organisasi &amp; agenda kegiatan</li>
                    <li>Pengajuan E-Surat resmi untuk Pengurus Ormawa</li>
                    <li>Pedoman ketentuan dan template surat peminjaman ruangan</li>
                </ul>
            </div>

            <figure class="hero__visual">
                <img
                    src="{{ asset('assets/hero-campus-placeholder.svg') }}"
                    alt="Ilustrasi lingkungan kampus Universitas Sebelas April"
                    width="560"
                    height="400"
                />
                <figcaption class="hero__caption">
                    Lingkungan kampus Universitas Sebelas April &mdash; Portal Informasi &amp; Layanan Terpadu BEM UNSAP.
                </figcaption>
            </figure>
        </div>
    </section>

    <section class="section section--surface" id="layanan" aria-labelledby="layanan-title">
        <div class="container">
            <div class="section-head">
                <span class="eyebrow eyebrow--dark">Layanan Utama Portal</span>
                <h2 id="layanan-title">Tiga Layanan Terpadu untuk Sivitas &amp; Ormawa</h2>
                <p>
                    Dirancang untuk mempermudah akses informasi kegiatan mahasiswa, mempercepat koordinasi persuratan internal, dan menyeragamkan format administrasi ruangan.
                </p>
            </div>

            <div class="services-grid">
                <article class="service-card">
                    <div class="service-card__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" />
                            <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z" />
                        </svg>
                    </div>
                    <h3>Profil BEM &amp; Pusat Informasi</h3>
                    <p>
                        Akses terbuka mengenai profil organisasi, visi dan misi, susunan kabinet, berita terbaru, serta jadwal program kerja BEM UNSAP tanpa perlu masuk akun.
                    </p>
                    <a href="{{ route('public.profil') }}" class="card-link">Buka Halaman Profil &rarr;</a>
                </article>

                <article class="service-card">
                    <div class="service-card__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                            <polyline points="14 2 14 8 20 8" />
                            <line x1="8" y1="13" x2="16" y2="13" />
                            <line x1="8" y1="17" x2="13" y2="17" />
                        </svg>
                    </div>
                    <h3>E-Surat &amp; Administrasi Persuratan</h3>
                    <p>
                        Layanan pengajuan surat undangan, pemberitahuan, dan peminjaman inventaris BEM bagi Pengurus Ormawa dengan pemantauan status yang jelas.
                    </p>
                    <a href="{{ route('public.layanan-esurat') }}" class="card-link">Pelajari Layanan E-Surat &rarr;</a>
                </article>

                <article class="service-card">
                    <div class="service-card__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="16" rx="2" />
                            <path d="M7 8h10M7 12h6M7 16h4" />
                        </svg>
                    </div>
                    <h3>Pusat Informasi &amp; Panduan</h3>
                    <p>
                        Direktori ketentuan umum dan template surat peminjaman ruangan per fakultas agar berkas pengajuan mahasiswa seragam sebelum diajukan ke fakultas.
                    </p>
                    <a href="{{ route('public.template.index') }}" class="card-link">Buka Pusat Informasi &amp; Panduan &rarr;</a>
                </article>
            </div>
        </div>
    </section>

    <section class="section" id="profil" aria-labelledby="profil-title" x-data="{ tab: 'visimisi' }">
        <div class="container">
            <div class="section-head section-head--split">
                <div>
                    <span class="eyebrow eyebrow--dark">Profil Kelembagaan</span>
                    <h2 id="profil-title">Mengenal BEM Universitas Sebelas April</h2>
                    <p>
                        Badan Eksekutif Mahasiswa Universitas Sebelas April berperan sebagai lembaga eksekutif mahasiswa tingkat universitas dalam koordinasi program kerja dan layanan Ormawa.
                    </p>
                </div>
                <a href="{{ route('public.profil') }}" class="btn btn--ghost-dark btn--sm">Lihat Profil Lengkap &rarr;</a>
            </div>

            <div class="tabs" role="tablist" aria-label="Ringkasan profil BEM UNSAP">
                <button
                    type="button"
                    class="tab-btn"
                    :class="{ 'is-active': tab === 'visimisi' }"
                    role="tab"
                    :aria-selected="(tab === 'visimisi').toString()"
                    @click="tab = 'visimisi'"
                >
                    Visi &amp; Misi
                </button>
                <button
                    type="button"
                    class="tab-btn"
                    :class="{ 'is-active': tab === 'kabinet' }"
                    role="tab"
                    :aria-selected="(tab === 'kabinet').toString()"
                    @click="tab = 'kabinet'"
                >
                    Ringkasan Kabinet
                </button>
                <button
                    type="button"
                    class="tab-btn"
                    :class="{ 'is-active': tab === 'kontak' }"
                    role="tab"
                    :aria-selected="(tab === 'kontak').toString()"
                    @click="tab = 'kontak'"
                >
                    Kontak Resmi
                </button>
            </div>

            <div class="tab-panel" :class="{ 'is-active': tab === 'visimisi' }" x-show="tab === 'visimisi'" role="tabpanel">
                @if ($visiMisi->isNotEmpty())
                    <div class="vision-grid">
                        @foreach ($visiMisi as $index => $vm)
                            <article class="info-box {{ $index === 0 ? 'info-box--navy' : '' }}">
                                <span class="badge {{ $index === 0 ? 'badge--gold' : 'badge--navy' }}">Visi &amp; Misi</span>
                                <h3>{{ $vm->judul }}</h3>
                                <p style="white-space: pre-line; line-height: 1.65;">{{ $vm->isi_konten }}</p>
                            </article>
                        @endforeach
                    </div>
                @else
                    @include('partials.empty-state', ['title' => 'Visi & Misi Belum Diterbitkan', 'message' => 'Admin BEM belum menerbitkan data visi dan misi kabinet.'])
                @endif
            </div>

            <div class="tab-panel" :class="{ 'is-active': tab === 'kabinet' }" x-show="tab === 'kabinet'" x-cloak role="tabpanel">
                @if ($strukturKabinet->isNotEmpty())
                    <div class="structure-grid">
                        @foreach ($strukturKabinet as $member)
                            <article class="structure-group">
                                <h3>{{ $member->judul }}</h3>
                                <p style="margin: 0; font-size: 0.91rem; line-height: 1.6; color: var(--ink-700); white-space: pre-line;">{{ \Illuminate\Support\Str::limit($member->isi_konten, 220) }}</p>
                            </article>
                        @endforeach
                    </div>
                    <div class="section-inline-action">
                        <a href="{{ route('public.profil') }}" class="btn btn--navy btn--sm">Lihat Seluruh Struktur Kabinet &rarr;</a>
                    </div>
                @else
                    @include('partials.empty-state', ['title' => 'Struktur Kabinet Belum Diterbitkan', 'message' => 'Susunan kabinet akan ditampilkan setelah diterbitkan oleh Admin BEM.'])
                @endif
            </div>

            <div class="tab-panel" :class="{ 'is-active': tab === 'kontak' }" x-show="tab === 'kontak'" x-cloak role="tabpanel">
                @if ($kontak->isNotEmpty())
                    @include('partials.kontak-list', ['items' => $kontak])
                @else
                    @include('partials.empty-state', ['title' => 'Kontak Resmi Belum Diterbitkan', 'message' => 'Kontak resmi Sekretariat BEM UNSAP akan ditampilkan setelah diterbitkan Admin BEM.'])
                @endif
            </div>
        </div>
    </section>

    <section class="section section--surface" id="berita" aria-labelledby="berita-title">
        <div class="container">
            <div class="section-head section-head--split">
                <div>
                    <span class="eyebrow eyebrow--dark">Publikasi Terkini</span>
                    <h2 id="berita-title">Berita &amp; Kegiatan BEM UNSAP</h2>
                </div>
                <div class="section-head__actions">
                    <a href="{{ route('public.berita.index') }}" class="btn btn--ghost-dark btn--sm">Semua Berita &rarr;</a>
                </div>
            </div>

            @if ($latestNews->isNotEmpty())
                <div class="news-grid">
                    @foreach ($latestNews as $article)
                        <article class="news-card">
                            @if ($article->lampiran_media)
                                <img
                                    src="{{ route('public.media.show', $article) }}"
                                    alt="{{ $article->judul }}"
                                    style="width: 100%; height: 165px; object-fit: cover; border-radius: 8px; margin-bottom: 0.85rem;"
                                />
                            @endif
                            <div class="news-card__top">
                                <span class="badge badge--navy">Berita</span>
                                <span class="news-card__date">{{ $article->created_at?->timezone('Asia/Jakarta')->format('d M Y') }}</span>
                            </div>
                            <h3>{{ $article->judul }}</h3>
                            <p>{{ \Illuminate\Support\Str::limit($article->isi_konten, 130) }}</p>
                            <a href="{{ route('public.berita.show', $article) }}" class="btn btn--ghost-dark btn--sm">
                                Baca Selengkapnya
                            </a>
                        </article>
                    @endforeach
                </div>
            @else
                @include('partials.empty-state', ['title' => 'Belum Ada Berita Terbit', 'message' => 'Belum ada artikel berita atau pengumuman yang dipublikasikan.'])
            @endif
        </div>
    </section>

    <section class="section" id="kalender" aria-labelledby="kalender-title">
        <div class="container">
            <div class="section-head section-head--split">
                <div>
                    <span class="eyebrow eyebrow--dark">Agenda Organisasi</span>
                    <h2 id="kalender-title">Kalender Program Kerja</h2>
                    <p>Jadwal kegiatan BEM UNSAP yang terbuka bagi mahasiswa dan pengurus Ormawa.</p>
                </div>
                <div class="section-head__actions">
                    <a href="{{ route('public.kalender') }}" class="btn btn--ghost-dark btn--sm">Kalender Bulanan &rarr;</a>
                </div>
            </div>

            @if ($upcomingAgendas->isNotEmpty())
                <div class="agenda-list">
                    @foreach ($upcomingAgendas as $agenda)
                        <article class="agenda-item">
                            <div class="agenda-date">
                                <strong>{{ $agenda->tanggal_agenda?->format('d') ?? '--' }}</strong>
                                <span>{{ $agenda->tanggal_agenda?->format('M Y') ?? '-' }}</span>
                            </div>
                            <div class="agenda-body">
                                <span class="badge badge--gold" style="margin-bottom: 0.35rem;">Agenda Proker</span>
                                <h3>{{ $agenda->judul }}</h3>
                                <p>{{ \Illuminate\Support\Str::limit($agenda->isi_konten, 180) }}</p>
                            </div>
                            <a href="{{ route('public.kalender') }}" class="btn btn--navy btn--sm">
                                Lihat Kalender
                            </a>
                        </article>
                    @endforeach
                </div>
            @else
                @include('partials.empty-state', ['title' => 'Belum Ada Agenda Terjadwal', 'message' => 'Agenda program kerja akan muncul di sini setelah diterbitkan oleh Admin BEM.'])
            @endif
        </div>
    </section>

    <section class="section section--surface" id="layanan-esurat" aria-labelledby="esurat-title">
        <div class="container">
            <div class="esurat-overview">
                <div class="esurat-overview__intro">
                    <span class="eyebrow eyebrow--dark">Layanan Persuratan Ormawa</span>
                    <h2 id="esurat-title">Pengajuan E-Surat yang Terpantau &amp; Tertib Arsip</h2>
                    <p>
                        Pengurus Ormawa di lingkungan UNSAP dapat mengajukan surat resmi kepada BEM secara terstruktur. Pengunjung Mahasiswa/Publik tidak memerlukan akun maupun login.
                    </p>

                    <div class="letter-types">
                        <h3>Jenis Surat yang Dilayani</h3>
                        <ul class="pill-list">
                            <li>Surat Undangan</li>
                            <li>Surat Pemberitahuan</li>
                            <li>Surat Peminjaman Barang / Inventaris BEM</li>
                        </ul>
                    </div>

                    <div class="esurat-cta-box">
                        <p>Pelajari persyaratan pengajuan atau masuk menggunakan akun organisasi Anda.</p>
                        <div class="esurat-cta-box__actions">
                            @auth
                                <a
                                    href="{{ auth()->user()->hasRole(\App\Enums\RoleName::ADMIN) ? route('admin.surat.index') : route('ormawa.surat.create') }}"
                                    class="btn btn--navy"
                                >
                                    Ajukan E-Surat
                                </a>
                            @else
                                <button type="button" class="btn btn--navy" data-open-login="esurat">
                                    Ajukan E-Surat
                                </button>
                            @endauth
                            <a href="{{ route('public.layanan-esurat') }}" class="btn btn--ghost-dark">
                                Panduan Lengkap E-Surat
                            </a>
                        </div>
                    </div>
                </div>

                <ol class="process-steps" aria-label="Ringkasan status layanan E-Surat">
                    <li class="process-step">
                        <span class="process-step__num" aria-hidden="true">1</span>
                        <div>
                            <h3>Terkirim</h3>
                            <p>Pengurus Ormawa masuk ke akun organisasi, melengkapi identitas surat, dan mengunggah berkas PDF.</p>
                        </div>
                    </li>
                    <li class="process-step">
                        <span class="process-step__num" aria-hidden="true">2</span>
                        <div>
                            <h3>Dalam Peninjauan</h3>
                            <p>Admin BEM memeriksa kelengkapan dan kesesuaian naskah surat yang masuk.</p>
                        </div>
                    </li>
                    <li class="process-step">
                        <span class="process-step__num" aria-hidden="true">3</span>
                        <div>
                            <h3>Perlu Revisi (Jika Diminta)</h3>
                            <p>Jika ada catatan perbaikan, Ormawa mengunggah revisi dan status kembali ke Terkirim untuk ditinjau ulang.</p>
                        </div>
                    </li>
                    <li class="process-step">
                        <span class="process-step__num" aria-hidden="true">4</span>
                        <div>
                            <h3>Disetujui</h3>
                            <p>Surat yang disetujui menghasilkan salinan PDF tervalidasi internal BEM UNSAP untuk diunduh.</p>
                        </div>
                    </li>
                </ol>
            </div>
        </div>
    </section>

    <section class="section section--navy" id="template" aria-labelledby="template-title">
        <div class="container">
            <div class="section-head section-head--split section-head--light">
                <div>
                    <span class="eyebrow">Layanan Informasi &amp; Panduan</span>
                    <h2 id="template-title">Pusat Informasi &amp; Panduan</h2>
                    <p>
                        Pilih fakultas tujuan untuk membaca ketentuan umum yang berlaku dan mengunduh template surat tanpa perlu masuk akun.
                    </p>
                </div>
                <a href="{{ route('public.template.index') }}" class="btn btn--gold btn--sm">Buka Direktori Lengkap &rarr;</a>
            </div>

            <div class="notice-callout" role="note" aria-label="Pemberitahuan batas layanan peminjaman ruangan">
                <strong>Informasi Penting:</strong>
                Portal ini hanya menyediakan informasi ketentuan dan template surat peminjaman ruangan.
                <strong>Tidak tersedia layanan pemesanan ruangan (booking), pengecekan jadwal ruang kosong, maupun persetujuan ruangan secara online.</strong>
                Setelah melengkapi surat, ajukan permohonan langsung kepada pihak fakultas terkait.
            </div>

            @if ($roomTemplates->isNotEmpty())
                <div class="faculty-layout" x-data="{ selectedId: {{ $roomTemplates->first()->id_info }} }">
                    <div class="faculty-selector" role="tablist" aria-label="Pilih fakultas">
                        @foreach ($roomTemplates as $tpl)
                            <button
                                type="button"
                                class="faculty-tab"
                                :class="{ 'is-active': selectedId === {{ $tpl->id_info }} }"
                                role="tab"
                                :aria-selected="(selectedId === {{ $tpl->id_info }}).toString()"
                                @click="selectedId = {{ $tpl->id_info }}"
                            >
                                <strong>{{ $tpl->nama_fakultas }}</strong>
                                <span>{{ strtoupper(pathinfo($tpl->file_template_surat, PATHINFO_EXTENSION)) }}</span>
                            </button>
                        @endforeach
                    </div>

                    <div>
                        @foreach ($roomTemplates as $tpl)
                            <article class="faculty-detail" x-show="selectedId === {{ $tpl->id_info }}" x-cloak aria-live="polite">
                                <span class="badge badge--navy">{{ $tpl->nama_fakultas }}</span>
                                <h3 style="margin-top: 0.65rem;">{{ $tpl->judul_template }}</h3>
                                <p style="white-space: pre-line; margin-top: 0.5rem;">{{ $tpl->ketentuan_umum }}</p>
                                <div class="faculty-actions" style="margin-top: 1rem;">
                                    <a href="{{ route('public.template.download', $tpl) }}" class="btn btn--navy btn--sm">
                                        Unduh Template ({{ strtoupper(pathinfo($tpl->file_template_surat, PATHINFO_EXTENSION)) }})
                                    </a>
                                    <a href="{{ route('public.template.index') }}" class="btn btn--ghost-dark btn--sm">
                                        Lihat Semua Ketentuan
                                    </a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            @else
                <div class="info-box" style="background: rgba(255,255,255,0.08); border-color: rgba(255,255,255,0.18); color: #fff;">
                    <strong>Belum Ada Template Diterbitkan</strong>
                    <p style="margin: 0.35rem 0 0;">Ketentuan ruangan dan template surat per fakultas belum dipublikasikan oleh Admin BEM.</p>
                </div>
            @endif
        </div>
    </section>
@endsection
