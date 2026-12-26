@extends('layouts.admin')

@section('title', 'Surat Masuk E-Surat — Admin BEM UNSAP')

@section('breadcrumb')
    <li><a href="{{ route('admin.dashboard') }}">Dashboard Admin</a></li>
    <li aria-current="page">Surat Masuk</li>
@endsection

@section('content')
    <div class="dash-page-head">
        <div>
            <span class="eyebrow eyebrow--dark">Peninjauan E-Surat</span>
            <h1>Daftar Surat Masuk E-Surat</h1>
            <p>
                Tinjau surat dari Ormawa, minta revisi dengan catatan perbaikan, atau terbitkan salinan PDF tervalidasi internal.
            </p>
        </div>
        <div class="dash-page-head__actions">
            <a href="{{ route('admin.arsip.index') }}" class="btn btn--ghost-dark btn--sm">Buka Arsip &amp; CSV</a>
        </div>
    </div>

    <section class="dash-card">
        <form method="GET" action="{{ route('admin.surat.index') }}" class="dash-toolbar">
            <input
                type="search"
                name="q"
                value="{{ $search }}"
                placeholder="Cari nomor surat, perihal, atau organisasi..."
            />
            <select name="status">
                <option value="">Semua Status</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected($activeStatus === $status->value)>
                        {{ $status->value }}
                    </option>
                @endforeach
            </select>
            <select name="jenis">
                <option value="">Semua Jenis Surat</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->value }}" @selected($activeCategory === $category->value)>
                        {{ $category->value }}
                    </option>
                @endforeach
            </select>
            <div class="table-actions">
                <button type="submit" class="btn btn--navy btn--sm">Filter</button>
                <a href="{{ route('admin.surat.index') }}" class="btn btn--ghost-dark btn--sm">Reset</a>
            </div>
        </form>

        <p class="results-count" aria-live="polite">
            Menampilkan {{ $letters->count() }} dari {{ $letters->total() }} surat masuk
        </p>

        @if ($letters->isNotEmpty())
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Nomor &amp; Ormawa</th>
                            <th scope="col">Jenis &amp; Perihal</th>
                            <th scope="col">Tanggal</th>
                            <th scope="col">Versi</th>
                            <th scope="col">Status</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($letters as $letter)
                            <tr>
                                <td>
                                    <strong>{{ $letter->nomor_surat }}</strong>
                                    <small style="display: block; color: var(--ink-500);">{{ $letter->user?->asal_organisasi ?? '-' }}</small>
                                </td>
                                <td>
                                    <small style="display: block; color: var(--ink-500);">{{ $letter->jenis_surat?->value ?? $letter->jenis_surat }}</small>
                                    <span>{{ $letter->perihal }}</span>
                                </td>
                                <td>{{ $letter->tgl_pengajuan?->setTimezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</td>
                                <td>v{{ $letter->current_version }}</td>
                                <td>@include('partials.esurat-status-badge', ['status' => $letter->status_terkini])</td>
                                <td>
                                    <div class="table-actions">
                                        <a href="{{ route('admin.surat.show', $letter) }}" class="btn btn--navy btn--sm">
                                            Detail &amp; Tinjau
                                        </a>
                                        <form method="POST" action="{{ route('admin.surat.archive', $letter) }}" style="margin: 0;">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn--ghost-dark btn--sm" title="Arsipkan surat ini">
                                                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <polyline points="21 8 21 21 3 21 3 8"></polyline>
                                                    <rect x="1" y="3" width="22" height="5"></rect>
                                                    <line x1="10" y1="12" x2="14" y2="12"></line>
                                                </svg>
                                                <span>Arsipkan</span>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="margin-top: 1.25rem;">
                {{ $letters->links() }}
            </div>
        @else
            @include('partials.empty-state', ['title' => 'Belum Ada Surat Masuk', 'message' => 'Tidak ada pengajuan surat masuk yang sesuai dengan filter.'])
        @endif
    </section>
@endsection
