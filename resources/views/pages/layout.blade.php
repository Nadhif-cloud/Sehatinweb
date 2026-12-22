<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — Sehatin</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('assets/Sehatin.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
    <style>
        .public-page-nav {
            position: sticky;
            top: 16px;
            z-index: 40;
            max-width: 960px;
            margin: 18px auto 26px;
            padding: 12px 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-radius: 999px;
        }
        .public-page-main {
            max-width: 960px;
            margin: 0 auto 64px;
            padding: 0 20px;
        }
        .legal-prose h3 {
            margin: 22px 0 8px;
            font-size: 1.08rem;
            font-weight: 800;
            color: var(--ink);
        }
        .legal-prose p {
            margin: 0 0 12px;
            font-size: 0.94rem;
            line-height: 1.7;
            color: var(--ink-soft);
        }
    </style>
</head>
<body class="dashboard-body">
    <div class="ambient-orbs" aria-hidden="true">
        <div class="ambient-orb ambient-orb--1"></div>
        <div class="ambient-orb ambient-orb--2"></div>
    </div>

    <div style="padding: 0 20px; position: relative; z-index: 2;">
        <header class="glass-card public-page-nav">
            <a class="sidebar-brand" href="{{ asset('sehatin.html') }}">
                <span class="sidebar-logo-box" style="width: 36px; height: 36px; border-radius: 11px;">
                    <img src="{{ asset('assets/Sehatin.svg') }}" alt="Sehatin" width="20" height="20">
                </span>
                <span class="sidebar-brand-name" style="font-size: 1.06rem;">Sehatin</span>
            </a>

            <div style="display: flex; gap: 10px; align-items: center;">
                <a class="btn-glass btn-glass--ghost btn-glass--sm" href="{{ asset('sehatin.html') }}">Kembali ke Beranda</a>
                @auth
                    <a class="btn-glass btn-glass--primary btn-glass--sm" href="{{ route('welcome') }}">Buka Dashboard</a>
                @else
                    <a class="btn-glass btn-glass--primary btn-glass--sm" href="{{ route('login') }}">Masuk</a>
                @endauth
            </div>
        </header>
    </div>

    <main class="public-page-main" style="position: relative; z-index: 2;">
        @yield('content')
    </main>
</body>
</html>
