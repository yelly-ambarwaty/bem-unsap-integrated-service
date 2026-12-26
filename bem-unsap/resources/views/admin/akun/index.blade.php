@extends('layouts.admin')

@section('title', 'Kelola Akun Ormawa — Admin BEM UNSAP')

@section('breadcrumb')
    <li><a href="{{ route('admin.dashboard') }}">Dashboard Admin</a></li>
    <li aria-current="page">Akun Ormawa</li>
@endsection

@section('content')
    <div class="dash-page-head">
        <div>
            <span class="eyebrow eyebrow--dark">Manajemen Akses</span>
            <h1>Kelola Akun Pengurus Ormawa</h1>
            <p>
                Buat akun Pengurus Ormawa baru, perbarui data penanggung jawab, atur ulang kata sandi, atau nonaktifkan akun tanpa menghapus riwayat E-Surat.
            </p>
        </div>
        <div class="dash-page-head__actions">
            <a href="{{ route('admin.akun.create') }}" class="btn btn--navy">+ Tambah Akun Ormawa</a>
        </div>
    </div>

    <div class="admin-callout admin-callout--info">
        <strong>Kebijakan Keamanan Akun:</strong> Akun Ormawa tidak dapat dihapus permanen agar seluruh riwayat E-Surat, log tracking, dan dokumen PDF tetap teraudit. Gunakan tombol Nonaktifkan bila kepengurusan berganti.
    </div>

    <section class="dash-card">
        <form method="GET" action="{{ route('admin.akun.index') }}" class="dash-toolbar">
            <input
                id="q"
                name="q"
                type="search"
                value="{{ $search }}"
                placeholder="Cari nama pengurus, organisasi, atau email..."
            />
            <select id="status" name="status">
                <option value="">Semua Status</option>
                <option value="active" @selected($status === 'active')>Aktif</option>
                <option value="inactive" @selected($status === 'inactive')>Nonaktif</option>
            </select>
            <div class="table-actions">
                <button type="submit" class="btn btn--navy btn--sm">Filter</button>
                <a href="{{ route('admin.akun.index') }}" class="btn btn--ghost-dark btn--sm">Reset</a>
            </div>
        </form>

        <p class="results-count" aria-live="polite">
            Menampilkan {{ $accounts->count() }} dari {{ $accounts->total() }} akun Ormawa
        </p>

        @if ($accounts->isNotEmpty())
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Pengurus</th>
                            <th scope="col">Asal Organisasi</th>
                            <th scope="col">Email</th>
                            <th scope="col">Riwayat E-Surat</th>
                            <th scope="col">Status</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($accounts as $account)
                            <tr>
                                <td><strong>{{ $account->nama_lengkap }}</strong></td>
                                <td>{{ $account->asal_organisasi }}</td>
                                <td>{{ $account->email }}</td>
                                <td>{{ (int) $account->surat_count }} surat</td>
                                <td>
                                    <span class="state-pill {{ $account->is_active ? 'state-pill--active' : 'state-pill--inactive' }}">
                                        {{ $account->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <a href="{{ route('admin.akun.edit', $account) }}" class="btn btn--ghost-dark btn--sm">Sunting</a>
                                        <form
                                            method="POST"
                                            action="{{ route('admin.akun.toggle-active', $account) }}"
                                            data-confirm-badge="Status Akun Ormawa"
                                            data-confirm-title="{{ $account->is_active ? 'Nonaktifkan Akun Ini?' : 'Aktifkan Akun Ini?' }}"
                                            data-confirm-message="{{ $account->is_active ? 'Akun ' . $account->asal_organisasi . ' akan diblokir dari login, namun seluruh riwayat E-Surat tetap tersimpan.' : 'Akun ' . $account->asal_organisasi . ' akan diizinkan masuk portal kembali.' }}"
                                            data-confirm-label="{{ $account->is_active ? 'Nonaktifkan' : 'Aktifkan' }}"
                                            data-confirm-tone="{{ $account->is_active ? 'danger' : 'navy' }}"
                                        >
                                            @csrf
                                            @method('PATCH')
                                            <button
                                                type="submit"
                                                class="btn btn--sm {{ $account->is_active ? 'btn--danger-outline' : 'btn--navy' }}"
                                            >
                                                {{ $account->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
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
                {{ $accounts->links() }}
            </div>
        @else
            @include('partials.empty-state', ['title' => 'Belum Ada Akun Ormawa', 'message' => 'Tidak ada akun Pengurus Ormawa yang sesuai filter.'])
        @endif
    </section>
@endsection
