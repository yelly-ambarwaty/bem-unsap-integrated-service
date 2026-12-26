@extends('layouts.public')

@section('title', 'Pusat Informasi & Panduan — BEM UNSAP')
@section('page_key', 'template')

@section('content')
    <section class="page-banner">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <ol>
                    <li><a href="{{ url('/') }}">Beranda</a></li>
                    <li aria-current="page">Pusat Informasi &amp; Panduan</li>
                </ol>
            </nav>
            <div class="page-banner__head">
                <div>
                    <span class="eyebrow">Layanan Pusat Informasi &amp; Panduan</span>
                    <h1>Pusat Informasi &amp; Panduan</h1>
                    <p>
                        Pilih fakultas tujuan, baca persyaratan administratifnya, lalu unduh template surat berformat DOCX atau PDF tanpa perlu masuk akun.
                    </p>
                </div>
                <span class="badge badge--gold">Format Rujukan &mdash; Diajukan ke Fakultas</span>
            </div>
        </div>
    </section>

    <section class="section section--surface">
        <div class="container">
            @auth
                @if (auth()->user()->hasRole(\App\Enums\RoleName::ORMAWA))
                    <div class="ormawa-return-banner" style="margin-bottom: 1rem;">
                        <span>Masuk sebagai <strong>{{ auth()->user()->asal_organisasi ?? auth()->user()->nama_lengkap }}</strong>.</span>
                        <a href="{{ route('ormawa.dashboard') }}" class="btn btn--navy btn--sm">Kembali ke Dashboard Ormawa</a>
                    </div>
                @endif
            @endauth

            <div class="notice-callout notice-callout--light" role="note" aria-label="Batasan layanan ruangan">
                <strong>Batasan Layanan Peminjaman Ruangan:</strong>
                Halaman ini hanya menyediakan pedoman ketentuan dan template surat.
                <strong>Tidak ada fitur pemesanan ruangan (booking), kalender ketersediaan ruang fisik, maupun persetujuan ruangan secara online.</strong>
                Setelah mengisi dokumen, ajukan permohonan secara langsung ke tata usaha fakultas terkait.
            </div>

            <ol class="flow-strip" aria-label="Langkah penggunaan Pusat Informasi dan Panduan">
                <li><strong>1. Pilih Fakultas</strong><span>Temukan fakultas tujuan kegiatan</span></li>
                <li><strong>2. Baca Ketentuan</strong><span>Pahami batas waktu &amp; syarat berkas</span></li>
                <li><strong>3. Unduh Template</strong><span>Pilih berkas DOCX atau PDF</span></li>
                <li><strong>4. Lengkapi Surat</strong><span>Isi data kegiatan &amp; penanggung jawab</span></li>
                <li><strong>5. Ajukan ke Fakultas</strong><span>Serahkan langsung di luar website</span></li>
            </ol>

            <form method="GET" action="{{ route('public.template.index') }}" class="toolbar-panel" aria-label="Pencarian template fakultas">
                <div class="search-field">
                    <label for="template-search" class="sr-only">Cari fakultas atau kata kunci template</label>
                    <input
                        type="search"
                        id="template-search"
                        name="q"
                        value="{{ $search }}"
                        placeholder="Cari nama fakultas, judul template, atau ketentuan..."
                    />
                </div>
                <div class="filter-bar">
                    <button type="submit" class="btn btn--navy btn--sm">Cari</button>
                    @if ($search !== '')
                        <a href="{{ route('public.template.index') }}" class="btn btn--ghost-dark btn--sm">Reset</a>
                    @endif
                </div>
            </form>

            <p class="results-count" aria-live="polite">
                Menampilkan {{ $templates->count() }} dari {{ $templates->total() }} entri fakultas terbit
            </p>

            @if ($templates->isNotEmpty())
                <div class="template-directory">
                    @foreach ($templates as $info)
                        @php
                            $ext = strtoupper(pathinfo($info->file_template_surat, PATHINFO_EXTENSION));
                        @endphp
                        <article class="template-card">
                            <div class="template-card__head">
                                <div>
                                    <span class="badge badge--navy">{{ $info->nama_fakultas }}</span>
                                    <h2>{{ $info->judul_template }}</h2>
                                </div>
                                <div class="template-card__meta">
                                    <span class="badge badge--demo">{{ $ext }}</span>
                                    <span class="template-card__updated">
                                        Diperbarui {{ $info->tgl_diperbarui?->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB
                                    </span>
                                </div>
                            </div>

                            <h3 class="faculty-rules-heading">Ketentuan Administratif Fakultas</h3>
                            <p style="white-space: pre-line; margin: 0 0 1rem; color: var(--ink-700);">{{ $info->ketentuan_umum }}</p>

                            <div class="faculty-actions">
                                <a href="{{ route('public.template.download', $info) }}" class="btn btn--navy btn--sm">
                                    Unduh Template ({{ $ext }})
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div style="margin-top: 1.5rem;">
                    {{ $templates->links() }}
                </div>
            @else
                <div class="empty-state">
                    <h3>Template Fakultas Belum Tersedia</h3>
                    <p>Tidak ada data Pusat Informasi &amp; Panduan terbit yang sesuai pencarian.</p>
                    @if ($search !== '')
                        <a href="{{ route('public.template.index') }}" class="btn btn--navy btn--sm">Tampilkan Semua Fakultas</a>
                    @endif
                </div>
            @endif
        </div>
    </section>
@endsection
