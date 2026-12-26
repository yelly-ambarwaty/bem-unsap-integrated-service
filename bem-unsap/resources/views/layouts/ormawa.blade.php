@extends('layouts.dashboard')

@section('sidebar_aria_label', 'Menu Pengurus Ormawa')

@section('sidebar')
    <a href="{{ route('ormawa.dashboard') }}" class="dash-brand">
        <img src="{{ asset('assets/emblem-bem-unsap.svg') }}" alt="Logo BEM UNSAP" width="38" height="38" class="dash-brand__logo" />
        <span class="dash-brand__text">
            <strong>Portal Ormawa</strong>
            <small>BEM UNSAP</small>
        </span>
    </a>

    <div class="dash-org-pill">
        <span>Organisasi Aktif</span>
        <strong>{{ auth()->user()->asal_organisasi ?? 'Organisasi Mahasiswa' }}</strong>
    </div>

    <nav class="dash-nav">
        <span class="dash-nav__section">Menu Utama</span>
        <a
            href="{{ route('ormawa.dashboard') }}"
            class="dash-nav__link {{ request()->routeIs('ormawa.dashboard') ? 'is-active' : '' }}"
            @if (request()->routeIs('ormawa.dashboard')) aria-current="page" @endif
        >
            Dashboard
        </a>
        <a
            href="{{ route('ormawa.surat.create') }}"
            class="dash-nav__link {{ request()->routeIs('ormawa.surat.create') ? 'is-active' : '' }}"
            @if (request()->routeIs('ormawa.surat.create')) aria-current="page" @endif
        >
            Ajukan E-Surat
        </a>
        <a
            href="{{ route('ormawa.surat.index') }}"
            class="dash-nav__link {{ request()->routeIs('ormawa.surat.index', 'ormawa.surat.show', 'ormawa.surat.revise-form') ? 'is-active' : '' }}"
            @if (request()->routeIs('ormawa.surat.index')) aria-current="page" @endif
        >
            Riwayat Surat
        </a>
        <a
            href="{{ route('public.template.index') }}"
            class="dash-nav__link"
        >
            Pusat Informasi &amp; Panduan
        </a>
        @if (Route::has('ormawa.profil.edit'))
            <a
                href="{{ route('ormawa.profil.edit') }}"
                class="dash-nav__link {{ request()->routeIs('ormawa.profil.*') ? 'is-active' : '' }}"
                @if (request()->routeIs('ormawa.profil.*')) aria-current="page" @endif
            >
                Profil Akun
            </a>
        @endif

        <span class="dash-nav__section">Navigasi Portal</span>
        <a href="{{ url('/') }}" class="dash-nav__link">Kembali ke Beranda</a>
        <form method="POST" action="{{ route('logout') }}" style="margin: 0;">
            @csrf
            <button type="submit" class="dash-nav__link dash-nav__link--danger">Keluar</button>
        </form>
    </nav>

    <div class="dash-sidebar__footer">
        Portal Ormawa &middot; BEM UNSAP
    </div>
@endsection

@section('footer')
    <span>Portal Ormawa &middot; BEM UNSAP</span>
    <span style="font-size: 0.75rem; color: var(--ink-500);">&copy; @Kelompok 1 Sistem Informasi 2026</span>
@endsection
