<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — Sehatin</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('assets/Sehatin.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=JetBrains+Mono:wght@500;600;700&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
</head>
<body>
    <div class="auth-shell">
        <!-- Left Botanical Obsidian Architectural Showcase -->
        <aside class="auth-showcase" aria-label="Informasi platform Sehatin">
            <svg class="auth-topo-svg" viewBox="0 0 500 500" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <circle cx="250" cy="250" r="220" stroke="#7FDCD6" stroke-width="1.2" stroke-dasharray="6 8"/>
                <circle cx="250" cy="250" r="175" stroke="#7FDCD6" stroke-width="1.2"/>
                <circle cx="250" cy="250" r="130" stroke="#FFBF20" stroke-width="1" stroke-dasharray="3 6"/>
                <circle cx="250" cy="250" r="85" stroke="#7FDCD6" stroke-width="1.2"/>
            </svg>

            <div class="showcase-top">
                <a class="brand-lockup" href="{{ asset('sehatin.html') }}">
                    <span class="brand-emblem">
                        <img src="{{ asset('assets/Sehatin.svg') }}" alt="Logo Sehatin">
                    </span>
                    <span class="brand-wordmark">Sehatin</span>
                </a>

                <a class="back-home-link" href="{{ asset('sehatin.html') }}">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M19 12H5M12 19l-7-7 7-7"/>
                    </svg>
                    Lihat Beranda
                </a>
            </div>

            <div class="showcase-middle">
                <span class="protocol-kicker">
                    <span class="pulse-dot"></span>
                    SEHATIN HEALTH ECOSYSTEM · JWT HS256
                </span>

                <h1 class="showcase-headline">
                    @yield('showcase_headline')
                </h1>

                <p class="showcase-lead">
                    @yield('showcase_lead')
                </p>

                <div class="telemetry-specimen">
                    <div class="specimen-head">
                        <div>
                            <div class="specimen-title">Arsitektur Keamanan &amp; Layanan Aktif</div>
                            <div class="specimen-sub">Terintegrasi dengan REST API Program Kesehatan</div>
                        </div>
                        <span class="specimen-mono-tag">Bearer JWT</span>
                    </div>

                    <div class="specimen-metrics">
                        <div class="metric-tile">
                            <span class="metric-tile-label">Algoritma Token</span>
                            <span class="metric-tile-value accent-mint">HS256</span>
                        </div>
                        <div class="metric-tile">
                            <span class="metric-tile-label">Proteksi Route</span>
                            <span class="metric-tile-value">/api/programs</span>
                        </div>
                        <div class="metric-tile">
                            <span class="metric-tile-label">Masa Berlaku</span>
                            <span class="metric-tile-value accent-amber">60 Menit</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="showcase-bottom">
                <span>Platform Rencana Kesehatan &amp; Nutrisi Harian</span>
                <span class="flow-steps-mini">LOGIN &rarr; JWT &rarr; WELCOME HUB</span>
            </div>
        </aside>

        <!-- Right Tactile Form Atelier -->
        <main class="auth-atelier">
            <div class="atelier-card">
                <nav class="auth-mode-switch" aria-label="Pilih mode autentikasi">
                    <a class="mode-tab {{ request()->routeIs('login') ? 'is-active' : '' }}" href="{{ route('login') }}">
                        Masuk Akun
                    </a>
                    <a class="mode-tab {{ request()->routeIs('register') ? 'is-active' : '' }}" href="{{ route('register') }}">
                        Registrasi Baru
                    </a>
                </nav>

                @yield('content')
            </div>
        </main>
    </div>

    @stack('scripts')
</body>
</html>
