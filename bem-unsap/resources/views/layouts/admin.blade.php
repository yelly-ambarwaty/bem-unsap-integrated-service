@extends('layouts.dashboard')

@section('sidebar_aria_label', 'Menu Admin BEM')

@section('sidebar')
    <a href="{{ route('admin.dashboard') }}" class="dash-brand">
        <img src="{{ asset('assets/emblem-bem-unsap.svg') }}" alt="Logo BEM UNSAP" width="38" height="38" class="dash-brand__logo" />
        <span class="dash-brand__text">
            <strong>Admin BEM</strong>
            <small>BEM UNSAP</small>
        </span>
    </a>

    <div class="dash-org-pill">
        <span>Kabinet Aktif</span>
        <strong>BEM UNSAP</strong>
    </div>

    <nav class="dash-nav">
        <span class="dash-nav__section">Utama</span>
        <a
            href="{{ route('admin.dashboard') }}"
            class="dash-nav__link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}"
            @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif
        >
            Dashboard
        </a>
        <a
            href="{{ route('admin.surat.index') }}"
            class="dash-nav__link {{ request()->routeIs('admin.surat.*') ? 'is-active' : '' }}"
            @if (request()->routeIs('admin.surat.index')) aria-current="page" @endif
        >
            Surat Masuk
        </a>
        <a
            href="{{ route('admin.arsip.index') }}"
            class="dash-nav__link {{ request()->routeIs('admin.arsip.*') ? 'is-active' : '' }}"
            @if (request()->routeIs('admin.arsip.index')) aria-current="page" @endif
        >
            Arsip Persuratan
        </a>
        <a
            href="{{ route('admin.akun.index') }}"
            class="dash-nav__link {{ request()->routeIs('admin.akun.*') ? 'is-active' : '' }}"
            @if (request()->routeIs('admin.akun.index')) aria-current="page" @endif
        >
            Akun Ormawa
        </a>

        <span class="dash-nav__section">Manajemen Konten</span>
        @php
            $sidebarContentCategory = null;
            if (request()->routeIs('admin.konten.index', 'admin.konten.create')) {
                $sidebarContentCategory = request()->query('kategori');
            } elseif (request()->routeIs('admin.konten.edit')) {
                $editingProfil = request()->route('profil');
                if ($editingProfil instanceof \App\Models\ProfilBem) {
                    $sidebarContentCategory = $editingProfil->kategori_konten instanceof \App\Enums\ContentCategory
                        ? $editingProfil->kategori_konten->value
                        : (string) $editingProfil->kategori_konten;
                }
            }
        @endphp
        @foreach ([
            'visi_misi' => 'Visi & Misi',
            'struktur_kabinet' => 'Struktur Kabinet',
            'kontak' => 'Kontak BEM',
            'berita' => 'Berita & Pengumuman',
            'agenda' => 'Agenda Proker',
        ] as $catValue => $catLabel)
            @php
                $isActiveCat = $sidebarContentCategory === $catValue;
            @endphp
            <a
                href="{{ route('admin.konten.index', ['kategori' => $catValue]) }}"
                class="dash-nav__link {{ $isActiveCat ? 'is-active' : '' }}"
                @if ($isActiveCat) aria-current="page" @endif
            >
                {{ $catLabel }}
            </a>
        @endforeach
        <a
            href="{{ route('admin.template.index') }}"
            class="dash-nav__link {{ request()->routeIs('admin.template.*') ? 'is-active' : '' }}"
            @if (request()->routeIs('admin.template.index')) aria-current="page" @endif
        >
            Pusat Informasi &amp; Panduan
        </a>

        <span class="dash-nav__section">Pengaturan</span>
        @if (Route::has('admin.profil.edit'))
            <a
                href="{{ route('admin.profil.edit') }}"
                class="dash-nav__link {{ request()->routeIs('admin.profil.*') ? 'is-active' : '' }}"
                @if (request()->routeIs('admin.profil.*')) aria-current="page" @endif
            >
                Profil Admin
            </a>
        @endif
        <a href="{{ url('/') }}" class="dash-nav__link">Lihat Website</a>
        <form method="POST" action="{{ route('logout') }}" style="margin: 0;">
            @csrf
            <button type="submit" class="dash-nav__link dash-nav__link--danger">Keluar</button>
        </form>
    </nav>

    <div class="dash-sidebar__footer">
        Panel Admin BEM &middot; BEM UNSAP
    </div>
@endsection

@section('footer')
    <span>Panel Admin BEM &middot; BEM UNSAP</span>
    <span style="font-size: 0.75rem; color: var(--ink-500);">&copy; @Kelompok 1 Sistem Informasi 2026</span>
@endsection
