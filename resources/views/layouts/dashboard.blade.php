<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Beranda Kesehatan') — Sehatin</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('assets/Sehatin.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
    @stack('styles')
</head>
<body class="dashboard-body">
    <div class="ambient-orbs" aria-hidden="true">
        <div class="ambient-orb ambient-orb--1"></div>
        <div class="ambient-orb ambient-orb--2"></div>
        <div class="ambient-orb ambient-orb--3"></div>
    </div>

    @php
        $authUser = auth()->user();
        $initials = collect(explode(' ', trim($authUser->name ?? 'US')))
            ->filter()
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->take(2)
            ->implode('');
    @endphp

    <div class="dash-shell" id="dash-shell">
        <div class="dash-backdrop" id="dash-backdrop" aria-hidden="true"></div>

        <!-- Floating Liquid-Glass Sidebar -->
        <aside class="dash-sidebar" aria-label="Navigasi Ruang Sehatin">
            <div class="sidebar-brand-row">
                <a class="sidebar-brand" href="{{ route('welcome') }}" aria-label="Sehatin Beranda">
                    <span class="sidebar-logo-box">
                        <img src="{{ asset('assets/Sehatin.svg') }}" alt="Logo Sehatin" width="24" height="24">
                    </span>
                    <span class="sidebar-brand-text">
                        <span class="sidebar-brand-name">Sehatin</span>
                        <span class="sidebar-brand-tag">Wellness Space</span>
                    </span>
                </a>
                <button type="button" class="sidebar-collapse-btn" id="sidebar-collapse-btn" title="Ciutkan atau lebarkan menu" aria-label="Ciutkan sidebar">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="15 18 9 12 15 6"/>
                    </svg>
                </button>
            </div>

            <nav class="sidebar-nav">
                <span class="nav-section-label">Utama</span>

                <a class="nav-item {{ request()->routeIs('welcome', 'dashboard.home') ? 'is-active' : '' }}" href="{{ route('welcome') }}" title="Beranda">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 9.5 12 3l9 6.5V20a1 1 0 0 1-1 1h-5.5v-6.5h-5V21H4a1 1 0 0 1-1-1z"/>
                    </svg>
                    <span class="nav-label">Beranda</span>
                </a>

                <span class="nav-section-label">Analisis Tubuh</span>

                <a class="nav-item {{ request()->routeIs('dashboard.bmi*') ? 'is-active' : '' }}" href="{{ route('dashboard.bmi') }}" title="Kalkulator BMI">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 20V10"/>
                        <path d="M18 20V4"/>
                        <path d="M6 20v-4"/>
                    </svg>
                    <span class="nav-label">Kalkulator BMI</span>
                </a>

                <a class="nav-item {{ request()->routeIs('dashboard.calorie*') ? 'is-active' : '' }}" href="{{ route('dashboard.calorie') }}" title="Kalkulator Kalori">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/>
                    </svg>
                    <span class="nav-label">Kalkulator Kalori</span>
                </a>

                <span class="nav-section-label">Panduan Harian</span>

                <a class="nav-item {{ request()->routeIs('dashboard.exercises*') ? 'is-active' : '' }}" href="{{ route('dashboard.exercises') }}" title="Program Latihan">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m6.5 6.5 11 11"/>
                        <path d="m21 21-1-1"/>
                        <path d="m3 3 1 1"/>
                        <path d="m18 22 4-4"/>
                        <path d="m2 6 4-4"/>
                        <path d="m3 10 7-7"/>
                        <path d="m14 21 7-7"/>
                    </svg>
                    <span class="nav-label">Program Latihan</span>
                </a>

                <a class="nav-item {{ request()->routeIs('dashboard.recipes*') ? 'is-active' : '' }}" href="{{ route('dashboard.recipes') }}" title="Resep Sehat">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/>
                        <path d="M7 2v20"/>
                        <path d="M21 15V2v0a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/>
                    </svg>
                    <span class="nav-label">Resep Sehat</span>
                </a>

                <a class="nav-item {{ request()->routeIs('dashboard.favorites*') ? 'is-active' : '' }}" href="{{ route('dashboard.favorites') }}" title="Favorit Saya">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>
                    </svg>
                    <span class="nav-label">Favorit Saya</span>
                </a>

                @if ($authUser?->isAdmin())
                    <span class="nav-section-label">Panel Admin</span>

                    <a class="nav-item {{ request()->routeIs('programs.*') ? 'is-active' : '' }}" href="{{ route('programs.index') }}" title="Kelola Program">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect width="7" height="7" x="3" y="3" rx="1"/>
                            <rect width="7" height="7" x="14" y="3" rx="1"/>
                            <rect width="7" height="7" x="14" y="14" rx="1"/>
                            <rect width="7" height="7" x="3" y="14" rx="1"/>
                        </svg>
                        <span class="nav-label">Kelola Program</span>
                    </a>
                @endif

                <span class="nav-section-label">Akun</span>

                <a class="nav-item {{ request()->routeIs('dashboard.settings*') ? 'is-active' : '' }}" href="{{ route('dashboard.settings') }}" title="Pengaturan">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="3"/>
                        <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>
                    </svg>
                    <span class="nav-label">Pengaturan</span>
                </a>
            </nav>

            <div class="sidebar-footer">
                <a class="sidebar-user-card" href="{{ route('dashboard.settings') }}" title="{{ $authUser->email ?? '' }}">
                    <span class="sidebar-avatar">{{ $initials ?: 'US' }}</span>
                    <span class="sidebar-user-meta">
                        <span class="sidebar-user-name">
                            {{ $authUser->name ?? 'Pengguna Sehatin' }}
                            @if ($authUser?->isAdmin())
                                <span style="margin-left: 5px; padding: 2px 6px; border-radius: 999px; background: rgba(255, 191, 32, 0.24); color: #92400e; font-size: 0.62rem; font-weight: 800; vertical-align: middle;">ADMIN</span>
                            @endif
                        </span>
                        <span class="sidebar-user-email">{{ $authUser->email ?? '' }}</span>
                    </span>
                </a>

                <div class="sidebar-footer-actions">
                    <a class="sidebar-mini-btn" href="{{ asset('sehatin.html') }}" title="Lihat Halaman Utama">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"/>
                            <path d="M2 12h20"/>
                            <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>
                        </svg>
                        <span class="sidebar-footer-label">Landing</span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}" style="margin: 0;">
                        @csrf
                        <button type="submit" class="sidebar-mini-btn sidebar-mini-btn--danger" title="Keluar dari akun">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                                <polyline points="16 17 21 12 16 7"/>
                                <line x1="21" y1="12" x2="9" y2="12"/>
                            </svg>
                            <span class="sidebar-footer-label">Keluar</span>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <!-- Main Stage -->
        <main class="dash-main">
            <div class="dash-container">
                <div class="dash-mobile-bar">
                    <a class="sidebar-brand" href="{{ route('welcome') }}">
                        <span class="sidebar-logo-box" style="width: 36px; height: 36px; border-radius: 11px;">
                            <img src="{{ asset('assets/Sehatin.svg') }}" alt="Sehatin" width="20" height="20">
                        </span>
                        <span class="sidebar-brand-name" style="font-size: 1.04rem;">Sehatin</span>
                    </a>
                    <button type="button" class="mobile-menu-btn" id="mobile-menu-btn" aria-label="Buka menu navigasi">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="3" y1="6" x2="21" y2="6"/>
                            <line x1="3" y1="12" x2="21" y2="12"/>
                            <line x1="3" y1="18" x2="21" y2="18"/>
                        </svg>
                    </button>
                </div>

                @yield('content')
            </div>
        </main>
    </div>

    <script>
        (function () {
            const shell = document.getElementById('dash-shell');
            const collapseBtn = document.getElementById('sidebar-collapse-btn');
            const mobileBtn = document.getElementById('mobile-menu-btn');
            const backdrop = document.getElementById('dash-backdrop');

            if (localStorage.getItem('sehatin_sidebar_collapsed') === '1') {
                shell?.classList.add('is-collapsed');
            }

            collapseBtn?.addEventListener('click', () => {
                shell.classList.toggle('is-collapsed');
                localStorage.setItem('sehatin_sidebar_collapsed', shell.classList.contains('is-collapsed') ? '1' : '0');
            });

            mobileBtn?.addEventListener('click', () => {
                shell.classList.toggle('is-mobile-open');
            });

            backdrop?.addEventListener('click', () => {
                shell.classList.remove('is-mobile-open');
            });

            // Interactive Favorite Toggle Buttons across catalog & detail pages
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            document.querySelectorAll('[data-favorite-toggle]').forEach((btn) => {
                btn.addEventListener('click', async (event) => {
                    event.preventDefault();
                    event.stopPropagation();

                    const type = btn.dataset.favoriteType;
                    const itemId = btn.dataset.favoriteId;
                    btn.disabled = true;

                    try {
                        const res = await fetch(@json(route('dashboard.favorites.toggle')), {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: JSON.stringify({ type, item_id: Number(itemId) }),
                        });
                        if (res.ok) {
                            const data = await res.json();
                            btn.classList.toggle('is-favorited', Boolean(data.favorited));
                            btn.setAttribute('aria-pressed', data.favorited ? 'true' : 'false');
                            const labelEl = btn.querySelector('[data-favorite-label]');
                            if (labelEl) {
                                labelEl.textContent = data.favorited ? 'Tersimpan di Favorit' : 'Simpan ke Favorit';
                            }
                        }
                    } finally {
                        btn.disabled = false;
                    }
                });
            });
        })();
    </script>
    @stack('scripts')
</body>
</html>
