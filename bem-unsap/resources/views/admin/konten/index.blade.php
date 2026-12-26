@php
    $activeCat = $kategori ?? ($activeCategory ?: null);
    $heading = $pageTitle ?? ($activeCat
        ? 'Kelola ' . ($categoryLabels[$activeCat] ?? ucwords(str_replace('_', ' ', $activeCat)))
        : 'Kelola Semua Konten');
    $eyebrowLabel = $eyebrow ?? 'CMS Portal Publik';
    $desc = $subtitle ?? 'Kelola konten publik resmi BEM UNSAP.';
    $resetUrl = route('admin.konten.index', $activeCat ? ['kategori' => $activeCat] : []);
    $showAgendaDateColumn = ! $activeCat || $activeCat === \App\Enums\ContentCategory::AGENDA->value;
@endphp
@extends('layouts.admin')

@section('title', $heading . ' — Admin BEM UNSAP')

@section('breadcrumb')
    <li><a href="{{ route('admin.dashboard') }}">Dashboard Admin</a></li>
    <li aria-current="page">{{ $eyebrowLabel }}</li>
@endsection

@section('content')
    <div class="dash-page-head">
        <div>
            <span class="eyebrow eyebrow--dark">{{ $eyebrowLabel }}</span>
            <h1>{{ $heading }}</h1>
            <p>{{ $desc }}</p>
        </div>
        <div class="dash-page-head__actions">
            <a href="{{ route('admin.konten.create', ['kategori' => $activeCat]) }}" class="btn btn--navy">
                + Tambah Konten
            </a>
        </div>
    </div>

    <section class="dash-card">
        <form method="GET" action="{{ route('admin.konten.index') }}" class="dash-toolbar">
            @if ($activeCat)
                <input type="hidden" name="kategori" value="{{ $activeCat }}" />
            @endif
            <input
                id="q"
                name="q"
                type="search"
                value="{{ $search }}"
                placeholder="Cari judul atau isi konten..."
            />
            @if (! $activeCat)
                <select id="kategori" name="kategori">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->value }}" @selected($activeCat === $cat->value)>
                            {{ $categoryLabels[$cat->value] ?? $cat->value }}
                        </option>
                    @endforeach
                </select>
            @endif
            <select id="status" name="status">
                <option value="">Semua Status</option>
                <option value="published" @selected($status === 'published')>Terbit</option>
                <option value="draft" @selected($status === 'draft')>Draf</option>
            </select>
            <div class="table-actions">
                <button type="submit" class="btn btn--navy btn--sm">Filter</button>
                <a href="{{ $resetUrl }}" class="btn btn--ghost-dark btn--sm">Reset</a>
            </div>
        </form>

        <p class="results-count" aria-live="polite">
            Menampilkan {{ $items->count() }} dari {{ $items->total() }} entri konten
        </p>

        @if ($items->isNotEmpty())
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Kategori</th>
                            <th scope="col">Judul &amp; Ringkasan</th>
                            @if ($showAgendaDateColumn)
                                <th scope="col">Tanggal Agenda</th>
                            @endif
                            <th scope="col">Status</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $item)
                            @php
                                $catKey = $item->kategori_konten instanceof \App\Enums\ContentCategory
                                    ? $item->kategori_konten->value
                                    : (string) $item->kategori_konten;
                            @endphp
                            <tr>
                                <td><span class="badge badge--navy">{{ $categoryLabels[$catKey] ?? $catKey }}</span></td>
                                <td>
                                    <strong>{{ $item->judul }}</strong>
                                    <small style="display: block; color: var(--ink-500); margin-top: 0.2rem;">
                                        {{ \Illuminate\Support\Str::limit($item->isi_konten, 95) }}
                                    </small>
                                </td>
                                @if ($showAgendaDateColumn)
                                    <td>{{ $item->tanggal_agenda ? $item->tanggal_agenda->format('d M Y') : '-' }}</td>
                                @endif
                                <td>
                                    <span class="state-pill {{ $item->is_published ? 'state-pill--active' : 'state-pill--inactive' }}">
                                        {{ $item->is_published ? 'Terbit' : 'Draf' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <a href="{{ route('admin.konten.edit', $item) }}" class="btn btn--ghost-dark btn--sm">Sunting</a>
                                        <form method="POST" action="{{ route('admin.konten.toggle-publish', $item) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn--ghost-dark btn--sm">
                                                {{ $item->is_published ? 'Sembunyikan' : 'Terbitkan' }}
                                            </button>
                                        </form>
                                        <form
                                            method="POST"
                                            action="{{ route('admin.konten.destroy', $item) }}"
                                            data-confirm-badge="Hapus Konten Portal"
                                            data-confirm-title="Hapus Konten Ini?"
                                            data-confirm-message="Konten &quot;{{ $item->judul }}&quot; akan dihapus permanen beserta lampiran gambar jika tidak dipakai entri lain."
                                            data-confirm-label="Hapus Permanen"
                                            data-confirm-tone="danger"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn--danger-outline btn--sm">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="margin-top: 1.25rem;">
                {{ $items->links() }}
            </div>
        @else
            @include('partials.empty-state', ['title' => 'Belum Ada Konten Terdaftar', 'message' => 'Belum ada entri konten yang sesuai dengan kategori atau filter pencarian.'])
        @endif
    </section>
@endsection
