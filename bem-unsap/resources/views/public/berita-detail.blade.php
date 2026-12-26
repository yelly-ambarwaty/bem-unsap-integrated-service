@extends('layouts.public')

@section('title', $article->judul . ' — Berita BEM UNSAP')
@section('page_key', 'berita')

@section('content')
    <section class="page-banner page-banner--compact">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <ol>
                    <li><a href="{{ url('/') }}">Beranda</a></li>
                    <li><a href="{{ route('public.berita.index') }}">Berita &amp; Kegiatan</a></li>
                    <li aria-current="page">{{ \Illuminate\Support\Str::limit($article->judul, 50) }}</li>
                </ol>
            </nav>
        </div>
    </section>

    <section class="section">
        <div class="container container--narrow">
            <article class="article-detail">
                <div class="news-card__top" style="margin-bottom: 0.75rem;">
                    <span class="badge badge--navy">Berita &amp; Pengumuman</span>
                    <span class="news-card__date">
                        Diterbitkan {{ $article->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB
                    </span>
                </div>

                <h1>{{ $article->judul }}</h1>

                @if ($article->lampiran_media)
                    <figure style="margin: 1.25rem 0;">
                        <img
                            src="{{ route('public.media.show', $article) }}"
                            alt="{{ $article->judul }}"
                            style="width: 100%; max-height: 440px; object-fit: contain; border-radius: var(--radius-md); border: 1px solid var(--border-200); background: var(--navy-50);"
                        />
                    </figure>
                @endif

                <div class="article-detail__content" style="white-space: pre-line; margin-top: 1rem;">{{ $article->isi_konten }}</div>

                <div style="margin-top: 2rem; padding-top: 1.25rem; border-top: 1px solid var(--border-200);">
                    <a href="{{ route('public.berita.index') }}" class="btn btn--ghost-dark btn--sm">
                        &larr; Kembali ke Daftar Berita
                    </a>
                </div>
            </article>
        </div>
    </section>

    @if ($relatedArticles->isNotEmpty())
        <section class="section section--surface" aria-labelledby="related-title">
            <div class="container">
                <div class="section-head">
                    <span class="eyebrow eyebrow--dark">Bacaan Lainnya</span>
                    <h2 id="related-title">Berita &amp; Pengumuman Lainnya</h2>
                </div>
                <div class="news-grid news-grid--2">
                    @foreach ($relatedArticles as $related)
                        <article class="news-card">
                            <div class="news-card__top">
                                <span class="badge badge--navy">Berita</span>
                                <span class="news-card__date">{{ $related->created_at?->timezone('Asia/Jakarta')->format('d M Y') }}</span>
                            </div>
                            <h3>{{ $related->judul }}</h3>
                            <p>{{ \Illuminate\Support\Str::limit($related->isi_konten, 120) }}</p>
                            <a href="{{ route('public.berita.show', $related) }}" class="btn btn--ghost-dark btn--sm">
                                Baca Selengkapnya
                            </a>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
