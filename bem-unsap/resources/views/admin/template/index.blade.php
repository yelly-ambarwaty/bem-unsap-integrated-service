@extends('layouts.admin')

@section('title', 'Pusat Informasi & Panduan — Admin BEM UNSAP')

@section('breadcrumb')
    <li><a href="{{ route('admin.dashboard') }}">Dashboard Admin</a></li>
    <li aria-current="page">Pusat Informasi &amp; Panduan</li>
@endsection

@section('content')
    <div class="dash-page-head">
        <div>
            <span class="eyebrow eyebrow--dark">Direktori Fakultas</span>
            <h1>Pusat Informasi &amp; Panduan</h1>
            <p>
                Kelola ketentuan administratif dan berkas template (.docx tanpa makro atau .pdf) per fakultas yang tampil pada direktori publik.
            </p>
        </div>
        <div class="dash-page-head__actions">
            <a href="{{ route('admin.template.create') }}" class="btn btn--navy">+ Tambah Template Fakultas</a>
        </div>
    </div>

    <div class="admin-callout admin-callout--info">
        <strong>Batasan Ruang Lingkup:</strong> Modul ini hanya mengelola pedoman ketentuan umum dan unduhan berkas template surat peminjaman ruangan per fakultas. Tidak tersedia fitur booking ruangan maupun cek jadwal ketersediaan ruang fisik.
    </div>

    <section class="dash-card">
        <form method="GET" action="{{ route('admin.template.index') }}" class="dash-toolbar">
            <input
                id="q"
                name="q"
                type="search"
                value="{{ $search }}"
                placeholder="Cari fakultas, judul template, atau ketentuan..."
            />
            <select id="status" name="status">
                <option value="">Semua Status</option>
                <option value="published" @selected($status === 'published')>Terbit</option>
                <option value="draft" @selected($status === 'draft')>Draf</option>
            </select>
            <div class="table-actions">
                <button type="submit" class="btn btn--navy btn--sm">Filter</button>
                <a href="{{ route('admin.template.index') }}" class="btn btn--ghost-dark btn--sm">Reset</a>
            </div>
        </form>

        <p class="results-count" aria-live="polite">
            Menampilkan {{ $templates->count() }} dari {{ $templates->total() }} entri fakultas
        </p>

        @if ($templates->isNotEmpty())
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Fakultas</th>
                            <th scope="col">Judul Template &amp; Ketentuan</th>
                            <th scope="col">Format</th>
                            <th scope="col">Diperbarui</th>
                            <th scope="col">Status</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($templates as $info)
                            <tr>
                                <td><strong>{{ $info->nama_fakultas }}</strong></td>
                                <td>
                                    <strong>{{ $info->judul_template }}</strong>
                                    <small style="display: block; color: var(--ink-500); margin-top: 0.2rem;">
                                        {{ \Illuminate\Support\Str::limit($info->ketentuan_umum, 90) }}
                                    </small>
                                </td>
                                <td>
                                    <span class="badge badge--navy">{{ strtoupper(pathinfo($info->file_template_surat, PATHINFO_EXTENSION)) }}</span>
                                </td>
                                <td>{{ $info->tgl_diperbarui?->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</td>
                                <td>
                                    <span class="state-pill {{ $info->is_published ? 'state-pill--active' : 'state-pill--inactive' }}">
                                        {{ $info->is_published ? 'Terbit' : 'Draf' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <a href="{{ route('admin.template.download', $info) }}" class="btn btn--ghost-dark btn--sm">Unduh</a>
                                        <a href="{{ route('admin.template.edit', $info) }}" class="btn btn--ghost-dark btn--sm">Sunting</a>
                                        <form method="POST" action="{{ route('admin.template.toggle-publish', $info) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn--ghost-dark btn--sm">
                                                {{ $info->is_published ? 'Sembunyikan' : 'Terbitkan' }}
                                            </button>
                                        </form>
                                        <form
                                            method="POST"
                                            action="{{ route('admin.template.destroy', $info) }}"
                                            data-confirm-badge="Hapus Pusat Informasi &amp; Panduan"
                                            data-confirm-title="Hapus Template Fakultas?"
                                            data-confirm-message="Data template &quot;{{ $info->nama_fakultas }}&quot; akan dihapus permanen dari portal."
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
                {{ $templates->links() }}
            </div>
        @else
            @include('partials.empty-state', ['title' => 'Belum Ada Informasi & Panduan', 'message' => 'Belum ada data Pusat Informasi & Panduan yang terdaftar.'])
        @endif
    </section>
@endsection
