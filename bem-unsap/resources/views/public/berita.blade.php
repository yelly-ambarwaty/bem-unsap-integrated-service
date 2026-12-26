@extends('layouts.public')

@section('title', 'Berita & Kegiatan — BEM UNSAP')
@section('page_key', 'berita')

@section('content')
    <section class="page-banner">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <ol>
                    <li><a href="{{ url('/') }}">Beranda</a></li>
                    <li aria-current="page">Berita &amp; Kegiatan</li>
                </ol>
            </nav>
            <div class="page-banner__head">
                <div>
                    <span class="eyebrow">Publikasi Organisasi</span>
                    <h1>Berita &amp; Pengumuman BEM UNSAP</h1>
                    <p>
                        Informasi kegiatan kemahasiswaan, pengumuman administrasi, dan pembaruan layanan untuk seluruh mahasiswa UNSAP.
                    </p>
                </div>
                <span class="badge badge--gold">Publikasi Resmi</span>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            @php
                $showFeatured = $search === '' && $articles->currentPage() === 1 && $articles->count() > 0;
                $featured = $showFeatured ? $articles->first() : null;
                $gridItems = $showFeatured ? $articles->slice(1) : $articles;
            @endphp

            @if ($featured)
                <div class="featured-wrap">
                    <article class="featured-news-card">
                        <div class="featured-news-card__media">
                            @if ($featured->lampiran_media)
                                <img
                                    src="{{ route('public.media.show', $featured) }}"
                                    alt="{{ $featured->judul }}"
                                    style="width: 100%; height: 100%; object-fit: cover; border-radius: var(--radius-md);"
                                />
                            @else
                                <div class="featured-monogram" aria-hidden="true">BEM</div>
                            @endif
                        </div>
                        <div class="featured-news-card__body">
                            <div class="news-card__top">
                                <span class="badge badge--gold">Berita Terbaru</span>
                                <span class="news-card__date">{{ $featured->created_at?->timezone('Asia/Jakarta')->format('d M Y') }}</span>
                            </div>
                            <h2>{{ $featured->judul }}</h2>
                            <p>{{ \Illuminate\Support\Str::limit($featured->isi_konten, 220) }}</p>
                            <a href="{{ route('public.berita.show', $featured) }}" class="btn btn--navy btn--sm">
                                Baca Artikel Lengkap
                            </a>
                        </div>
                    </article>
                </div>
            @endif

            <form method="GET" action="{{ route('public.berita.index') }}" class="toolbar-panel" aria-label="Pencarian berita">
                <div class="search-field">
                    <label for="news-search" class="sr-only">Cari berita atau pengumuman</label>
                    <input
                        type="search"
                        id="news-search"
                        name="q"
                        value="{{ $search }}"
                        placeholder="Cari judul atau kata kunci berita..."
                    />
                </div>
                <div class="filter-bar">
                    <button type="submit" class="btn btn--navy btn--sm">Cari</button>
                    @if ($search !== '')
                        <a href="{{ route('public.berita.index') }}" class="btn btn--ghost-dark btn--sm">Reset</a>
                    @endif
                </div>
            </form>

            <p class="results-count" aria-live="polite">
                Menampilkan {{ $articles->count() }} dari {{ $articles->total() }} publikasi terbit
            </p>

            @if ($articles->isNotEmpty())
                @if ($gridItems->isNotEmpty())
                    <div class="news-grid">
                        @foreach ($gridItems as $article)
                            <article class="news-card">
                                @if ($article->lampiran_media)
                                    <img
                                        src="{{ route('public.media.show', $article) }}"
                                        alt="{{ $article->judul }}"
                                        style="width: 100%; height: 165px; object-fit: cover; border-radius: 8px; margin-bottom: 0.75rem;"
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
                @endif
            @else
                <div class="empty-state">
                    <h3>Belum Ada Publikasi Berita</h3>
                    <p>Tidak ada berita atau pengumuman terbit yang sesuai dengan pencarian.</p>
                    @if ($search !== '')
                        <a href="{{ route('public.berita.index') }}" class="btn btn--navy btn--sm">Tampilkan Semua Berita</a>
                    @endif
                </div>
            @endif

            <div style="margin-top: 1.5rem;">
                {{ $articles->links() }}
            </div>
        </div>
    </section>
@endsection
