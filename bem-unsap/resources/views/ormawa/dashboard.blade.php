@extends('layouts.ormawa')

@section('title', 'Dashboard Pengurus Ormawa — BEM UNSAP')

@section('breadcrumb')
    <li><a href="{{ url('/') }}">Beranda</a></li>
    <li aria-current="page">Dashboard Ormawa</li>
@endsection

@section('content')
    <div class="dash-page-head">
        <div>
            <span class="eyebrow eyebrow--dark">{{ auth()->user()->asal_organisasi ?? 'Organisasi Mahasiswa' }}</span>
            <h1>Dashboard Pengurus Ormawa</h1>
            <p>
                Pantau ringkasan pengajuan E-Surat, tindak lanjuti surat yang memerlukan revisi, dan akses layanan administrasi organisasi Anda.
            </p>
        </div>
        <div class="dash-page-head__actions">
            <a href="{{ route('ormawa.surat.create') }}" class="btn btn--navy">Ajukan E-Surat</a>
        </div>
    </div>

    <section aria-label="Statistik pengajuan surat">
        <div class="stats-grid">
            <article class="stat-card">
                <span class="stat-card__label">Total Surat</span>
                <strong class="stat-card__value">{{ $stats['total'] }}</strong>
                <span class="stat-card__sub">Semua pengajuan organisasi</span>
            </article>
            <article class="stat-card">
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
                <span class="stat-card__sub">Membutuhkan perbaikan</span>
            </article>
            <article class="stat-card stat-card--success">
                <span class="stat-card__label">Disetujui</span>
                <strong class="stat-card__value">{{ $stats['disetujui'] }}</strong>
                <span class="stat-card__sub">Salinan siap diunduh</span>
            </article>
        </div>
    </section>

    <div class="dash-grid-2">
        <section class="dash-card" aria-labelledby="recent-title">
            <div class="dash-card__head">
                <h2 id="recent-title">Pengajuan E-Surat Terbaru</h2>
                <a href="{{ route('ormawa.surat.index') }}" class="btn btn--ghost-dark btn--sm">Lihat Semua &rarr;</a>
            </div>

            @if ($recentLetters->isNotEmpty())
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th scope="col">Nomor Surat</th>
                                <th scope="col">Jenis &amp; Perihal</th>
                                <th scope="col">Tanggal</th>
                                <th scope="col">Status</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentLetters as $letter)
                                <tr>
                                    <td><strong>{{ $letter->nomor_surat }}</strong></td>
                                    <td>
                                        <small style="display: block; color: var(--ink-500);">{{ $letter->jenis_surat?->value ?? $letter->jenis_surat }}</small>
                                        <span>{{ $letter->perihal }}</span>
                                    </td>
                                    <td>{{ $letter->tgl_pengajuan?->timezone('Asia/Jakarta')->format('d M Y') }}</td>
                                    <td>@include('partials.esurat-status-badge', ['status' => $letter->status_terkini])</td>
                                    <td>
                                        <a href="{{ route('ormawa.surat.show', $letter) }}" class="btn btn--ghost-dark btn--sm">Detail</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="empty-state empty-state--compact">
                    <p>Belum ada pengajuan E-Surat dari organisasi Anda.</p>
                </div>
            @endif
        </section>

        <div class="dash-stack">
            <section class="dash-card" aria-labelledby="revision-panel-title">
                <div class="dash-card__head">
                    <h2 id="revision-panel-title">Surat Perlu Revisi</h2>
                    <span class="badge badge--demo">{{ $revisionLetters->count() }} surat</span>
                </div>

                @if ($revisionLetters->isNotEmpty())
                    <div class="revision-list">
                        @foreach ($revisionLetters as $revLetter)
                            @php
                                $note = $revLetter->trackingSurat
                                    ->where('status_tahapan', \App\Enums\LetterStatus::PERLU_REVISI)
                                    ->first()?->catatan_revisi;
                            @endphp
                            <article class="revision-item">
                                <div class="revision-item__top">
                                    <strong>{{ $revLetter->nomor_surat }}</strong>
                                    @include('partials.esurat-status-badge', ['status' => $revLetter->status_terkini])
                                </div>
                                <p class="revision-item__note">{{ $revLetter->perihal }}</p>
                                @if ($note)
                                    <p class="revision-item__meta" style="margin-bottom: 0.6rem;">Catatan: {{ $note }}</p>
                                @endif
                                <div class="table-actions">
                                    <a href="{{ route('ormawa.surat.revise-form', $revLetter) }}" class="btn btn--navy btn--sm">Unggah Revisi</a>
                                    <a href="{{ route('ormawa.surat.show', $revLetter) }}" class="btn btn--ghost-dark btn--sm">Detail</a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="empty-state empty-state--compact">
                        <p>Tidak ada surat yang memerlukan revisi saat ini.</p>
                    </div>
                @endif
            </section>

            <section class="dash-card" aria-labelledby="shortcuts-title">
                <div class="dash-card__head">
                    <h2 id="shortcuts-title">Akses Cepat</h2>
                </div>
                <div class="shortcuts-grid">
                    <a href="{{ route('ormawa.surat.create') }}" class="shortcut-link">
                        <span>Ajukan E-Surat Baru</span>
                        <span>&rarr;</span>
                    </a>
                    <a href="{{ route('ormawa.surat.index') }}" class="shortcut-link">
                        <span>Riwayat &amp; Tracking Surat</span>
                        <span>&rarr;</span>
                    </a>
                    <a href="{{ route('public.template.index') }}" class="shortcut-link">
                        <span>Pusat Informasi &amp; Panduan</span>
                        <span>&rarr;</span>
                    </a>
                    <a href="{{ route('ormawa.profil.edit') }}" class="shortcut-link">
                        <span>Profil Akun Ormawa</span>
                        <span>&rarr;</span>
                    </a>
                </div>
            </section>
        </div>
    </div>
@endsection
