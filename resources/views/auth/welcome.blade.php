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
                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 6px;">
                        <span class="dash-eyebrow" style="margin-bottom: 0;">REKOMENDASI PINTAR OTOMATIS</span>
                        @if (! empty($smartPlan['profile_applied']))
                            <span class="pill pill--emerald" style="padding: 2px 10px; font-size: 0.7rem;">&#10003; Tersesuaikan Profil</span>
                        @endif
                    </div>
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

    <!-- REKOMENDASI PERSONAL UNTUKMU (AI GEMINI + GUARDRAIL KEAMANAN) -->
    <section id="rekomendasi-personal" class="glass-card personal-rec-card reveal-up" style="animation-delay: 0.04s;" aria-label="Rekomendasi Personal Untukmu">
        <div class="smart-plan-top">
            <div>
                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 6px;">
                    <span class="dash-eyebrow" style="margin-bottom: 0;">PERSONALISASI AI &amp; GUARDRAIL</span>
                    <span class="pill {{ $profileCompletion['filled'] >= 4 ? 'pill--emerald' : 'pill--teal' }}">
                        Profil personalisasi: {{ $profileCompletion['filled'] }}/{{ $profileCompletion['total'] }} terisi
                    </span>
                    @if ($personalRecommendation)
                        <span class="pill {{ $personalRecommendation['source'] === 'gemini' ? 'pill--sky' : 'pill--amber' }}" id="personal-rec-source-pill">
                            {{ $personalRecommendation['source_label'] }}
                        </span>
                    @else
                        <span class="pill pill--sky" id="personal-rec-source-pill" style="display: none;"></span>
                    @endif
                </div>
                <h2 style="margin: 0; font-size: 1.28rem; font-weight: 800; letter-spacing: -0.025em;">
                    Rekomendasi Personal Untukmu
                </h2>
                <p style="margin: 4px 0 0; font-size: 0.84rem; color: var(--ink-soft);" id="personal-rec-updated-label">
                    @if ($personalRecommendation)
                        Disusun dari katalog Sehatin &middot; Diperbarui {{ $personalRecommendation['generated_at_human'] }}
                    @else
                        Rekomendasi latihan dan resep dari katalog Sehatin yang disesuaikan dengan tujuan, cedera, alergi, dan preferensi makan Anda.
                    @endif
                </p>
            </div>

            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <a class="btn-glass btn-glass--ghost btn-glass--sm" href="{{ route('dashboard.settings') }}#personalisasi">
                    Atur Profil
                </a>
                <form method="POST" action="{{ route('api.personal-recommendation') }}" id="personal-rec-form" style="margin: 0;">
                    @csrf
                    <button type="submit" class="btn-glass btn-glass--primary btn-glass--sm" id="personal-rec-btn">
                        <span id="personal-rec-btn-label">{{ $personalRecommendation ? 'Perbarui Rekomendasi' : 'Buat Rekomendasi' }}</span>
                    </button>
                </form>
            </div>
        </div>

        @if (session('recommendation_success'))
            <div class="dash-alert dash-alert--success" role="status">{{ session('recommendation_success') }}</div>
        @endif
        @if (session('recommendation_error'))
            <div class="dash-alert dash-alert--error" role="alert">{{ session('recommendation_error') }}</div>
        @endif

        <div id="personal-rec-feedback" class="dash-alert" style="display: none;" role="status"></div>

        @if (! $profileCompletion['has_any'])
            <div class="personal-profile-nudge">
                <div>
                    <strong style="display: block; font-size: 0.9rem; color: var(--ink);">Lengkapi profil personalisasimu agar hasil makin akurat</strong>
                    <span style="font-size: 0.82rem; color: var(--ink-soft);">
                        Isi tujuan, level latihan, kondisi cedera, alergi, dan preferensi makan di Pengaturan. Kamu tetap bisa menekan tombol "{{ $personalRecommendation ? 'Perbarui Rekomendasi' : 'Buat Rekomendasi' }}" sekarang.
                    </span>
                </div>
                <a class="btn-glass btn-glass--ghost btn-glass--sm" href="{{ route('dashboard.settings') }}#personalisasi">
                    Lengkapi Profil &rarr;
                </a>
            </div>
        @endif

        <div id="personal-rec-loading" class="personal-rec-loading" style="display: none;" aria-live="polite">
            <span class="personal-loading-spinner" aria-hidden="true"></span>
            <div>
                <strong style="display: block; font-size: 0.9rem; color: var(--ink);">Sedang menyusun rekomendasi personal...</strong>
                <span style="font-size: 0.8rem; color: var(--ink-soft);">Memeriksa profil kesehatan, menyaring aturan keamanan, dan memilih latihan serta resep terbaik untukmu.</span>
            </div>
        </div>

        <div id="personal-rec-body">
            @if ($personalRecommendation)
                <div class="personal-rec-summary-box">
                    <p style="margin: 0; font-size: 0.92rem; line-height: 1.6; color: var(--ink);">{{ $personalRecommendation['ringkasan'] }}</p>
                    <div class="personal-rec-meta-row">
                        <span class="pill pill--emerald">Target Kalori: {{ number_format($personalRecommendation['target_kalori'], 0, ',', '.') }} kkal/hari</span>
                        @if (! empty($personalRecommendation['catatan_keamanan']))
                            <span class="personal-safety-note">
                                <strong>Keamanan:</strong> {{ $personalRecommendation['catatan_keamanan'] }}
                            </span>
                        @endif
                    </div>
                </div>

                <div class="personal-rec-grid">
                    <!-- Latihan Rekomendasi -->
                    <div>
                        <div class="personal-rec-col-head">
                            <h3>Latihan Pilihan Untukmu</h3>
                            <a href="{{ route('dashboard.exercises') }}">Semua Latihan &rarr;</a>
                        </div>
                        @if (! empty($personalRecommendation['latihan']))
                            <div class="personal-rec-list">
                                @foreach ($personalRecommendation['latihan'] as $item)
                                    <a class="smart-meal-tile personal-rec-tile" href="{{ $item['url'] }}">
                                        <img class="smart-meal-thumb" src="{{ $item['image_url'] }}" alt="{{ $item['name'] }}" loading="lazy" decoding="async">
                                        <div style="min-width: 0; flex: 1;">
                                            <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                                <span class="smart-meal-slot">{{ $item['hari'] }}</span>
                                                <span class="pill pill--teal" style="padding: 2px 8px; font-size: 0.66rem;">{{ ucfirst($item['level']) }}</span>
                                                <span class="pill {{ $item['dampak'] === 'low_impact' ? 'pill--emerald' : 'pill--amber' }}" style="padding: 2px 8px; font-size: 0.66rem;">
                                                    {{ $item['dampak'] === 'low_impact' ? 'Low Impact' : 'High Impact' }}
                                                </span>
                                            </div>
                                            <div class="smart-meal-name">{{ $item['name'] }}</div>
                                            <div class="personal-rec-reason">{{ $item['alasan'] }}</div>
                                            <div class="smart-meal-meta">{{ $item['duration_minutes'] }} mnt &middot; ~{{ $item['calories_burned'] }} kkal</div>
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                        @else
                            <p style="margin: 0; font-size: 0.84rem; color: var(--ink-muted);">Tidak ada latihan yang cocok dengan filter cedera saat ini. Sesuaikan profil cedera di Pengaturan.</p>
                        @endif
                    </div>

                    <!-- Resep Rekomendasi -->
                    <div>
                        <div class="personal-rec-col-head">
                            <h3>Resep Pilihan Untukmu</h3>
                            <a href="{{ route('dashboard.recipes') }}">Semua Resep &rarr;</a>
                        </div>
                        @if (! empty($personalRecommendation['resep']))
                            <div class="personal-rec-list">
                                @foreach ($personalRecommendation['resep'] as $item)
                                    <div class="smart-meal-tile personal-rec-tile personal-rec-recipe-row">
                                        <a href="{{ $item['url'] }}" style="display: flex; align-items: center; gap: 12px; min-width: 0; flex: 1; text-decoration: none; color: inherit;">
                                            <img class="smart-meal-thumb" src="{{ $item['image_url'] }}" alt="{{ $item['name'] }}" loading="lazy" decoding="async">
                                            <div style="min-width: 0; flex: 1;">
                                                <div class="smart-meal-slot">{{ $item['category'] }}</div>
                                                <div class="smart-meal-name">{{ $item['name'] }}</div>
                                                <div class="personal-rec-reason">{{ $item['alasan'] }}</div>
                                                <div class="smart-meal-meta">{{ $item['calories'] }} kkal &middot; P {{ $item['protein_g'] }}g &middot; {{ $item['prep_time_minutes'] }} mnt</div>
                                            </div>
                                        </a>
                                        <button
                                            type="button"
                                            class="fav-heart-btn personal-rec-fav-btn {{ $item['is_favorited'] ? 'is-favorited' : '' }}"
                                            data-favorite-toggle
                                            data-favorite-type="recipe"
                                            data-favorite-id="{{ $item['id'] }}"
                                            aria-label="Simpan {{ $item['name'] }} ke favorit"
                                            aria-pressed="{{ $item['is_favorited'] ? 'true' : 'false' }}"
                                        >
                                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>
                                            </svg>
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p style="margin: 0; font-size: 0.84rem; color: var(--ink-muted);">Tidak ada resep yang cocok dengan kombinasi alergi dan diet saat ini. Periksa kembali profil alergi di Pengaturan.</p>
                        @endif
                    </div>
                </div>
            @else
                <div class="dash-empty" style="padding: 24px 12px;">
                    <h3 style="margin-top: 0;">Belum ada rekomendasi personal tersimpan</h3>
                    <p style="margin-bottom: 0;">Klik tombol <strong>Buat Rekomendasi</strong> di kanan atas untuk menyusun rencana latihan dan resep aman berdasarkan profil kesehatan Anda.</p>
                </div>
            @endif
        </div>

        <p class="personal-rec-disclaimer">
            Rekomendasi disusun dengan bantuan AI berdasarkan profilmu dan bukan pengganti saran medis. Hentikan latihan bila terasa nyeri.
        </p>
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

            // Rekomendasi Personal AI Gemini + Guardrail via POST /api/rekomendasi-personal
            const recForm = document.getElementById('personal-rec-form');
            const recBtn = document.getElementById('personal-rec-btn');
            const recBtnLabel = document.getElementById('personal-rec-btn-label');
            const recLoading = document.getElementById('personal-rec-loading');
            const recBody = document.getElementById('personal-rec-body');
            const recFeedback = document.getElementById('personal-rec-feedback');
            const recSourcePill = document.getElementById('personal-rec-source-pill');
            const recUpdatedLabel = document.getElementById('personal-rec-updated-label');

            const escapeHtml = (str) => String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');

            const bindFavoriteButton = (btn) => {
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
                                'X-CSRF-TOKEN': csrf,
                            },
                            body: JSON.stringify({ type, item_id: Number(itemId) }),
                        });
                        if (res.ok) {
                            const data = await res.json();
                            btn.classList.toggle('is-favorited', Boolean(data.favorited));
                            btn.setAttribute('aria-pressed', data.favorited ? 'true' : 'false');
                        }
                    } finally {
                        btn.disabled = false;
                    }
                });
            };

            const renderPersonalRecommendation = (rec) => {
                if (!recBody || !rec) return;

                const fmtCal = new Intl.NumberFormat('id-ID').format(Number(rec.target_kalori || 2000));
                const exercisesHtml = (rec.latihan || []).length
                    ? rec.latihan.map((item) => {
                        const impactClass = item.dampak === 'low_impact' ? 'pill--emerald' : 'pill--amber';
                        const impactText = item.dampak === 'low_impact' ? 'Low Impact' : 'High Impact';
                        const levelText = item.level ? item.level.charAt(0).toUpperCase() + item.level.slice(1) : 'Pemula';
                        return `
                            <a class="smart-meal-tile personal-rec-tile" href="${escapeHtml(item.url)}">
                                <img class="smart-meal-thumb" src="${escapeHtml(item.image_url)}" alt="${escapeHtml(item.name)}" loading="lazy" decoding="async">
                                <div style="min-width: 0; flex: 1;">
                                    <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                        <span class="smart-meal-slot">${escapeHtml(item.hari)}</span>
                                        <span class="pill pill--teal" style="padding: 2px 8px; font-size: 0.66rem;">${escapeHtml(levelText)}</span>
                                        <span class="pill ${impactClass}" style="padding: 2px 8px; font-size: 0.66rem;">${impactText}</span>
                                    </div>
                                    <div class="smart-meal-name">${escapeHtml(item.name)}</div>
                                    <div class="personal-rec-reason">${escapeHtml(item.alasan)}</div>
                                    <div class="smart-meal-meta">${escapeHtml(item.duration_minutes)} mnt &middot; ~${escapeHtml(item.calories_burned)} kkal</div>
                                </div>
                            </a>`;
                    }).join('')
                    : '<p style="margin: 0; font-size: 0.84rem; color: var(--ink-muted);">Tidak ada latihan yang cocok dengan filter cedera saat ini.</p>';

                const recipesHtml = (rec.resep || []).length
                    ? rec.resep.map((item) => `
                        <div class="smart-meal-tile personal-rec-tile personal-rec-recipe-row">
                            <a href="${escapeHtml(item.url)}" style="display: flex; align-items: center; gap: 12px; min-width: 0; flex: 1; text-decoration: none; color: inherit;">
                                <img class="smart-meal-thumb" src="${escapeHtml(item.image_url)}" alt="${escapeHtml(item.name)}" loading="lazy" decoding="async">
                                <div style="min-width: 0; flex: 1;">
                                    <div class="smart-meal-slot">${escapeHtml(item.category)}</div>
                                    <div class="smart-meal-name">${escapeHtml(item.name)}</div>
                                    <div class="personal-rec-reason">${escapeHtml(item.alasan)}</div>
                                    <div class="smart-meal-meta">${escapeHtml(item.calories)} kkal &middot; P ${escapeHtml(item.protein_g)}g &middot; ${escapeHtml(item.prep_time_minutes)} mnt</div>
                                </div>
                            </a>
                            <button
                                type="button"
                                class="fav-heart-btn personal-rec-fav-btn ${item.is_favorited ? 'is-favorited' : ''}"
                                data-favorite-toggle
                                data-favorite-type="recipe"
                                data-favorite-id="${escapeHtml(item.id)}"
                                aria-label="Simpan ${escapeHtml(item.name)} ke favorit"
                                aria-pressed="${item.is_favorited ? 'true' : 'false'}"
                            >
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>
                                </svg>
                            </button>
                        </div>`).join('')
                    : '<p style="margin: 0; font-size: 0.84rem; color: var(--ink-muted);">Tidak ada resep yang cocok dengan kombinasi alergi dan diet saat ini.</p>';

                const safetyHtml = rec.catatan_keamanan
                    ? `<span class="personal-safety-note"><strong>Keamanan:</strong> ${escapeHtml(rec.catatan_keamanan)}</span>`
                    : '';

                recBody.innerHTML = `
                    <div class="personal-rec-summary-box">
                        <p style="margin: 0; font-size: 0.92rem; line-height: 1.6; color: var(--ink);">${escapeHtml(rec.ringkasan)}</p>
                        <div class="personal-rec-meta-row">
                            <span class="pill pill--emerald">Target Kalori: ${fmtCal} kkal/hari</span>
                            ${safetyHtml}
                        </div>
                    </div>
                    <div class="personal-rec-grid">
                        <div>
                            <div class="personal-rec-col-head">
                                <h3>Latihan Pilihan Untukmu</h3>
                                <a href="${escapeHtml(@json(route('dashboard.exercises')))}">Semua Latihan &rarr;</a>
                            </div>
                            <div class="personal-rec-list">${exercisesHtml}</div>
                        </div>
                        <div>
                            <div class="personal-rec-col-head">
                                <h3>Resep Pilihan Untukmu</h3>
                                <a href="${escapeHtml(@json(route('dashboard.recipes')))}">Semua Resep &rarr;</a>
                            </div>
                            <div class="personal-rec-list">${recipesHtml}</div>
                        </div>
                    </div>`;

                recBody.querySelectorAll('[data-favorite-toggle]').forEach(bindFavoriteButton);

                if (recSourcePill) {
                    recSourcePill.style.display = 'inline-flex';
                    recSourcePill.textContent = rec.source_label || 'Disusun AI Gemini';
                    recSourcePill.className = `pill ${rec.source === 'gemini' ? 'pill--sky' : 'pill--amber'}`;
                }
                if (recUpdatedLabel) {
                    recUpdatedLabel.textContent = `Disusun dari katalog Sehatin · Diperbarui ${rec.generated_at_human || 'baru saja'}`;
                }
                if (recBtnLabel) {
                    recBtnLabel.textContent = 'Perbarui Rekomendasi';
                }
            };

            recForm?.addEventListener('submit', async (event) => {
                event.preventDefault();
                if (!recBtn) return;

                recBtn.disabled = true;
                if (recBtnLabel) recBtnLabel.textContent = 'Menyusun...';
                if (recLoading) recLoading.style.display = 'flex';
                if (recFeedback) recFeedback.style.display = 'none';

                try {
                    const res = await fetch(recForm.action, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                        },
                    });
                    const json = await res.json().catch(() => null);

                    if (res.ok && json?.data) {
                        renderPersonalRecommendation(json.data);
                        if (recFeedback) {
                            recFeedback.className = 'dash-alert dash-alert--success';
                            recFeedback.textContent = json.message || 'Rekomendasi personal berhasil diperbarui.';
                            recFeedback.style.display = 'flex';
                        }
                    } else {
                        if (recFeedback) {
                            recFeedback.className = 'dash-alert dash-alert--error';
                            recFeedback.textContent = json?.message || 'Gagal memperbarui rekomendasi. Silakan coba lagi.';
                            recFeedback.style.display = 'flex';
                        }
                    }
                } catch (_) {
                    if (recFeedback) {
                        recFeedback.className = 'dash-alert dash-alert--error';
                        recFeedback.textContent = 'Koneksi terganggu saat menyusun rekomendasi. Silakan coba beberapa saat lagi.';
                        recFeedback.style.display = 'flex';
                    }
                } finally {
                    recBtn.disabled = false;
                    if (recLoading) recLoading.style.display = 'none';
                    if (recBtnLabel && recBtnLabel.textContent === 'Menyusun...') {
                        recBtnLabel.textContent = 'Perbarui Rekomendasi';
                    }
                }
            });
        })();
    </script>
@endpush
