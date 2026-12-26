@extends('layouts.ormawa')

@section('title', 'Riwayat E-Surat Ormawa — BEM UNSAP')

@section('breadcrumb')
    <li><a href="{{ route('ormawa.dashboard') }}">Dashboard</a></li>
    <li aria-current="page">Riwayat Surat</li>
@endsection

@section('content')
    <div class="dash-page-head">
        <div>
            <span class="eyebrow eyebrow--dark">{{ auth()->user()->asal_organisasi ?? 'Organisasi Mahasiswa' }}</span>
            <h1>Riwayat &amp; Pemantauan E-Surat</h1>
            <p>
                Daftar seluruh pengajuan E-Surat milik organisasi Anda, lengkap dengan status terkini, filter pencarian, dan akses unduhan dokumen.
            </p>
        </div>
        <div class="dash-page-head__actions">
            <a href="{{ route('ormawa.surat.create') }}" class="btn btn--navy">+ Ajukan E-Surat</a>
        </div>
    </div>

    <section class="dash-card">
        <form method="GET" action="{{ route('ormawa.surat.index') }}" class="dash-toolbar">
            <input
                type="search"
                name="q"
                value="{{ $search }}"
                placeholder="Cari nomor atau perihal surat..."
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
                <a href="{{ route('ormawa.surat.index') }}" class="btn btn--ghost-dark btn--sm">Reset</a>
            </div>
        </form>

        <p class="results-count" aria-live="polite">
            Menampilkan {{ $letters->count() }} dari {{ $letters->total() }} pengajuan surat
        </p>

        @if ($letters->isNotEmpty())
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Nomor Surat</th>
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
                                <td><strong>{{ $letter->nomor_surat }}</strong></td>
                                <td>
                                    <small style="display: block; color: var(--ink-500);">{{ $letter->jenis_surat?->value ?? $letter->jenis_surat }}</small>
                                    <span>{{ $letter->perihal }}</span>
                                </td>
                                <td>{{ $letter->tgl_pengajuan?->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</td>
                                <td>v{{ $letter->current_version }}</td>
                                <td>@include('partials.esurat-status-badge', ['status' => $letter->status_terkini])</td>
                                <td>
                                    <div class="table-actions">
                                        <a href="{{ route('ormawa.surat.show', $letter) }}" class="btn btn--ghost-dark btn--sm">Detail</a>
                                        @if ($letter->status_terkini === \App\Enums\LetterStatus::PERLU_REVISI)
                                            <a href="{{ route('ormawa.surat.revise-form', $letter) }}" class="btn btn--navy btn--sm">Revisi</a>
                                        @endif
                                        @if ($letter->status_terkini === \App\Enums\LetterStatus::DISETUJUI && $letter->file_tervalidasi_pdf)
                                            <a href="{{ route('ormawa.surat.approved-document', [$letter, 'download' => 1]) }}" class="btn btn--gold btn--sm">Unduh PDF</a>
                                        @endif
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
            @include('partials.empty-state', ['title' => 'Belum Ada Pengajuan E-Surat', 'message' => 'Tidak ada surat yang sesuai dengan filter atau Anda belum mengirim pengajuan E-Surat.'])
        @endif
    </section>
@endsection
