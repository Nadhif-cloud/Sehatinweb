@extends('layouts.dashboard')

@section('title', 'Selamat Datang — Ruang Kesehatan Sehatin')

@php
    $hour = (int) now()->format('G');
    $greeting = match (true) {
        $hour >= 4 && $hour < 11 => 'Selamat Pagi',
        $hour >= 11 && $hour < 15 => 'Selamat Siang',
        $hour >= 15 && $hour < 18 => 'Selamat Sore',
        default => 'Selamat Malam',
    };
    $waterPct = min(100, (int) round(($waterLog->glasses / max(1, $waterLog->target_glasses)) * 100));
    $nextVariant = ($smartPlan['variant'] + 1) % 4;
@endphp

@section('content')
    @if (session('auth_success'))
        <div class="dash-alert dash-alert--success reveal-up" role="status">
            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                <polyline points="22 4 12 14.01 9 11.01"/>
            </svg>
            <span>{{ session('auth_success') }}</span>
        </div>
    @endif

    <!-- Luminous Welcome Hero -->
    <section class="glass-card glass-card--dark welcome-hero reveal-up">
        <div class="welcome-hero-grid">
            <div>
                <span class="dash-eyebrow dash-eyebrow--light">
                    <span style="width: 7px; height: 7px; border-radius: 50%; background: #5eead4; display: inline-block;"></span>
                    {{ $user->isAdmin() ? 'RUANG ADMIN · SEHATIN' : 'HALAMAN SELAMAT DATANG · SEHATIN' }}
                </span>
                <h1>{{ $greeting }}, <em>{{ $user->name }}</em></h1>
                <p class="welcome-hero-lead">
                    Semua analisis kesehatan Anda saling terhubung dalam satu ruang cerdas. Rencana makan, target kalori, hidrasi harian, dan latihan {{ $todayDayName }} ini sudah disesuaikan dengan kondisi tubuh Anda.
                </p>

                <div class="welcome-hero-actions">
                    <a class="btn-glass btn-glass--amber" href="{{ route('dashboard.bmi') }}">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 20V10"/><path d="M18 20V4"/><path d="M6 20v-4"/>
                        </svg>
                        Cek BMI Sekarang
                    </a>
                    <a class="btn-glass btn-glass--translucent" href="{{ route('dashboard.calorie') }}">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/>
                        </svg>
                        Hitung Kalori Harian
                    </a>
                    @if ($smartPlan['recommended_exercise'])
                        <a class="btn-glass btn-glass--translucent" href="{{ route('dashboard.exercises.show', $smartPlan['recommended_exercise']) }}">
                            Mulai Sesi Timer
                        </a>
                    @endif
                </div>
            </div>

            <div class="hero-telemetry-grid">
                <div class="hero-stat-tile">
                    <span class="hero-stat-label">BMI Terakhir</span>
                    <span class="hero-stat-value">{{ $latestBmi ? number_format($latestBmi->bmi_value, 1) : '—' }}</span>
                    <span class="hero-stat-sub">{{ $latestBmi ? $latestBmi->category : 'Belum ada catatan' }}</span>
                </div>

                <div class="hero-stat-tile">
                    <span class="hero-stat-label">Target Kalori</span>
                    <span class="hero-stat-value">{{ number_format($smartPlan['strategy']['target_calories'], 0, ',', '.') }}</span>
                    <span class="hero-stat-sub">{{ $smartPlan['strategy']['badge'] }}</span>
                </div>

                <div class="hero-stat-tile hero-stat-tile--wide">
                    <div>
                        <span class="hero-stat-label">Konsistensi &amp; Favorit</span>
                        <span class="hero-stat-value" style="font-size: 1.32rem;">
                            {{ $smartPlan['streak_days'] }} Hari Streak &middot; {{ $favoriteCount }} Favorit
                        </span>
                        <span class="hero-stat-sub">{{ $smartPlan['completed_sessions'] }} total sesi latihan selesai dicatat</span>
                    </div>
                    <a class="btn-glass btn-glass--white btn-glass--sm" href="{{ route('dashboard.favorites') }}">Favorit</a>
                </div>
            </div>
        </div>
    </section>

    <!-- SMART DAILY PLAN + INTERACTIVE HYDRATION WIDGET -->
    <section class="smart-plan-grid reveal-up" aria-label="Rencana Harian Pintar dan Hidrasi">
        <!-- Smart Personal Meal & Workout Plan -->
        <div class="glass-card smart-plan-card">
            <div class="smart-plan-top">
                <div>
                    <span class="dash-eyebrow" style="margin-bottom: 6px;">REKOMENDASI PINTAR OTOMATIS</span>
                    <h2 style="margin: 0; font-size: 1.25rem; font-weight: 800; letter-spacing: -0.025em;">
                        Smart Daily Plan: {{ $smartPlan['strategy']['label'] }}
                    </h2>
                    <p style="margin: 4px 0 0; font-size: 0.84rem; color: var(--ink-soft);">
                        {{ $smartPlan['strategy']['focus_note'] }}
                    </p>
                </div>

                <div class="goal-switcher" role="tablist" aria-label="Pilih target kalori harian">
                    <a class="goal-tab {{ $smartPlan['goal'] === 'defisit' ? 'is-active' : '' }}" href="{{ route('welcome', ['goal' => 'defisit', 'variant' => $smartPlan['variant']]) }}">Defisit</a>
                    <a class="goal-tab {{ $smartPlan['goal'] === 'maintain' ? 'is-active' : '' }}" href="{{ route('welcome', ['goal' => 'maintain', 'variant' => $smartPlan['variant']]) }}">Seimbang</a>
                    <a class="goal-tab {{ $smartPlan['goal'] === 'surplus' ? 'is-active' : '' }}" href="{{ route('welcome', ['goal' => 'surplus', 'variant' => $smartPlan['variant']]) }}">Surplus</a>
                </div>
            </div>

            <div class="smart-meals-grid">
                @foreach ($smartPlan['meals'] as $meal)
                    <a class="smart-meal-tile" href="{{ route('dashboard.recipes.show', $meal) }}">
                        <img class="smart-meal-thumb" src="{{ asset($meal->image_url) }}" alt="{{ $meal->name }}" loading="lazy" decoding="async">
                        <div style="min-width: 0;">
                            <div class="smart-meal-slot">{{ $meal->category }}</div>
                            <div class="smart-meal-name">{{ $meal->name }}</div>
                            <div class="smart-meal-meta">{{ $meal->calories }} kkal &middot; P {{ $meal->protein_g }}g &middot; {{ $meal->prep_time_minutes }} mnt</div>
                        </div>
                    </a>
                @endforeach
            </div>

            <div class="smart-summary-strip">
                <div style="display: flex; flex-wrap: wrap; gap: 14px; align-items: center;">
                    <div>
                        <span style="display: block; font-size: 0.7rem; font-weight: 700; text-transform: uppercase; color: var(--ink-muted);">Total Menu Hari Ini</span>
                        <strong style="font-size: 1rem; color: var(--petrol-deep);">
                            {{ number_format($smartPlan['totals']['calories'], 0, ',', '.') }} / {{ number_format($smartPlan['strategy']['target_calories'], 0, ',', '.') }} kkal
                        </strong>
                    </div>
                    <span class="pill pill--emerald">Protein {{ $smartPlan['totals']['protein_g'] }}g</span>
                    <span class="pill pill--teal">Karbo {{ $smartPlan['totals']['carbs_g'] }}g</span>
                    <span class="pill pill--amber">Lemak {{ $smartPlan['totals']['fat_g'] }}g</span>
                </div>

                <a class="btn-glass btn-glass--ghost btn-glass--sm" href="{{ route('welcome', ['goal' => $smartPlan['goal'], 'variant' => $nextVariant]) }}">
                    Acak Variasi Menu &#x21bb;
                </a>
            </div>
        </div>

        <!-- Interactive Daily Water Hydration Tracker + Workout Streak -->
        <div class="glass-card hydration-card">
            <div>
                <div class="section-head" style="margin-bottom: 10px;">
                    <h2>Hidrasi Hari Ini</h2>
                    <span class="pill {{ $waterLog->glasses >= $waterLog->target_glasses ? 'pill--emerald' : 'pill--sky' }}" id="water-status-pill">
                        {{ $waterLog->glasses >= $waterLog->target_glasses ? 'Target Tercapai' : 'Aktif' }}
                    </span>
                </div>

                <div class="hydration-stage">
                    <div class="water-beaker" aria-hidden="true">
                        <div class="water-fill" id="water-fill" style="height: {{ $waterPct }}%;">
                            <div class="water-wave"></div>
                        </div>
                        <div class="water-pct-tag" id="water-pct-label">{{ $waterPct }}%</div>
                    </div>

                    <div style="flex: 1; min-width: 0;">
                        <div style="font-size: 1.95rem; font-weight: 800; color: var(--petrol-deep); line-height: 1.05; font-variant-numeric: tabular-nums;">
                            <span id="water-glasses-val">{{ $waterLog->glasses }}</span><span style="font-size: 1.05rem; color: var(--ink-muted);"> / {{ $waterLog->target_glasses }}</span>
                        </div>
                        <div style="font-size: 0.82rem; font-weight: 700; color: var(--ink); margin-top: 4px;">
                            Gelas (<span id="water-ml-val">{{ number_format($waterLog->glasses * 250, 0, ',', '.') }}</span> ml)
                        </div>
                        <p id="water-feedback" style="margin: 8px 0 0; font-size: 0.77rem; line-height: 1.45; color: var(--ink-soft);">
                            {{ $waterLog->glasses >= $waterLog->target_glasses ? 'Target hidrasi harian tercapai! Tubuh tetap segar.' : 'Klik tombol di bawah setiap kali Anda minum segelas air (250 ml).' }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="water-controls">
                <button type="button" class="btn-glass btn-glass--ghost" id="water-minus-btn" style="padding: 11px 0;" aria-label="Kurangi 1 gelas air">&minus;</button>
                <button type="button" class="btn-glass btn-glass--primary" id="water-plus-btn">+ Tambah 1 Gelas Air</button>
            </div>

            <div class="streak-banner">
                <div>
                    <div style="font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.06em; color: #92400e;">Konsistensi Latihan</div>
                    <div style="font-size: 1rem; font-weight: 800; color: var(--ink); margin-top: 2px;">
                        {{ $smartPlan['streak_days'] }} Hari Berturut-Turut
                    </div>
                </div>
                @if ($smartPlan['recommended_exercise'])
                    <a class="btn-glass btn-glass--amber btn-glass--sm" href="{{ route('dashboard.exercises.show', $smartPlan['recommended_exercise']) }}">
                        Mulai Timer
                    </a>
                @endif
            </div>
        </div>
    </section>

    <!-- 4 Quick Feature Cards -->
    <section class="quick-features-grid" aria-label="Pintasan fitur utama Sehatin">
        <a class="glass-card glass-card--interactive quick-feature-card reveal-up" style="animation-delay: 0.05s;" href="{{ route('dashboard.bmi') }}">
            <div class="qf-icon">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 20V10"/><path d="M18 20V4"/><path d="M6 20v-4"/>
                </svg>
            </div>
            <h3 class="qf-title">Indeks Massa Tubuh</h3>
            <p class="qf-desc">Ukur proporsi berat &amp; tinggi badan lengkap dengan grafik tren perkembangan BMI.</p>
            <span class="qf-link">Buka Kalkulator &rarr;</span>
        </a>

        <a class="glass-card glass-card--interactive quick-feature-card reveal-up" style="animation-delay: 0.1s;" href="{{ route('dashboard.calorie') }}">
            <div class="qf-icon qf-icon--amber">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/>
                </svg>
            </div>
            <h3 class="qf-title">Kebutuhan Kalori</h3>
            <p class="qf-desc">Hitung BMR &amp; TDEE akurat dengan formula Mifflin-St Jeor sesuai tingkat aktivitas harian.</p>
            <span class="qf-link">Hitung Kalori &rarr;</span>
        </a>

        <a class="glass-card glass-card--interactive quick-feature-card reveal-up" style="animation-delay: 0.15s;" href="{{ route('dashboard.exercises') }}">
            <div class="qf-icon qf-icon--sky">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m6.5 6.5 11 11"/><path d="m21 21-1-1"/><path d="m3 3 1 1"/><path d="m18 22 4-4"/><path d="m2 6 4-4"/><path d="m3 10 7-7"/><path d="m14 21 7-7"/>
                </svg>
            </div>
            <h3 class="qf-title">Program Latihan</h3>
            <p class="qf-desc">Ikuti jadwal 7 hari lengkap dengan Live Timer interaktif dan pencatatan streak harian.</p>
            <span class="qf-link">Lihat Jadwal &rarr;</span>
        </a>

        <a class="glass-card glass-card--interactive quick-feature-card reveal-up" style="animation-delay: 0.2s;" href="{{ route('dashboard.recipes') }}">
            <div class="qf-icon qf-icon--emerald">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2v0a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/>
                </svg>
            </div>
            <h3 class="qf-title">Resep Sehat</h3>
            <p class="qf-desc">Jelajahi menu sehat bertanda kecocokan kalori personal lengkap dengan makronutrisi.</p>
            <span class="qf-link">Jelajahi Resep &rarr;</span>
        </a>
    </section>

    <!-- Main 2-Column Content: Today's Workouts + Recent Activities -->
    <div class="home-split-grid">
        <div style="display: flex; flex-direction: column; gap: 20px;">
            <section class="glass-card section-card reveal-up" style="animation-delay: 0.22s;">
                <div class="section-head">
                    <h2>Rekomendasi Latihan · {{ $todayDayName }}</h2>
                    <a href="{{ route('dashboard.exercises') }}">Lihat Jadwal 7 Hari &rarr;</a>
                </div>

                @if ($todayExercises->isNotEmpty())
                    <div class="mini-workout-grid">
                        @foreach ($todayExercises as $exercise)
                            <a class="mini-workout-card" href="{{ route('dashboard.exercises.show', $exercise) }}">
                                <div class="mini-workout-thumb">
                                    <img src="{{ asset($exercise->image_url) }}" alt="{{ $exercise->name }}" loading="lazy" decoding="async">
                                    <div class="media-card-overlay"></div>
                                    <div class="media-card-badges">
                                        <span class="pill pill--dark">{{ $exercise->category }}</span>
                                    </div>
                                </div>
                                <div class="mini-workout-body">
                                    <h3 class="mini-workout-title">{{ $exercise->name }}</h3>
                                    <div class="mini-workout-meta">
                                        {{ $exercise->duration_minutes }} menit &middot; {{ $exercise->sets }} &middot; ~{{ $exercise->calories_burned }} kkal
                                    </div>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @else
                    <p class="dash-subtitle">Hari ini adalah jadwal pemulihan aktif. Nikmati waktu istirahat Anda!</p>
                @endif
            </section>

            <!-- Active Health Programs Strip -->
            <section class="glass-card section-card reveal-up" style="animation-delay: 0.26s;">
                <div class="section-head">
                    <h2>Program Kesehatan Unggulan</h2>
                    @if ($user->isAdmin())
                        <a href="{{ route('programs.index') }}">Kelola Program &rarr;</a>
                    @else
                        <a href="{{ route('dashboard.exercises') }}">Mulai Program &rarr;</a>
                    @endif
                </div>
                <p style="margin: 0; font-size: 0.86rem; color: var(--ink-soft);">
                    Koleksi program unggulan dalam ekosistem Sehatin untuk mendampingi gaya hidup sehat Anda.
                </p>
                <div class="program-pills-row">
                    @forelse ($programs as $program)
                        @if ($user->isAdmin())
                            <a class="program-mini-chip" href="{{ route('programs.show', $program) }}">
                                <span class="program-mini-chip-dot"></span>
                                <span>{{ $program->nama }}</span>
                            </a>
                        @else
                            <span class="program-mini-chip">
                                <span class="program-mini-chip-dot"></span>
                                <span>{{ $program->nama }}</span>
                            </span>
                        @endif
                    @empty
                        <span style="font-size: 0.85rem; color: var(--ink-muted);">Belum ada program ditambahkan.</span>
                    @endforelse
                </div>
            </section>
        </div>

        <!-- Aktivitas Terbaru -->
        <section class="glass-card section-card reveal-up" style="animation-delay: 0.28s;">
            <div class="section-head">
                <h2>Aktivitas Terbaru</h2>
                <a href="{{ route('dashboard.favorites') }}">Semua Favorit &rarr;</a>
            </div>

            @if ($recentActivities->isEmpty())
                <div class="dash-empty" style="padding: 28px 12px;">
                    <h3>Belum ada aktivitas tercatat</h3>
                    <p>Mulai dengan menghitung BMI, kalori harian, atau menyelesaikan sesi latihan Anda.</p>
                    <a class="btn-glass btn-glass--primary btn-glass--sm" href="{{ route('dashboard.bmi') }}">Mulai Hitung BMI</a>
                </div>
            @else
                <div class="activity-list">
                    @foreach ($recentActivities as $item)
                        <a class="activity-item" href="{{ $item['url'] }}">
                            <span class="activity-dot {{ $item['type'] === 'calorie' ? 'activity-dot--calorie' : ($item['type'] === 'favorite' ? 'activity-dot--favorite' : ($item['type'] === 'workout' ? 'activity-dot--workout' : '')) }}">
                                @if ($item['type'] === 'calorie')
                                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/>
                                    </svg>
                                @elseif ($item['type'] === 'favorite')
                                    <svg width="17" height="17" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                        <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>
                                    </svg>
                                @elseif ($item['type'] === 'workout')
                                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <polyline points="20 6 9 17 4 12"/>
                                    </svg>
                                @else
                                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M12 20V10"/><path d="M18 20V4"/><path d="M6 20v-4"/>
                                    </svg>
                                @endif
                            </span>
                            <div class="activity-body">
                                <div class="activity-title">{{ $item['title'] }}</div>
                                <div class="activity-meta">{{ $item['meta'] }}</div>
                            </div>
                            <span class="activity-time">{{ $item['time']->locale('id')->diffForHumans() }}</span>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            // Sinkronisasi diam-diam token sesi untuk panggilan REST API terproteksi.
            const activeToken = @json($jwtToken);
            if (activeToken) {
                try {
                    localStorage.setItem('sehatin_jwt_token', activeToken);
                } catch (_) {}
            }

            // Interactive Hydration Controls (+1 / -1 Gelas)
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const plusBtn = document.getElementById('water-plus-btn');
            const minusBtn = document.getElementById('water-minus-btn');
            const fillEl = document.getElementById('water-fill');
            const pctEl = document.getElementById('water-pct-label');
            const glassesEl = document.getElementById('water-glasses-val');
            const mlEl = document.getElementById('water-ml-val');
            const feedbackEl = document.getElementById('water-feedback');
            const pillEl = document.getElementById('water-status-pill');

            const sendWater = async (delta) => {
                if (plusBtn) plusBtn.disabled = true;
                if (minusBtn) minusBtn.disabled = true;
                try {
                    const res = await fetch(@json(route('dashboard.water.update')), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                        },
                        body: JSON.stringify({ delta }),
                    });
                    if (res.ok) {
                        const data = await res.json();
                        if (fillEl) fillEl.style.height = `${data.percent}%`;
                        if (pctEl) pctEl.textContent = `${data.percent}%`;
                        if (glassesEl) glassesEl.textContent = data.glasses;
                        if (mlEl) mlEl.textContent = new Intl.NumberFormat('id-ID').format(data.ml);
                        if (feedbackEl) feedbackEl.textContent = data.message;
                        if (pillEl) {
                            pillEl.textContent = data.achieved ? 'Target Tercapai' : 'Aktif';
                            pillEl.className = `pill ${data.achieved ? 'pill--emerald' : 'pill--sky'}`;
                        }
                    }
                } finally {
                    if (plusBtn) plusBtn.disabled = false;
                    if (minusBtn) minusBtn.disabled = false;
                }
            };

            plusBtn?.addEventListener('click', () => sendWater(1));
            minusBtn?.addEventListener('click', () => sendWater(-1));
        })();
    </script>
@endpush
