<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Selamat Datang, {{ $user->name }} — Sehatin</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('assets/Sehatin.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=JetBrains+Mono:wght@500;600;700&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
</head>
<body class="portal-body">
    @php
        $hour = (int) now()->format('H');
        $greeting = match (true) {
            $hour >= 4 && $hour < 11 => 'Selamat Pagi',
            $hour >= 11 && $hour < 15 => 'Selamat Siang',
            $hour >= 15 && $hour < 19 => 'Selamat Sore',
            default => 'Selamat Malam',
        };
        $initials = collect(explode(' ', trim($user->name)))
            ->filter()
            ->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->take(2)
            ->implode('');
        $tokenParts = explode('.', $jwtToken);
    @endphp

    <!-- Top Portal Bar -->
    <header class="portal-topbar">
        <div class="portal-topbar-inner">
            <a class="brand-lockup" href="{{ route('welcome') }}">
                <span class="brand-emblem">
                    <img src="{{ asset('assets/Sehatin.svg') }}" alt="Logo Sehatin">
                </span>
                <span class="brand-wordmark" style="color: var(--sh-ink);">Sehatin</span>
            </a>

            <nav class="portal-nav" aria-label="Navigasi Ruang Member">
                <a class="portal-nav-link is-current" href="{{ route('welcome') }}" aria-current="page">Ruang Sambutan</a>
                <a class="portal-nav-link" href="{{ route('programs.index') }}">Kelola Program</a>
                <a class="portal-nav-link" href="{{ asset('sehatin.html') }}">Beranda Utama</a>
                <a class="portal-nav-link" href="{{ asset('sehatin.html#kalkulator') }}">Kalkulator BMI</a>
            </nav>

            <div class="portal-user-cluster">
                <div class="user-chip" title="{{ $user->email }}">
                    <span class="user-avatar">{{ $initials ?: 'SH' }}</span>
                    <span class="user-chip-name">{{ $user->name }}</span>
                </div>

                <form method="POST" action="{{ route('logout') }}" id="logout-form">
                    @csrf
                    <button type="submit" class="btn-logout">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                            <polyline points="16 17 21 12 16 7"/>
                            <line x1="21" y1="12" x2="9" y2="12"/>
                        </svg>
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="portal-main">
        @if (session('auth_success'))
            <div class="notice-banner notice-banner--success" role="status" style="margin-bottom: 0;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                    <polyline points="22 4 12 14.01 9 11.01"/>
                </svg>
                <span>{{ session('auth_success') }}</span>
            </div>
        @endif

        <!-- 1. Editorial Welcome Hero -->
        <section class="welcome-hero-panel" aria-labelledby="welcome-heading">
            <div class="welcome-hero-copy">
                <span class="welcome-status-pill">
                    <span class="pulse-dot"></span>
                    TERAUTENTIKASI &middot; JWT BEARER TOKEN AKTIF
                </span>

                <h1 id="welcome-heading" class="welcome-display-title">
                    {{ $greeting }}, {{ $user->name }}.
                    <span class="serif-accent">Selamat datang di ruang kendali personal Sehatin Anda.</span>
                </h1>

                <p class="welcome-description">
                    Akun Anda berhasil diverifikasi. Dari halaman sambutan ini, Anda bebas memilih apakah ingin langsung mengelola data program kesehatan, menguji keamanan endpoint REST API dengan token JWT aktif, atau melanjutkan ke halaman utama Sehatin.
                </p>

                <div class="welcome-cta-group">
                    <a class="btn-portal-amber" href="{{ route('programs.index') }}">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="3" width="7" height="7" rx="1"/>
                            <rect x="14" y="3" width="7" height="7" rx="1"/>
                            <rect x="14" y="14" width="7" height="7" rx="1"/>
                            <rect x="3" y="14" width="7" height="7" rx="1"/>
                        </svg>
                        Buka Kelola Program
                    </a>

                    <a class="btn-portal-glass" href="{{ asset('sehatin.html') }}">
                        <span>Lanjut ke Beranda Utama</span>
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12h14M12 5l7 7-7 7"/>
                        </svg>
                    </a>
                </div>
            </div>

            <!-- Member Identity & Token Telemetry Pass -->
            <aside class="identity-pass-card" aria-label="Ringkasan identitas sesi">
                <div class="pass-header">
                    <span class="pass-label">SEHATIN MEMBER PASS</span>
                    <span class="pass-id">#SH-{{ str_pad((string) $user->id, 4, '0', STR_PAD_LEFT) }}</span>
                </div>

                <div class="pass-rows">
                    <div class="pass-row">
                        <span class="pass-row-key">Nama Akun</span>
                        <span class="pass-row-val">{{ $user->name }}</span>
                    </div>
                    <div class="pass-row">
                        <span class="pass-row-key">Email Terdaftar</span>
                        <span class="pass-row-val">{{ $user->email }}</span>
                    </div>
                    <div class="pass-row">
                        <span class="pass-row-key">Skema Token API</span>
                        <span class="pass-row-val mono">Bearer &middot; HS256</span>
                    </div>
                    <div class="pass-row">
                        <span class="pass-row-key">Sisa Waktu Token</span>
                        <span class="pass-row-val mono" id="jwt-ttl-countdown" data-exp="{{ $jwtPayload['exp'] ?? (time() + $jwtTtl) }}">60m 00s</span>
                    </div>
                    <div class="pass-row">
                        <span class="pass-row-key">Program Tersimpan</span>
                        <span class="pass-row-val">{{ $programs->count() }} Program Aktif</span>
                    </div>
                </div>
            </aside>
        </section>

        <!-- 2. Asymmetric Bento Workspace: Active Programs + Ecosystem Shortcuts -->
        <section class="portal-bento-grid" aria-label="Ringkasan program dan pintasan fitur">
            <div class="bento-card">
                <div class="bento-head">
                    <div>
                        <p class="bento-kicker">DATABASE KATALOG</p>
                        <h2 class="bento-title">Program Kesehatan Aktif</h2>
                    </div>
                    <span class="bento-badge">{{ $programs->count() }} Terdaftar</span>
                </div>

                @if ($programs->isEmpty())
                    <p style="color: var(--sh-slate); font-size: 14px; margin: 0;">
                        Belum ada program kesehatan yang tersimpan di database. Mulai tambahkan program pertama Anda sekarang.
                    </p>
                @else
                    <div class="program-preview-list">
                        @foreach ($programs->take(4) as $index => $program)
                            <div class="program-preview-item">
                                <div class="program-preview-left">
                                    {{-- Tampilkan thumbnail gambar program dari storage jika tersedia. --}}
                                    @if ($program->image)
                                        <img
                                            class="program-preview-thumb"
                                            src="{{ asset('storage/' . $program->image) }}"
                                            alt="{{ $program->nama }}"
                                            loading="lazy"
                                        >
                                    @else
                                        <span class="program-index-pill">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                    @endif
                                    <div>
                                        <h3 class="program-preview-name">{{ $program->nama }}</h3>
                                        <p class="program-preview-desc">{{ $program->deskripsi }}</p>
                                    </div>
                                </div>
                                <a class="program-preview-link" href="{{ route('programs.show', $program) }}">Detail</a>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="bento-footer-actions">
                    <a class="text-action-link" href="{{ route('programs.create') }}">+ Tambah Program Baru</a>
                    <a class="text-action-link" href="{{ route('programs.index') }}">Lihat Seluruh Tabel CRUD &rarr;</a>
                </div>
            </div>

            <div class="bento-card">
                <div class="bento-head">
                    <div>
                        <p class="bento-kicker">NAVIGASI CEPAT</p>
                        <h2 class="bento-title">Jelajahi Fitur Sehatin</h2>
                    </div>
                </div>

                <div class="destination-stack">
                    <a class="destination-card" href="{{ asset('sehatin.html#kalkulator') }}">
                        <span class="destination-icon">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="4" y="2" width="16" height="20" rx="2"/>
                                <line x1="8" y1="6" x2="16" y2="6"/>
                                <line x1="16" y1="14" x2="16" y2="18"/>
                                <path d="M16 10h.01M12 10h.01M8 10h.01M12 14h.01M8 14h.01M12 18h.01M8 18h.01"/>
                            </svg>
                        </span>
                        <div>
                            <h3 class="destination-title">Kalkulator BMI &amp; Kalori Harian</h3>
                            <p class="destination-sub">Hitung skor Indeks Massa Tubuh dan estimasi TDEE harian Anda.</p>
                        </div>
                    </a>

                    <a class="destination-card" href="{{ asset('sehatin.html#agenda') }}">
                        <span class="destination-icon">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M18 8h1a4 4 0 0 1 0 8h-1"/>
                                <path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"/>
                                <line x1="6" y1="1" x2="6" y2="4"/>
                                <line x1="10" y1="1" x2="10" y2="4"/>
                                <line x1="14" y1="1" x2="14" y2="4"/>
                            </svg>
                        </span>
                        <div>
                            <h3 class="destination-title">Rekomendasi Menu Sehat</h3>
                            <p class="destination-sub">Temukan inspirasi menu bernutrisi lengkap dengan takaran kalori.</p>
                        </div>
                    </a>

                    <a class="destination-card" href="{{ route('programs.create') }}">
                        <span class="destination-icon">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="12" y1="5" x2="12" y2="19"/>
                                <line x1="5" y1="12" x2="19" y2="12"/>
                            </svg>
                        </span>
                        <div>
                            <h3 class="destination-title">Buat Program Kesehatan Baru</h3>
                            <p class="destination-sub">Tambahkan program baru langsung ke tabel database Sehatin.</p>
                        </div>
                    </a>
                </div>
            </div>
        </section>

        <!-- 3. Interactive JWT Architecture & Task 03 Live API Verifier -->
        <section class="jwt-console" aria-labelledby="jwt-console-heading">
            <div class="jwt-console-header">
                <div>
                    <span class="protocol-kicker">SPRINT 09 &middot; TASK 01 &ndash; TASK 03 VERIFICATION CONSOLE</span>
                    <h2 id="jwt-console-heading" class="jwt-console-title">Inspektor JWT Token &amp; Penguji Protected API</h2>
                    <p class="jwt-console-desc">
                        Salin token di bawah ini untuk pengujian di Postman / Insomnia, atau jalankan simulasi langsung ke endpoint terproteksi <code>GET /api/programs</code>.
                    </p>
                </div>
            </div>

            <div class="jwt-console-grid">
                <!-- Token Anatomy Box -->
                <div class="jwt-box">
                    <div class="jwt-box-top">
                        <span class="jwt-box-label">JSON Web Token Aktif (RFC 7519)</span>
                        <button type="button" class="btn-copy-jwt" id="copy-jwt-btn" data-token="{{ $jwtToken }}">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="9" y="9" width="13" height="13" rx="2" ry="2"/>
                                <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>
                            </svg>
                            <span id="copy-jwt-label">Salin Token</span>
                        </button>
                    </div>

                    <div class="jwt-token-visual" aria-label="Representasi tiga bagian JWT">
                        <span class="jwt-seg-header">{{ $tokenParts[0] ?? '' }}</span><span class="jwt-seg-dot">.</span><span class="jwt-seg-payload">{{ $tokenParts[1] ?? '' }}</span><span class="jwt-seg-dot">.</span><span class="jwt-seg-signature">{{ $tokenParts[2] ?? '' }}</span>
                    </div>

                    <div class="jwt-legend">
                        <span><i class="legend-swatch" style="background: #fb7185;"></i>Header (HS256)</span>
                        <span><i class="legend-swatch" style="background: #38bdf8;"></i>Payload (User Claims)</span>
                        <span><i class="legend-swatch" style="background: #fbbf24;"></i>HMAC Signature</span>
                    </div>

                    <pre class="jwt-claims-pre">{{ json_encode(['header' => ['alg' => 'HS256', 'typ' => 'JWT'], 'payload' => ['userId' => $jwtPayload['userId'] ?? $user->id, 'email' => $jwtPayload['email'] ?? $user->email, 'iat' => $jwtPayload['iat'] ?? null, 'exp' => $jwtPayload['exp'] ?? null]], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                </div>

                <!-- Task 03 Live Endpoint Tester -->
                <div class="jwt-box">
                    <div class="jwt-box-top">
                        <span class="jwt-box-label">Uji Langsung Protected Route &middot; GET /api/programs</span>
                    </div>

                    <div class="sandbox-btn-row" role="group" aria-label="Pilih skenario pengujian Task 03">
                        <button type="button" class="btn-sandbox is-selected" data-scenario="valid">
                            01 &middot; Token Valid
                            <small>Bearer &lt;access_token&gt;</small>
                        </button>
                        <button type="button" class="btn-sandbox" data-scenario="missing">
                            02 &middot; Tanpa Token
                            <small>Header kosong (401)</small>
                        </button>
                        <button type="button" class="btn-sandbox" data-scenario="invalid">
                            03 &middot; Token Invalid
                            <small>Bearer invalidtoken (401)</small>
                        </button>
                    </div>

                    <div class="sandbox-status-bar">
                        <span id="sandbox-header-preview">Authorization: Bearer {{ substr($jwtToken, 0, 18) }}...</span>
                        <span id="sandbox-http-badge" class="http-badge http-badge--ok">Siap Diuji</span>
                    </div>

                    <pre class="api-response-pre" id="sandbox-response-output">// Klik salah satu skenario di atas untuk mengirim request nyata ke GET /api/programs...</pre>
                </div>
            </div>
        </section>
    </main>

    <script>
        (() => {
            const activeToken = @json($jwtToken);

            // Simpan di localStorage untuk sinkronisasi client-side dan bersihkan saat logout
            try {
                localStorage.setItem('sehatin_jwt_token', activeToken);
            } catch (_) {}

            document.getElementById('logout-form')?.addEventListener('submit', () => {
                try {
                    localStorage.removeItem('sehatin_jwt_token');
                } catch (_) {}
            });

            // Countdown masa berlaku JWT
            const countdownEl = document.getElementById('jwt-ttl-countdown');
            if (countdownEl) {
                const expTimestamp = Number(countdownEl.dataset.exp || 0);
                const updateCountdown = () => {
                    const remaining = Math.max(0, expTimestamp - Math.floor(Date.now() / 1000));
                    const mins = Math.floor(remaining / 60);
                    const secs = remaining % 60;
                    countdownEl.textContent = remaining > 0
                        ? `${mins}m ${String(secs).padStart(2, '0')}s`
                        : 'Kedaluwarsa';
                };
                updateCountdown();
                setInterval(updateCountdown, 1000);
            }

            // Salin token untuk Postman / Insomnia
            const copyBtn = document.getElementById('copy-jwt-btn');
            const copyLabel = document.getElementById('copy-jwt-label');
            copyBtn?.addEventListener('click', async () => {
                try {
                    await navigator.clipboard.writeText(activeToken);
                    if (copyLabel) copyLabel.textContent = 'Tersalin!';
                    setTimeout(() => {
                        if (copyLabel) copyLabel.textContent = 'Salin Token';
                    }, 1800);
                } catch (_) {
                    if (copyLabel) copyLabel.textContent = 'Gagal menyalin';
                }
            });

            // Task 03 Interactive API Sandbox
            const scenarioButtons = document.querySelectorAll('[data-scenario]');
            const headerPreview = document.getElementById('sandbox-header-preview');
            const httpBadge = document.getElementById('sandbox-http-badge');
            const responseOutput = document.getElementById('sandbox-response-output');

            const runScenario = async (scenario) => {
                const headers = { 'Accept': 'application/json' };

                if (scenario === 'valid') {
                    headers['Authorization'] = `Bearer ${activeToken}`;
                    headerPreview.textContent = `Authorization: Bearer ${activeToken.slice(0, 20)}...`;
                } else if (scenario === 'missing') {
                    headerPreview.textContent = 'Authorization: (tidak dikirim)';
                } else {
                    headers['Authorization'] = 'Bearer invalidtoken';
                    headerPreview.textContent = 'Authorization: Bearer invalidtoken';
                }

                responseOutput.textContent = 'Mengirim request GET /api/programs ...';

                try {
                    const response = await fetch('/api/programs', { headers });
                    const json = await response.json();

                    httpBadge.textContent = `${response.status} ${response.ok ? 'OK' : 'Unauthorized'}`;
                    httpBadge.className = `http-badge ${response.ok ? 'http-badge--ok' : 'http-badge--err'}`;
                    responseOutput.textContent = JSON.stringify(json, null, 2);
                } catch (err) {
                    httpBadge.textContent = 'Network Error';
                    httpBadge.className = 'http-badge http-badge--err';
                    responseOutput.textContent = String(err);
                }
            };

            scenarioButtons.forEach((btn) => {
                btn.addEventListener('click', () => {
                    scenarioButtons.forEach((b) => b.classList.remove('is-selected'));
                    btn.classList.add('is-selected');
                    runScenario(btn.dataset.scenario);
                });
            });

            // Jalankan skenario valid otomatis saat halaman dibuka agar langsung terlihat hidup
            runScenario('valid');
        })();
    </script>
</body>
</html>
