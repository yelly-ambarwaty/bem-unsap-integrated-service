@php
    $requestedCat = \App\Enums\ContentCategory::tryFrom((string) request('kategori', ''))?->value;
    $returnCategory = $kategori ?? $requestedCat;
    $selectedCategoryValue = old('kategori_konten', $returnCategory ?? $defaultCategory ?? 'visi_misi');
    $backUrl = route('admin.konten.index', ! empty($returnCategory) ? ['kategori' => $returnCategory] : []);
@endphp
@extends('layouts.admin')

@section('title', 'Tambah Konten Portal BEM — Admin BEM UNSAP')

@section('breadcrumb')
    <li><a href="{{ route('admin.dashboard') }}">Dashboard Admin</a></li>
    <li>
        <a href="{{ $backUrl }}">
            {{ ! empty($returnCategory) ? ($categoryLabels[$returnCategory] ?? 'Konten Portal') : 'Konten Portal' }}
        </a>
    </li>
    <li aria-current="page">Tambah Konten</li>
@endsection

@section('content')
    <div class="dash-page-head">
        <div>
            <span class="eyebrow eyebrow--dark">CMS Portal Publik</span>
            <h1>Tambah Konten Portal BEM</h1>
            <p>Publikasikan konten profil kabinet, berita kegiatan, atau agenda program kerja ke portal publik.</p>
        </div>
        <div class="dash-page-head__actions">
            <a href="{{ $backUrl }}" class="btn btn--ghost-dark btn--sm">&larr; Kembali</a>
        </div>
    </div>

    <section class="dash-card" style="max-width: 780px;">
        <form
            method="POST"
            action="{{ route('admin.konten.store') }}"
            enctype="multipart/form-data"
            class="admin-form-grid"
            x-data="{ selectedCategory: '{{ $selectedCategoryValue }}' }"
        >
            @csrf

            <div class="form-group">
                <label for="kategori_konten">Kategori Konten *</label>
                <select id="kategori_konten" name="kategori_konten" x-model="selectedCategory" required>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->value }}" @selected($selectedCategoryValue === $cat->value)>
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
                    value="{{ old('judul') }}"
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
                    value="{{ old('tanggal_agenda') }}"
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
                >{{ old('isi_konten') }}</textarea>
            </div>

            <div class="form-group" x-show="selectedCategory === 'berita'" x-cloak>
                <label for="lampiran_media">Lampiran Gambar (Opsional, hanya JPG / PNG / WebP, maks. 5 MB)</label>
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
                <input type="checkbox" name="is_published" value="1" @checked((bool) old('is_published', true)) />
                <span>Terbitkan langsung ke portal publik</span>
            </label>

            <div class="table-actions">
                <button type="submit" class="btn btn--navy">Simpan Konten</button>
                <a href="{{ $backUrl }}" class="btn btn--ghost-dark">Batal</a>
            </div>
        </form>
    </section>
@endsection
