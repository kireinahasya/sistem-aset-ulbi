<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Sistem Aset ULBI')</title>
    <script src="{{ asset('assets/ulbi/scroll.js') }}"></script>
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/ulbi/theme.css') }}">
    @stack('head')
    @stack('styles')
</head>
<body>
    <a class="skip-link" href="#konten">Lewati ke konten</a>

    <svg class="site-logo-filter" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
        <defs>
            <filter id="ulbi-logo-transparent" color-interpolation-filters="sRGB">
                <feColorMatrix type="matrix" values="1 0 0 0 0 0 1 0 0 0 0 0 1 0 0 -1 -1 -1 0 3"/>
                <feComposite in2="SourceGraphic" operator="in"/>
            </filter>
        </defs>
    </svg>

    <header class="site-header" id="top">
        <div class="container-xl site-header-inner">
            <a class="site-brand" href="{{ route('home') }}">
                <img src="{{ asset('assets/ulbi/logo-ulbi.png') }}" width="738" height="270"
                    style="filter: url(#ulbi-logo-transparent)"
                    alt="Universitas Logistik &amp; Bisnis Internasional">
                <span>Sistem Aset Kampus</span>
            </a>

            <button class="nav-toggle" type="button" aria-controls="primary-nav" aria-expanded="false"
                aria-label="Buka menu navigasi">
                <span class="nav-toggle-box" aria-hidden="true"><span></span><span></span><span></span></span>
                <span class="nav-toggle-label">Menu</span>
            </button>

            <nav id="primary-nav" class="site-nav" aria-label="Navigasi utama">
                <a class="nav-link" href="{{ route('rooms.index') }}"
                    @if (request()->routeIs('rooms.*')) aria-current="page" @endif>Katalog ruangan</a>
                <a class="nav-link" href="{{ route('equipment.index') }}"
                    @if (request()->routeIs('equipment.*')) aria-current="page" @endif>Sarana tambahan</a>
                <a class="nav-link" href="{{ route('borrowings.create') }}"
                    @if (request()->routeIs('borrowings.create')) aria-current="page" @endif>Peminjaman</a>
                <span class="nav-divider" aria-hidden="true"></span>
                @auth('mahasiswa')
                    <a class="nav-link" href="{{ route('borrowings.index') }}"
                        @if (request()->routeIs('borrowings.index') || request()->routeIs('borrowings.show')) aria-current="page" @endif>Pengajuan saya</a>
                    <a class="nav-link" href="{{ route('profile.show') }}"
                        @if (request()->routeIs('profile.*')) aria-current="page" @endif>Profil</a>
                    <form class="nav-logout" method="post" action="{{ route('logout') }}">
                        @csrf
                        <button class="btn btn-primary nav-cta" type="submit">Keluar</button>
                    </form>
                @else
                    <a class="nav-link nav-link-strong" href="{{ route('login') }}"
                        @if (request()->routeIs('login')) aria-current="page" @endif>Masuk</a>
                    <a class="btn btn-primary nav-cta" href="{{ route('register') }}"
                        @if (request()->routeIs('register')) aria-current="page" @endif>Daftar</a>
                @endauth
            </nav>
        </div>
    </header>

    <main id="konten" tabindex="-1">
        @yield('content')
    </main>
    <script src="{{ asset('assets/ulbi/nav.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
