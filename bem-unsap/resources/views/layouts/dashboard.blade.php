<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>@yield('title', 'Dashboard — Portal BEM UNSAP')</title>
    @vite(['resources/css/dashboard.css', 'resources/js/app.js'])
</head>
<body class="dash-body">
    <a class="skip-link" href="#dash-main-content">Langsung ke konten utama</a>

    <div class="dash-shell" id="dash-shell">
        <div class="dash-backdrop" id="dash-backdrop" aria-hidden="true"></div>

        <aside class="dash-sidebar" id="dash-sidebar" aria-label="@yield('sidebar_aria_label', 'Menu Navigasi')">
            @yield('sidebar')
        </aside>

        <div class="dash-main">
            <header class="dash-topbar">
                <div class="dash-topbar__left">
                    <button
                        type="button"
                        class="dash-menu-btn"
                        id="dash-menu-btn"
                        aria-label="Buka atau tutup menu samping"
                        aria-expanded="true"
                        aria-controls="dash-sidebar"
                    >
                        &#9776;
                    </button>
                    <nav class="dash-breadcrumb" aria-label="Breadcrumb">
                        <ol>
                            @yield('breadcrumb')
                        </ol>
                    </nav>
                </div>

                <div class="dash-topbar__right">
                    @include('partials.notification-bell')
                    <div class="dash-user-chip">
                        <strong>{{ auth()->user()->nama_lengkap }}</strong>
                        <small>{{ auth()->user()->email }}</small>
                    </div>
                    <form method="POST" action="{{ route('logout') }}" style="margin: 0;">
                        @csrf
                        <button type="submit" class="btn btn--ghost-dark btn--sm">Keluar</button>
                    </form>
                </div>
            </header>

            <main class="dash-content" id="dash-main-content">
                @include('partials.flash-messages')
                @include('partials.validation-errors')
                @yield('content')
            </main>

            <footer style="margin-top: auto; border-top: 1px solid var(--border-200); background: var(--white); padding: 0.85rem 1.25rem;">
                <div style="max-width: 1220px; margin: 0 auto; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.5rem; font-size: 0.78rem; color: var(--ink-500);">
                    @hasSection('footer')
                        @yield('footer')
                    @else
                        <span>Portal BEM UNSAP</span>
                        <span style="font-size: 0.75rem; color: var(--ink-500);">&copy; @Kelompok 1 Sistem Informasi 2026</span>
                    @endif
                </div>
            </footer>
        </div>
    </div>

    @include('partials.confirm-modal')
    <div class="toast" id="toast" role="status" aria-live="polite" hidden></div>
</body>
</html>
