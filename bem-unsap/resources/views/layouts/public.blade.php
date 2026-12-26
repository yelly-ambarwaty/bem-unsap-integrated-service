<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>@yield('title', 'BEM UNSAP — Pusat Informasi & Layanan Administrasi Terpadu')</title>
    <meta name="description" content="@yield('meta_description', 'Portal resmi informasi organisasi, program kerja, layanan E-Surat Ormawa, dan template surat peminjaman ruangan BEM Universitas Sebelas April.')" />
    @vite(['resources/css/portal.css', 'resources/js/app.js'])
</head>
<body data-page="@yield('page_key', 'beranda')">
    <a class="skip-link" href="#main-content">Langsung ke konten utama</a>

    @include('partials.public-header')

    <main id="main-content">
        @yield('content')
    </main>

    @include('partials.public-footer')

    @hasSection('hide_login_modal')
    @else
        @include('partials.login-modal')
    @endif

    <div class="toast" id="toast" role="status" aria-live="polite" hidden></div>
</body>
</html>
