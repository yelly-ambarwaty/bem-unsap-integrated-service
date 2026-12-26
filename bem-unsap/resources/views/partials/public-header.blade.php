<div class="demo-bar" role="note" aria-label="Pemberitahuan lingkungan pengembangan portal">
    <div class="container demo-bar__inner">
        <span class="demo-dot" aria-hidden="true"></span>
        <p>
            Portal Resmi BEM UNSAP — Lingkungan Pengembangan Terintegrasi. Data kabinet, berita, agenda, dan template surat dikelola melalui panel Admin BEM.
        </p>
    </div>
</div>

<header class="site-header" id="site-header">
    <div class="container header__inner">
        <a href="{{ url('/') }}" class="brand" aria-label="Beranda BEM UNSAP">
            <img src="{{ asset('assets/emblem-bem-unsap.svg') }}" alt="Logo BEM UNSAP" width="40" height="40" class="brand__logo" />
            <span class="brand__text">
                <strong>BEM UNSAP</strong>
                <small>Universitas Sebelas April</small>
            </span>
        </a>

        <button
            type="button"
            class="nav-toggle"
            id="nav-toggle"
            aria-expanded="false"
            aria-controls="primary-nav"
            aria-label="Buka menu navigasi"
        >
            <span class="nav-toggle__bar"></span>
            <span class="nav-toggle__bar"></span>
            <span class="nav-toggle__bar"></span>
        </button>

        <nav class="primary-nav" id="primary-nav" aria-label="Navigasi utama">
            <ul class="nav-list">
                <li>
                    <a
                        href="{{ url('/') }}"
                        class="nav-link {{ request()->is('/') ? 'is-active' : '' }}"
                        @if (request()->is('/')) aria-current="page" @endif
                    >
                        Beranda
                    </a>
                </li>
                <li>
                    <a
                        href="{{ route('public.profil') }}"
                        class="nav-link {{ request()->routeIs('public.profil') ? 'is-active' : '' }}"
                        @if (request()->routeIs('public.profil')) aria-current="page" @endif
                    >
                        Profil &amp; Kabinet
                    </a>
                </li>
                <li>
                    <a
                        href="{{ route('public.berita.index') }}"
                        class="nav-link {{ request()->routeIs('public.berita.*') ? 'is-active' : '' }}"
                        @if (request()->routeIs('public.berita.*')) aria-current="page" @endif
                    >
                        Berita
                    </a>
                </li>
                <li>
                    <a
                        href="{{ route('public.kalender') }}"
                        class="nav-link {{ request()->routeIs('public.kalender') ? 'is-active' : '' }}"
                        @if (request()->routeIs('public.kalender')) aria-current="page" @endif
                    >
                        Kalender Proker
                    </a>
                </li>
                <li>
                    <a
                        href="{{ Route::has('public.layanan-esurat') ? route('public.layanan-esurat') : route('login') }}"
                        class="nav-link {{ request()->routeIs('public.layanan-esurat') ? 'is-active' : '' }}"
                        @if (request()->routeIs('public.layanan-esurat')) aria-current="page" @endif
                    >
                        Layanan E-Surat
                    </a>
                </li>
                <li>
                    <a
                        href="{{ route('public.template.index') }}"
                        class="nav-link {{ request()->routeIs('public.template.*') ? 'is-active' : '' }}"
                        @if (request()->routeIs('public.template.*')) aria-current="page" @endif
                    >
                        Pusat Informasi &amp; Panduan
                    </a>
                </li>
            </ul>

            <div class="nav-actions">
                @auth
                    <a
                        href="{{ auth()->user()->hasRole(\App\Enums\RoleName::ADMIN) ? route('admin.dashboard') : route('ormawa.dashboard') }}"
                        class="btn btn--gold btn--sm"
                    >
                        Dashboard
                    </a>
                @else
                    <button type="button" class="btn btn--gold btn--sm" data-open-login="portal">
                        Masuk Portal
                    </button>
                @endauth
            </div>
        </nav>
    </div>
</header>
