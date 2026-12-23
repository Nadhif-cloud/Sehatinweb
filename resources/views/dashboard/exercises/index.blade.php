@extends('layouts.dashboard')

@section('title', 'Program Latihan Mingguan')

@section('content')
    <div class="dash-page-header reveal-up">
        <div>
            <span class="dash-eyebrow">RUTINITAS KEBUGARAN 7 HARI</span>
            <h1 class="dash-title">Program <em>Latihan Mingguan</em></h1>
            <p class="dash-subtitle">Pilih hari untuk melihat fokus latihan, durasi, serta panduan gerakan terstruktur agar kebugaran tubuh terjaga sepanjang minggu.</p>
        </div>
        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
            @if ($hasPersonalProfile)
                <a
                    class="btn-glass {{ $filterByProfile ? 'btn-glass--primary' : 'btn-glass--ghost' }}"
                    href="{{ route('dashboard.exercises', array_filter(['day' => $selectedDay, 'sesuai_profil' => $filterByProfile ? null : 1])) }}"
                >
                    {{ $filterByProfile ? '✓ Filter Sesuai Profil Aktif' : 'Filter Sesuai Profil Saya' }}
                </a>
            @endif
            <a class="btn-glass btn-glass--ghost" href="{{ route('dashboard.favorites') }}">Lihat Latihan Favorit &rarr;</a>
        </div>
    </div>

    @if ($hasPersonalProfile && $profileSafetyNote)
        <div class="dash-alert dash-alert--success reveal-up" style="margin-bottom: 16px;" role="status">
            <span><strong>Personalisasi Profil Aktif:</strong> {{ $profileSafetyNote }}</span>
        </div>
    @endif

    <!-- 7-Day Glass Selector -->
    <nav class="day-selector reveal-up" aria-label="Pilih hari latihan">
        @foreach ($days as $dayNum => $dayInfo)
            @php $count = $allCounts[$dayNum] ?? 0; @endphp
            <a class="day-pill {{ $selectedDay === $dayNum ? 'is-active' : '' }}" href="{{ route('dashboard.exercises', array_filter(['day' => $dayNum, 'sesuai_profil' => $filterByProfile ? 1 : null])) }}">
                <span class="day-pill-name">{{ $dayInfo['name'] }}</span>
                <span class="day-pill-count">{{ $count > 0 ? "{$count} sesi" : 'Istirahat' }}</span>
            </a>
        @endforeach
    </nav>

    <!-- Daily Focus Summary Banner -->
    <section class="glass-card glass-card--dark plan-banner reveal-up" style="animation-delay: 0.06s;">
        <div style="max-width: 60ch;">
            <span class="dash-eyebrow dash-eyebrow--light">FOKUS {{ mb_strtoupper($days[$selectedDay]['name']) }}</span>
            <h2 style="margin: 4px 0 8px; font-size: clamp(1.35rem, 2.2vw, 1.8rem); font-weight: 800; color: #ffffff; letter-spacing: -0.025em;">
                {{ $planName }}
            </h2>
            <p style="margin: 0; font-size: 0.92rem; line-height: 1.55; color: rgba(224, 248, 246, 0.86);">
                {{ $planDescription }}
            </p>
        </div>

        <div class="plan-stats-row">
            <div class="plan-stat-box">
                <span>Total Sesi</span>
                <strong>{{ $exercises->count() }} Latihan</strong>
            </div>
            <div class="plan-stat-box">
                <span>Durasi</span>
                <strong>{{ $totalDuration }} Menit</strong>
            </div>
            <div class="plan-stat-box">
                <span>Est. Kalori</span>
                <strong>~{{ $totalCalories }} kkal</strong>
            </div>
        </div>
    </section>

    @if ($exercises->isEmpty())
        <section class="glass-card dash-empty reveal-up">
            <div class="qf-icon" style="margin: 0 auto 14px; width: 62px; height: 62px; border-radius: 20px;">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/>
                </svg>
            </div>
            <h3>Hari Istirahat &amp; Pemulihan Aktif</h3>
            <p>
                {{ $days[$selectedDay]['name'] }} dirancang khusus untuk pemulihan otot. Jaga hidrasi, lakukan peregangan ringan 10 menit, dan nikmati tidur berkualitas.
            </p>
            <a class="btn-glass btn-glass--primary" href="{{ route('dashboard.exercises', ['day' => 1]) }}">Lihat Jadwal Senin</a>
        </section>
    @else
        <div class="catalog-grid catalog-grid--2">
            @foreach ($exercises as $idx => $exercise)
                @php
                    $isFav = in_array($exercise->id, $favoriteExerciseIds, true);
                    $isSafeForProfile = in_array($exercise->id, $safeExerciseIds, true);
                @endphp
                <article class="glass-card glass-card--interactive media-card reveal-up" style="animation-delay: {{ 0.08 + ($idx * 0.05) }}s;">
                    <div class="media-card-cover">
                        <img src="{{ asset($exercise->image_url) }}" alt="{{ $exercise->name }}" loading="lazy" decoding="async">
                        <div class="media-card-overlay"></div>
                        <div class="media-card-badges">
                            <span class="pill pill--dark">{{ $exercise->category }}</span>
                            <span class="pill pill--amber" style="background: rgba(255, 191, 32, 0.92); color: #062029;">{{ $exercise->difficulty }}</span>
                            @if ($hasInjuryConstraint)
                                @if ($isSafeForProfile)
                                    <span class="pill pill--emerald" style="background: rgba(236, 253, 245, 0.95); color: #065f46;">&#10003; Aman untuk Profilmu</span>
                                @else
                                    <span class="pill pill--rose" style="background: rgba(255, 241, 242, 0.95); color: #9f1239;">&#9888; Hindari (Cedera)</span>
                                @endif
                            @endif
                        </div>
                        <button
                            type="button"
                            class="fav-heart-btn {{ $isFav ? 'is-favorited' : '' }}"
                            data-favorite-toggle
                            data-favorite-type="exercise"
                            data-favorite-id="{{ $exercise->id }}"
                            aria-label="Simpan {{ $exercise->name }} ke favorit"
                            aria-pressed="{{ $isFav ? 'true' : 'false' }}"
                        >
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>
                            </svg>
                        </button>
                    </div>

                    <div class="media-card-body">
                        <h3 class="media-card-title">{{ $exercise->name }}</h3>
                        <p class="media-card-desc">{{ $exercise->description }}</p>

                        <div class="media-card-metrics">
                            <span class="metric-chip">{{ $exercise->duration_minutes }} Menit</span>
                            @if ($exercise->sets)
                                <span class="metric-chip">{{ $exercise->sets }}</span>
                            @endif
                            @if ($exercise->reps)
                                <span class="metric-chip">{{ $exercise->reps }}</span>
                            @endif
                            <span class="metric-chip">~{{ $exercise->calories_burned }} kkal</span>
                        </div>

                        <div class="media-card-footer">
                            <span style="font-size: 0.78rem; font-weight: 700; color: var(--ink-muted);">Panduan Langkah Lengkap</span>
                            <a class="btn-glass btn-glass--primary btn-glass--sm" href="{{ route('dashboard.exercises.show', $exercise) }}">Mulai Sesi &rarr;</a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
@endsection
