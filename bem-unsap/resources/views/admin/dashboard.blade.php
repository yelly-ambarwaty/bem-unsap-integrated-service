@extends('layouts.admin')

@section('title', 'Dashboard Admin BEM — Portal Layanan Terpadu BEM UNSAP')

@section('breadcrumb')
    <li><a href="{{ url('/') }}">Website Publik</a></li>
    <li aria-current="page">Dashboard Admin BEM</li>
@endsection

@section('content')
    <div class="dash-page-head">
        <div>
            <span class="eyebrow eyebrow--dark">Admin BEM</span>
            <h1>Dashboard Pengelolaan BEM UNSAP</h1>
            <p>
                Pantau surat masuk dari Organisasi Mahasiswa (Ormawa), lanjutkan peninjauan dokumen PDF, kelola akun Ormawa, serta mutakhirkan informasi portal publik.
            </p>
        </div>
        <div class="dash-page-head__actions">
            <a href="{{ route('admin.surat.index') }}" class="btn btn--navy">Buka Surat Masuk</a>
        </div>
    </div>

    <section aria-label="Ringkasan statistik persuratan dan portal">
        <div class="admin-stats-grid">
            <article class="stat-card">
                <span class="stat-card__label">Total Surat</span>
                <strong class="stat-card__value">{{ $stats['total'] }}</strong>
                <span class="stat-card__sub">Seluruh pengajuan Ormawa</span>
            </article>
            <article class="stat-card stat-card--gold">
                <span class="stat-card__label">Terkirim</span>
                <strong class="stat-card__value">{{ $stats['terkirim'] }}</strong>
                <span class="stat-card__sub">Menunggu peninjauan</span>
            </article>
            <article class="stat-card stat-card--info">
                <span class="stat-card__label">Dalam Peninjauan</span>
                <strong class="stat-card__value">{{ $stats['peninjauan'] }}</strong>
                <span class="stat-card__sub">Sedang diperiksa BEM</span>
            </article>
            <article class="stat-card stat-card--warn">
                <span class="stat-card__label">Perlu Revisi</span>
                <strong class="stat-card__value">{{ $stats['revisi'] }}</strong>
                <span class="stat-card__sub">Menunggu perbaikan Ormawa</span>
            </article>
            <article class="stat-card stat-card--success">
                <span class="stat-card__label">Disetujui</span>
                <strong class="stat-card__value">{{ $stats['disetujui'] }}</strong>
                <span class="stat-card__sub">Salinan tervalidasi terbit</span>
            </article>
            <article class="stat-card stat-card--teal">
                <span class="stat-card__label">Akun Ormawa Aktif</span>
                <strong class="stat-card__value">{{ $stats['active_ormawa'] }}</strong>
                <span class="stat-card__sub">Ormawa terdaftar aktif</span>
            </article>
            <article class="stat-card stat-card--accent-dark">
                <span class="stat-card__label">Template Terbit</span>
                <strong class="stat-card__value">{{ $stats['published_templates'] }}</strong>
                <span class="stat-card__sub">Fakultas tampil di portal</span>
            </article>
        </div>
    </section>

    <div class="dash-grid-2">
        <section class="dash-card" aria-labelledby="admin-recent-title">
            <div class="dash-card__head">
                <h2 id="admin-recent-title">Pengajuan Surat Terbaru</h2>
                <a href="{{ route('admin.surat.index') }}" class="btn btn--ghost-dark btn--sm">Lihat Semua Antrean &rarr;</a>
            </div>

            @if ($recentLetters->isNotEmpty())
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th scope="col">Nomor &amp; Ormawa</th>
                                <th scope="col">Jenis &amp; Perihal</th>
                                <th scope="col">Tanggal</th>
                                <th scope="col">Status</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentLetters as $letter)
                                <tr>
                                    <td>
                                        <strong>{{ $letter->nomor_surat }}</strong>
                                        <small style="display: block; color: var(--ink-500);">{{ $letter->user?->asal_organisasi ?? '-' }}</small>
                                    </td>
                                    <td>
                                        <small style="display: block; color: var(--ink-500);">{{ $letter->jenis_surat?->value ?? $letter->jenis_surat }}</small>
                                        <span>{{ $letter->perihal }}</span>
                                    </td>
                                    <td>{{ $letter->tgl_pengajuan?->timezone('Asia/Jakarta')->format('d M Y') }}</td>
                                    <td>@include('partials.esurat-status-badge', ['status' => $letter->status_terkini])</td>
                                    <td>
                                        <a href="{{ route('admin.surat.show', $letter) }}" class="btn btn--ghost-dark btn--sm">Tinjau</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="empty-state empty-state--compact">
                    <p>Belum ada pengajuan E-Surat yang tercatat.</p>
                </div>
            @endif
        </section>

        <div class="dash-stack">
            <section class="dash-card" aria-labelledby="pending-queue-title">
                <div class="dash-card__head">
                    <h2 id="pending-queue-title">Antrean Peninjauan Prioritas</h2>
                    <span class="badge badge--demo">{{ $pendingQueue->count() }} surat</span>
                </div>

                @if ($pendingQueue->isNotEmpty())
                    <div class="revision-list">
                        @foreach ($pendingQueue as $item)
                            <article class="revision-item" style="border-left-color: var(--navy-700); background: var(--navy-50);">
                                <div class="revision-item__top">
                                    <strong>{{ $item->user?->asal_organisasi ?? '-' }}</strong>
                                    @include('partials.esurat-status-badge', ['status' => $item->status_terkini])
                                </div>
                                <p class="revision-item__note">{{ $item->nomor_surat }} &middot; {{ $item->perihal }}</p>
                                <a href="{{ route('admin.surat.show', $item) }}" class="btn btn--navy btn--sm">Detail &amp; Tinjau</a>
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="empty-state empty-state--compact">
                        <p>Tidak ada surat berstatus Terkirim atau Dalam Peninjauan saat ini.</p>
                    </div>
                @endif
            </section>

            <section class="dash-card" aria-labelledby="followup-title">
                <div class="dash-card__head">
                    <h2 id="followup-title">Menunggu Revisi Ormawa</h2>
                    <span class="badge badge--demo">{{ $waitingRevision->count() }} surat</span>
                </div>

                @if ($waitingRevision->isNotEmpty())
                    <div class="revision-list">
                        @foreach ($waitingRevision as $item)
                            <article class="revision-item">
                                <div class="revision-item__top">
                                    <strong>{{ $item->user?->asal_organisasi ?? '-' }}</strong>
                                    @include('partials.esurat-status-badge', ['status' => $item->status_terkini])
                                </div>
                                <p class="revision-item__note">{{ $item->nomor_surat }} &middot; {{ $item->perihal }}</p>
                                <a href="{{ route('admin.surat.show', $item) }}" class="btn btn--ghost-dark btn--sm">Lihat Detail</a>
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="empty-state empty-state--compact">
                        <p>Tidak ada surat yang sedang menunggu perbaikan dari Ormawa.</p>
                    </div>
                @endif
            </section>

            <section class="dash-card" aria-labelledby="admin-shortcuts-title">
                <div class="dash-card__head">
                    <h2 id="admin-shortcuts-title">Akses Cepat Administrasi</h2>
                </div>
                <div class="shortcuts-grid">
                    <a href="{{ route('admin.surat.index') }}" class="shortcut-link">
                        <span>Kelola Surat Masuk E-Surat</span>
                        <span>&rarr;</span>
                    </a>
                    <a href="{{ route('admin.arsip.index') }}" class="shortcut-link">
                        <span>Arsip &amp; Ekspor CSV Persuratan</span>
                        <span>&rarr;</span>
                    </a>
                    <a href="{{ route('admin.akun.index') }}" class="shortcut-link">
                        <span>Tambah / Aktivasi Akun Ormawa</span>
                        <span>&rarr;</span>
                    </a>
                    <a href="{{ route('admin.konten.index', ['kategori' => 'berita']) }}" class="shortcut-link">
                        <span>Terbitkan Berita Kegiatan BEM</span>
                        <span>&rarr;</span>
                    </a>
                    <a href="{{ route('admin.template.index') }}" class="shortcut-link">
                        <span>Perbarui Pusat Informasi &amp; Panduan</span>
                        <span>&rarr;</span>
                    </a>
                </div>
            </section>
        </div>
    </div>
@endsection
