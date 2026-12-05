<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') - PawKu</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/icon/pawku-nobg.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,100..900;1,100..900&display=swap"
        rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/index.css') }}">

    <style>
        .icon-svg { width: 20px; height: 20px; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; fill: none; flex-shrink: 0; }
        .btn-primary, .btn-outline, .btn-white { display: inline-flex; align-items: center; justify-content: center; gap: 8px; }
    </style>
    @stack('styles')
</head>

<body>
    @php
        $psLoggedIn = \App\Support\MitraDisplay::isLoggedIn();
        $psDashboard = match (session('supabase.profile.role')) {
            'super_admin' => route('superadmin.dashboard'),
            'admin' => route('admin.dashboard'),
            'mitra' => route('owner.mitra'),
            default => route('owner.dashboard'),
        };
    @endphp

    <header class="navbar">
        <div class="nav-container">
            <a href="{{ url('/') }}" class="logo">
                <img src="{{ asset('assets/icon/pawku-nobg.png') }}" alt="logo-pawku" style="width: 68px;">
            </a>

            <nav class="nav-menu">
                <a href="{{ url('/') }}">Home</a>
                <a href="{{ url('/') }}#features">Features</a>
                <a href="{{ url('/') }}#tips">Pet Care</a>
                <a href="{{ route('kalkulator.index') }}"
                    class="{{ request()->routeIs('kalkulator.*') ? 'active' : '' }}">Cek Status Berat Badan</a>
                <a href="{{ route('petshops.index') }}"
                    class="{{ request()->routeIs('petshops.*') ? 'active' : '' }}">Petshop</a>
                <a href="{{ url('/') }}#about">About</a>
            </nav>

            <!-- ACTION -->
            <div class="nav-actions">
                @if ($psLoggedIn)
                    <a href="{{ $psDashboard }}" class="btn-primary">
                        <span>Dashboard</span>
                        <svg class="icon-svg" style="width: 16px; height: 16px;" viewBox="0 0 24 24">
                            <path d="M5 12h14"></path>
                            <path d="m12 5 7 7-7 7"></path>
                        </svg>
                    </a>
                @else
                    <a href="/login" class="btn-primary">
                        <span>Sign In</span>
                        <svg class="icon-svg" style="width: 16px; height: 16px;" viewBox="0 0 24 24">
                            <path d="M5 12h14"></path>
                            <path d="m12 5 7 7-7 7"></path>
                        </svg>
                    </a>
                @endif
            </div>
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    <footer class="footer">
        <div class="footer-container">
            <div class="footer-logo">
                <div class="footer-logo-icon">🐾</div>
                <span>PawKu</span>
            </div>
            <p class="footer-copy">© {{ date('Y') }} PawKu. All rights reserved.</p>
            <div class="footer-links">
                <a href="#">Privacy</a>
                <a href="#">Terms</a>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>

</html>