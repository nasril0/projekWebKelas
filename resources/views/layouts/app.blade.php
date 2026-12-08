<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Website Saya')</title>

    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>

<body>

    <header class="topbar">
        <a href="{{ route('home') }}" class="brand">
            <span class="brand-dot"></span> tugasWeb
        </a>

        <nav class="topbar-nav" aria-label="Navigasi utama">
            <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">Beranda</a>
            <a href="{{ route('tentang') }}" class="{{ request()->routeIs('tentang') ? 'active' : '' }}">Tentang</a>

            @auth
                <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">Dashboard</a>
                <button type="button" class="link-button" id="navLogoutBtn">Logout</button>
            @else
                <a href="{{ route('login') }}" class="{{ request()->routeIs('login') ? 'active' : '' }}">Masuk</a>
                <a href="{{ route('register') }}" class="button button-small">Daftar</a>
            @endauth
        </nav>
    </header>

    @yield('content')

    <footer class="footer">
        &copy; {{ date('Y') }} tugasWeb &middot; Tugas Pemrograman Web Minggu 12
    </footer>

    <script>
        // Logout dari navigasi: hapus cookie JWT di server & token di browser.
        const navLogoutBtn = document.getElementById('navLogoutBtn');

        if (navLogoutBtn) {
            navLogoutBtn.addEventListener('click', async () => {
                const token = localStorage.getItem('jwt_token');

                try {
                    await fetch('/api/auth/logout', {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            ...(token ? { 'Authorization': `Bearer ${token}` } : {}),
                        },
                    });
                } finally {
                    localStorage.removeItem('jwt_token');
                    window.location.href = '/';
                }
            });
        }
    </script>

    @stack('scripts')

</body>

</html>
