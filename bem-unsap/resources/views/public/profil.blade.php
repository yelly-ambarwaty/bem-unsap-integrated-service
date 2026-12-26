@extends('layouts.public')

@section('title', 'Profil & Struktur Kabinet — BEM UNSAP')
@section('page_key', 'profil')

@section('content')
    <section class="page-banner">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <ol>
                    <li><a href="{{ url('/') }}">Beranda</a></li>
                    <li aria-current="page">Profil &amp; Kabinet</li>
                </ol>
            </nav>
            <div class="page-banner__head">
                <div>
                    <span class="eyebrow">Profil Kelembagaan</span>
                    <h1>Profil &amp; Struktur Kabinet BEM UNSAP</h1>
                    <p>
                        Mengenal visi, misi, struktur kepengurusan, serta kontak resmi Badan Eksekutif Mahasiswa Universitas Sebelas April.
                    </p>
                </div>
                <span class="badge badge--gold">Identitas Kabinet</span>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="cabinet-banner">
                <div>
                    <span class="meta-label">Identitas Kabinet</span>
                    <h2>Badan Eksekutif Mahasiswa UNSAP</h2>
                </div>
                <div>
                    <span class="meta-label">Sumber Data</span>
                    <strong>Direktori Terpublikasi Resmi</strong>
                </div>
            </div>

            @if ($visiMisi->isNotEmpty())
                <div class="vision-grid">
                    @foreach ($visiMisi as $index => $item)
                        <article class="info-box {{ $index === 0 ? 'info-box--navy' : '' }}">
                            <span class="badge {{ $index === 0 ? 'badge--gold' : 'badge--navy' }}">Visi &amp; Misi</span>
                            <h3>{{ $item->judul }}</h3>
                            <p style="white-space: pre-line; line-height: 1.65;">{{ $item->isi_konten }}</p>
                        </article>
                    @endforeach
                </div>
            @else
                @include('partials.empty-state', ['title' => 'Visi & Misi Belum Diterbitkan', 'message' => 'Informasi visi dan misi kabinet belum dipublikasikan.'])
            @endif
        </div>
    </section>

    <section class="section section--surface" aria-labelledby="struktur-title">
        <div class="container">
            <div class="section-head">
                <span class="eyebrow eyebrow--dark">Tata Kelola Organisasi</span>
                <h2 id="struktur-title">Struktur Organisasi &amp; Susunan Kabinet</h2>
                <p>Daftar pimpinan dan kementerian pelaksana program kerja BEM UNSAP yang telah diterbitkan.</p>
            </div>

            @if ($strukturKabinet->isNotEmpty())
                <div class="structure-grid">
                    @foreach ($strukturKabinet as $member)
                        <article class="structure-group">
                            <h3>{{ $member->judul }}</h3>
                            <p style="margin: 0; font-size: 0.92rem; line-height: 1.65; color: var(--ink-700); white-space: pre-line;">{{ $member->isi_konten }}</p>
                        </article>
                    @endforeach
                </div>
            @else
                @include('partials.empty-state', ['title' => 'Struktur Kabinet Belum Diterbitkan', 'message' => 'Belum ada entri struktur kabinet yang dipublikasikan.'])
            @endif
        </div>
    </section>

    <section class="section" id="kontak-sekretariat" aria-labelledby="kontak-title">
        <div class="container">
            <div class="section-head">
                <span class="eyebrow eyebrow--dark">Informasi Layanan</span>
                <h2 id="kontak-title">Kontak Resmi Sekretariat BEM UNSAP</h2>
            </div>

            @if ($kontak->isNotEmpty())
                @include('partials.kontak-list', ['items' => $kontak])
            @else
                @include('partials.empty-state', ['title' => 'Kontak Belum Diterbitkan', 'message' => 'Kontak resmi Sekretariat BEM UNSAP belum dipublikasikan.'])
            @endif
        </div>
    </section>
@endsection
