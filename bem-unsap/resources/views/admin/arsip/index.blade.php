@php
    use App\Enums\ArchiveType;
    use App\Enums\LetterStatus;

    $initialTab = session('arsip_tab')
        ?? (request()->hasAny(['bem_page', 'bem_q', 'bem_jenis']) ? 'bem' : request()->query('tab', 'ormawa'));
    if (! in_array($initialTab, ['ormawa', 'bem'], true)) {
        $initialTab = 'ormawa';
    }
@endphp
@extends('layouts.admin')

@section('title', 'Arsip Persuratan Admin BEM — BEM UNSAP')

@section('breadcrumb')
    <li><a href="{{ route('admin.dashboard') }}">Dashboard Admin</a></li>
    <li aria-current="page">Arsip Persuratan</li>
@endsection

@section('content')
    <div class="dash-page-head">
        <div>
            <span class="eyebrow eyebrow--dark">Repositori Terpusat</span>
            <h1>Arsip Persuratan E-Surat BEM UNSAP</h1>
            <p>
                Telusuri seluruh arsip pengajuan surat lintas organisasi, filter berdasarkan periode atau status, dan ekspor data terfilter ke CSV.
            </p>
        </div>
        <div class="dash-page-head__actions">
            <a href="{{ route('admin.arsip-bem.create') }}" class="btn btn--gold">
                + Unggah Surat BEM
            </a>
            <a href="{{ route('admin.arsip.export-csv', request()->query()) }}" class="btn btn--navy">
                Ekspor CSV Terfilter
            </a>
        </div>
    </div>

    <div x-data="{ activeTab: @js($initialTab) }">
        <div class="tabs" role="tablist" aria-label="Kategori Repositori Arsip" style="margin-bottom: 1.15rem;">
            <button
                type="button"
                class="tab-btn"
                :class="{ 'is-active': activeTab === 'ormawa' }"
                role="tab"
                :aria-selected="(activeTab === 'ormawa').toString()"
                @click="activeTab = 'ormawa'"
            >
                Surat Ormawa (Diarsipkan) ({{ $letters->total() }})
            </button>
            <button
                type="button"
                class="tab-btn"
                :class="{ 'is-active': activeTab === 'bem' }"
                role="tab"
                :aria-selected="(activeTab === 'bem').toString()"
                @click="activeTab = 'bem'"
            >
                Arsip Mandiri BEM ({{ $bemArchives->total() }})
            </button>
        </div>

        <section class="dash-card" x-show="activeTab === 'ormawa'" role="tabpanel">
        <form method="GET" action="{{ route('admin.arsip.index') }}" class="filters-bar" style="grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));">
            <div class="form-group">
                <label for="q">Kata Kunci</label>
                <input
                    id="q"
                    type="search"
                    name="q"
                    value="{{ $filters['q'] }}"
                    placeholder="Nomor, perihal, atau organisasi..."
                />
            </div>

            <div class="form-group">
                <label for="org">Organisasi</label>
                <select id="org" name="org">
                    <option value="">Semua Organisasi</option>
                    @foreach ($organizations as $org)
                        <option value="{{ $org }}" @selected($filters['org'] === $org)>{{ $org }}</option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label for="jenis">Jenis Surat</label>
                <select id="jenis" name="jenis">
                    <option value="">Semua Jenis</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->value }}" @selected($filters['jenis'] === $category->value)>
                            {{ $category->value }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">Semua Status</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>
                            {{ $status->value }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group" style="grid-column: span 2;">
                <label>Pintasan Waktu</label>
                <div style="display: flex; gap: 0.5rem;">
                    <button type="button" class="btn btn--ghost-dark btn--sm" onclick="setDateRange('week')">Minggu Ini</button>
                    <button type="button" class="btn btn--ghost-dark btn--sm" onclick="setDateRange('month')">Bulan Ini</button>
                </div>
            </div>

            <div class="form-group">
                <label for="date_from">Dari Tanggal</label>
                <input id="date_from" type="date" name="date_from" value="{{ $filters['date_from'] }}" />
            </div>

            <div class="form-group">
                <label for="date_to">Sampai Tanggal</label>
                <input id="date_to" type="date" name="date_to" value="{{ $filters['date_to'] }}" />
            </div>

            <div class="form-group">
                <label for="sort">Urutan</label>
                <select id="sort" name="sort">
                    <option value="desc" @selected($filters['sort'] === 'desc')>Terbaru</option>
                    <option value="asc" @selected($filters['sort'] === 'asc')>Terlama</option>
                </select>
            </div>

            <div class="table-actions">
                <button type="submit" class="btn btn--navy btn--sm">Terapkan</button>
                <a href="{{ route('admin.arsip.index') }}" class="btn btn--ghost-dark btn--sm">Reset</a>
            </div>
        </form>

        <p class="results-count" aria-live="polite">
            Menampilkan {{ $letters->total() }} surat Ormawa yang diarsipkan sesuai filter aktif
        </p>

        @if ($letters->isNotEmpty())
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Nomor &amp; Versi</th>
                            <th scope="col">Organisasi</th>
                            <th scope="col">Jenis &amp; Perihal</th>
                            <th scope="col">Tgl Pengajuan</th>
                            <th scope="col">Tgl Disetujui</th>
                            <th scope="col">Status</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($letters as $letter)
                            <tr>
                                <td>
                                    <strong>{{ $letter->nomor_surat }}</strong>
                                    <small style="display: block; color: var(--ink-500);">Versi {{ $letter->current_version }}</small>
                                </td>
                                <td>{{ $letter->user?->asal_organisasi ?? '-' }}</td>
                                <td>
                                    <small style="display: block; color: var(--ink-500);">{{ $letter->jenis_surat?->value ?? $letter->jenis_surat }}</small>
                                    <span>{{ $letter->perihal }}</span>
                                </td>
                                <td>{{ $letter->tgl_pengajuan?->setTimezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</td>
                                <td>
                                    {{ $letter->approved_at ? ($letter->approved_at->setTimezone('Asia/Jakarta')->format('d M Y H:i') . ' WIB') : '-' }}
                                </td>
                                <td>
                                    <div style="display: grid; gap: 0.3rem; justify-items: start;">
                                        @include('partials.esurat-status-badge', ['status' => $letter->status_terkini])
                                        <span class="state-pill state-pill--inactive">Diarsipkan</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <a href="{{ route('admin.surat.show', $letter) }}" class="btn btn--ghost-dark btn--sm">Detail</a>
                                        @if ($letter->status_terkini === LetterStatus::DISETUJUI && $letter->file_tervalidasi_pdf)
                                            <a
                                                href="{{ route('admin.surat.approved-document', [$letter, 'download' => 1]) }}"
                                                class="btn btn--navy btn--sm"
                                            >
                                                Unduh Tervalidasi
                                            </a>
                                        @else
                                            <a
                                                href="{{ route('admin.surat.document', [$letter, $letter->current_version, 'download' => 1]) }}"
                                                class="btn btn--navy btn--sm"
                                            >
                                                Unduh v{{ $letter->current_version }}
                                            </a>
                                        @endif
                                        <form method="POST" action="{{ route('admin.surat.archive', $letter) }}" style="margin: 0;">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn--ghost-dark btn--sm">Batal Arsipkan</button>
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
            @include('partials.empty-state', ['title' => 'Belum Ada Surat Ormawa Diarsipkan', 'message' => 'Surat Ormawa yang diarsipkan dari menu Surat Masuk akan tampil di sini.'])
        @endif
        </section>

        <section class="dash-card" x-show="activeTab === 'bem'" x-cloak role="tabpanel" aria-labelledby="arsip-bem-title">
            <div class="dash-card__head">
                <div>
                    <h2 id="arsip-bem-title">Arsip Mandiri BEM</h2>
                    <small style="color: var(--ink-500);">Surat masuk eksternal dan surat keluar resmi yang diarsipkan langsung oleh Admin BEM.</small>
                </div>
                <a href="{{ route('admin.arsip-bem.create') }}" class="btn btn--gold btn--sm">+ Unggah Surat BEM</a>
            </div>

            <form method="GET" action="{{ route('admin.arsip.index') }}" class="dash-toolbar">
                <input type="hidden" name="tab" value="bem" />
                <input
                    id="bem_q"
                    name="bem_q"
                    type="search"
                    value="{{ $bemFilters['bem_q'] ?? '' }}"
                    placeholder="Cari nomor surat atau perihal..."
                />
                <select id="bem_jenis" name="bem_jenis">
                    <option value="">Semua Jenis Arsip</option>
                    @foreach ($archiveTypes as $type)
                        <option value="{{ $type->value }}" @selected(($bemFilters['bem_jenis'] ?? '') === $type->value)>
                            {{ $type->value }}
                        </option>
                    @endforeach
                </select>
                <div class="table-actions">
                    <button type="submit" class="btn btn--navy btn--sm">Filter</button>
                    <a href="{{ route('admin.arsip.index', ['tab' => 'bem']) }}" class="btn btn--ghost-dark btn--sm">Reset</a>
                </div>
            </form>

            <p class="results-count" aria-live="polite">
                Menampilkan {{ $bemArchives->count() }} dari {{ $bemArchives->total() }} arsip mandiri BEM
            </p>

            @if ($bemArchives->isNotEmpty())
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th scope="col">Nomor Surat</th>
                                <th scope="col">Perihal</th>
                                <th scope="col">Jenis Arsip</th>
                                <th scope="col">Tanggal Surat</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($bemArchives as $arsip)
                                @php
                                    $jenisValue = $arsip->jenis_arsip instanceof ArchiveType
                                        ? $arsip->jenis_arsip->value
                                        : (string) $arsip->jenis_arsip;
                                    $isSuratKeluar = $jenisValue === ArchiveType::SURAT_KELUAR->value;
                                @endphp
                                <tr>
                                    <td><strong>{{ $arsip->nomor_surat }}</strong></td>
                                    <td>{{ $arsip->perihal }}</td>
                                    <td>
                                        <span class="badge {{ $isSuratKeluar ? 'badge--gold' : 'badge--navy' }}">
                                            {{ $jenisValue }}
                                        </span>
                                    </td>
                                    <td>{{ $arsip->tgl_surat?->format('d M Y') ?? '-' }}</td>
                                    <td>
                                        <a href="{{ route('admin.arsip-bem.download', $arsip) }}" class="btn btn--navy btn--sm">
                                            Unduh PDF
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div style="margin-top: 1.25rem;">
                    {{ $bemArchives->appends(['tab' => 'bem'])->links() }}
                </div>
            @else
                @include('partials.empty-state', ['title' => 'Belum Ada Arsip Mandiri BEM', 'message' => 'Unggah surat masuk eksternal atau surat keluar BEM menggunakan tombol "+ Unggah Surat BEM".'])
            @endif
        </section>
    </div>

    {{-- SCRIPT UNTUK PINTASAN WAKTU --}}
    <script>
        function setDateRange(range) {
            const fromInput = document.getElementById('date_from');
            const toInput = document.getElementById('date_to');
            const today = new Date();
            let start, end;

            if (range === 'week') {
                // Dapatkan hari Senin di minggu ini
                const day = today.getDay();
                const diff = today.getDate() - day + (day === 0 ? -6 : 1); // Adjust when day is sunday
                start = new Date(today.setDate(diff));
                // Dapatkan hari Minggu di minggu ini
                end = new Date(today.setDate(diff + 6));
            } else if (range === 'month') {
                // Dapatkan tanggal 1 bulan ini
                start = new Date(today.getFullYear(), today.getMonth(), 1);
                // Dapatkan tanggal terakhir bulan ini
                end = new Date(today.getFullYear(), today.getMonth() + 1, 0);
            }

            // Format ke YYYY-MM-DD
            const formatDate = (date) => {
                const d = new Date(date);
                let month = '' + (d.getMonth() + 1);
                let day = '' + d.getDate();
                const year = d.getFullYear();
                if (month.length < 2) month = '0' + month;
                if (day.length < 2) day = '0' + day;
                return [year, month, day].join('-');
            };

            if (fromInput && toInput) {
                fromInput.value = formatDate(start);
                toInput.value = formatDate(end);
            }
        }
    </script>
@endsection