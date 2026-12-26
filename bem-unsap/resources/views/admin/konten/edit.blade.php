@php
    $currentCategory = $profil->kategori_konten instanceof \App\Enums\ContentCategory
        ? $profil->kategori_konten->value
        : (string) $profil->kategori_konten;
@endphp
@extends('layouts.admin')

@section('title', 'Sunting Konten BEM — Admin BEM UNSAP')

@section('breadcrumb')
    <li><a href="{{ route('admin.dashboard') }}">Dashboard Admin</a></li>
    <li><a href="{{ route('admin.konten.index', ['kategori' => $currentCategory]) }}">Konten Portal</a></li>
    <li aria-current="page">Sunting</li>
@endsection

@section('content')
    <div class="dash-page-head">
        <div>
            <span class="eyebrow eyebrow--dark">Sunting Konten Portal</span>
            <h1>{{ $profil->judul }}</h1>
        </div>
        <div class="dash-page-head__actions">
            <a href="{{ route('admin.konten.index', ['kategori' => $currentCategory]) }}" class="btn btn--ghost-dark btn--sm">&larr; Kembali</a>
        </div>
    </div>

    <section class="dash-card" style="max-width: 780px;">
        <form
            method="POST"
            action="{{ route('admin.konten.update', $profil) }}"
            enctype="multipart/form-data"
            class="admin-form-grid"
            x-data="{ selectedCategory: '{{ old('kategori_konten', $currentCategory ?? 'visi_misi') }}' }"
        >
            @csrf
            @method('PUT')

            <div class="form-group">
                <label for="kategori_konten">Kategori Konten *</label>
                <select id="kategori_konten" name="kategori_konten" x-model="selectedCategory" required>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->value }}" @selected(old('kategori_konten', $currentCategory) === $cat->value)>
                            {{ $categoryLabels[$cat->value] ?? $cat->value }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label for="judul">
                    <span x-text="selectedCategory === 'kontak'
                        ? 'Jenis Kontak (contoh: Email, WhatsApp, Alamat) *'
                        : ((selectedCategory === 'visi_misi' || selectedCategory === 'struktur_kabinet')
                            ? 'Judul (contoh: Visi, Misi, Nama Kementerian) *'
                            : (selectedCategory === 'agenda' ? 'Nama Agenda / Proker *' : 'Judul Berita *'))">
                        Judul Konten *
                    </span>
                </label>
                <input
                    id="judul"
                    name="judul"
                    type="text"
                    value="{{ old('judul', $profil->judul) }}"
                    :placeholder="selectedCategory === 'kontak'
                        ? 'Contoh: Email Sekretariat, WhatsApp, Alamat'
                        : ((selectedCategory === 'visi_misi' || selectedCategory === 'struktur_kabinet')
                            ? 'Contoh: Visi, Misi, Nama Kementerian'
                            : (selectedCategory === 'agenda' ? 'Contoh: Rapat Kerja BEM UNSAP' : 'Masukkan judul berita'))"
                    required
                />
            </div>

            <div class="form-group" x-show="selectedCategory === 'agenda'" x-cloak>
                <label for="tanggal_agenda">Tanggal Agenda *</label>
                <input
                    id="tanggal_agenda"
                    name="tanggal_agenda"
                    type="date"
                    value="{{ old('tanggal_agenda', $profil->tanggal_agenda?->format('Y-m-d')) }}"
                    :required="selectedCategory === 'agenda'"
                    :disabled="selectedCategory !== 'agenda'"
                />
            </div>

            <div class="form-group">
                <label for="isi_konten">
                    <span x-text="selectedCategory === 'kontak'
                        ? 'Detail Kontak (contoh: admin@unsap.ac.id / 0812345...) *'
                        : (selectedCategory === 'berita' ? 'Isi Berita Lengkap *' : 'Isi Konten *')">
                        Isi Konten *
                    </span>
                </label>
                <textarea
                    id="isi_konten"
                    name="isi_konten"
                    rows="6"
                    :placeholder="selectedCategory === 'kontak'
                        ? 'Contoh: admin@unsap.ac.id / 0812345...'
                        : (selectedCategory === 'berita' ? 'Tulis isi berita lengkap...' : 'Tulis isi konten...')"
                    required
                >{{ old('isi_konten', $profil->isi_konten) }}</textarea>
            </div>

            @if ($profil->lampiran_media)
                <div style="padding: 0.9rem; border: 1px solid var(--border-200); border-radius: var(--radius-sm); background: var(--navy-50); display: grid; gap: 0.65rem;">
                    <strong style="font-size: 0.84rem; color: var(--navy-900);">Lampiran Gambar Saat Ini</strong>
                    <img
                        src="{{ route('admin.konten.media', $profil) }}"
                        alt="{{ $profil->judul }}"
                        style="max-height: 200px; border-radius: 8px; border: 1px solid var(--border-200); object-fit: contain;"
                    />
                    <label class="checkbox-row" style="color: var(--error-ink);">
                        <input type="checkbox" name="remove_media" value="1" />
                        <span>Hapus lampiran gambar saat ini</span>
                    </label>
                </div>
            @endif

            <div class="form-group" x-show="selectedCategory === 'berita'" x-cloak>
                <label for="lampiran_media">Ganti Lampiran Gambar (Opsional, JPG / PNG / WebP, maks. 5 MB)</label>
                <input
                    id="lampiran_media"
                    name="lampiran_media"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    :disabled="selectedCategory !== 'berita'"
                />
            </div>

            <label class="checkbox-row">
                <input type="hidden" name="is_published" value="0" />
                <input type="checkbox" name="is_published" value="1" @checked((bool) old('is_published', (bool) $profil->is_published)) />
                <span>Terbitkan ke portal publik</span>
            </label>

            <div class="table-actions">
                <button type="submit" class="btn btn--navy">Simpan Perubahan</button>
                <a href="{{ route('admin.konten.index', ['kategori' => $currentCategory]) }}" class="btn btn--ghost-dark">Batal</a>
            </div>
        </form>
    </section>
@endsection
