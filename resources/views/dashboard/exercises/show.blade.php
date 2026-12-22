@extends('layouts.dashboard')

@section('title', $exercise->name)

@php
    $stepsList = $exercise->steps ?? [];
    $fullSeconds = max(60, $exercise->duration_minutes * 60);
@endphp

@section('content')
    <div style="margin-bottom: 18px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
        <a class="btn-glass btn-glass--ghost btn-glass--sm" href="{{ route('dashboard.exercises', ['day' => $exercise->day_of_week]) }}">
            &larr; Kembali ke Jadwal {{ $dayName }}
        </a>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <span class="pill pill--amber" id="header-streak-pill">Streak: {{ $streakDays }} Hari</span>
            <span class="pill pill--emerald" id="header-done-pill">Selesai: {{ $completedCount }}x</span>
        </div>
    </div>

    <section class="glass-card detail-hero-card reveal-up">
        <div class="detail-hero-grid">
            <div class="detail-hero-media">
                <img src="{{ asset($exercise->image_url) }}" alt="{{ $exercise->name }}">
            </div>

            <div class="detail-hero-content">
                <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                    <span class="pill pill--teal">{{ $dayName }} · {{ $exercise->plan_name }}</span>
                    <span class="pill pill--amber">{{ $exercise->difficulty }}</span>
                    <span class="pill pill--sky">{{ $exercise->category }}</span>
                </div>

                <h1 class="dash-title" style="font-size: clamp(1.55rem, 2.4vw, 2.1rem);">{{ $exercise->name }}</h1>
                <p style="margin: 0; font-size: 0.94rem; line-height: 1.6; color: var(--ink-soft);">{{ $exercise->description }}</p>

                <div class="detail-metrics-grid">
                    <div class="detail-metric-box">
                        <span>Durasi</span>
                        <strong>{{ $exercise->duration_minutes }} mnt</strong>
                    </div>
                    <div class="detail-metric-box">
                        <span>Set</span>
                        <strong>{{ $exercise->sets ?? '-' }}</strong>
                    </div>
                    <div class="detail-metric-box">
                        <span>Target</span>
                        <strong>{{ $exercise->reps ?? '-' }}</strong>
                    </div>
                    <div class="detail-metric-box">
                        <span>Kalori</span>
                        <strong>~{{ $exercise->calories_burned }} kkal</strong>
                    </div>
                </div>

                <div style="display: flex; flex-wrap: wrap; gap: 12px; margin-top: 6px;">
                    <button
                        type="button"
                        class="btn-glass {{ $isFavorite ? 'btn-glass--amber' : 'btn-glass--primary' }}"
                        data-favorite-toggle
                        data-favorite-type="exercise"
                        data-favorite-id="{{ $exercise->id }}"
                        aria-pressed="{{ $isFavorite ? 'true' : 'false' }}"
                    >
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="{{ $isFavorite ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>
                        </svg>
                        <span data-favorite-label>{{ $isFavorite ? 'Tersimpan di Favorit' : 'Simpan ke Favorit' }}</span>
                    </button>
                    <a class="btn-glass btn-glass--ghost" href="#live-timer-studio">Buka Live Timer &darr;</a>
                </div>
            </div>
        </div>
    </section>

    <!-- LIVE INTERACTIVE WORKOUT TIMER STUDIO -->
    <section id="live-timer-studio" class="glass-card glass-card--dark timer-studio reveal-up" style="animation-delay: 0.05s;">
        <div class="timer-studio-grid">
            <div class="timer-ring-box">
                <svg class="timer-ring-svg" viewBox="0 0 210 210" aria-hidden="true">
                    <circle cx="105" cy="105" r="90" fill="none" stroke="rgba(255,255,255,0.14)" stroke-width="12"/>
                    <circle
                        id="timer-ring-progress"
                        cx="105"
                        cy="105"
                        r="90"
                        fill="none"
                        stroke="url(#timerGrad)"
                        stroke-width="12"
                        stroke-linecap="round"
                        stroke-dasharray="565.48"
                        stroke-dashoffset="0"
                    />
                    <defs>
                        <linearGradient id="timerGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" stop-color="#5eead4"/>
                            <stop offset="100%" stop-color="#ffbf20"/>
                        </linearGradient>
                    </defs>
                </svg>
                <div class="timer-ring-center">
                    <div class="timer-clock" id="timer-clock-display">00:30</div>
                    <div class="timer-status-text" id="timer-status-label">Siap Mulai</div>
                </div>
            </div>

            <div>
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
                    <div>
                        <span class="dash-eyebrow dash-eyebrow--light" style="margin-bottom: 6px;">LIVE WORKOUT TIMER STUDIO</span>
                        <h2 style="margin: 0; font-size: 1.35rem; font-weight: 800; color: #ffffff;">Panduan Sesi Interaktif</h2>
                    </div>

                    <div class="timer-mode-switch" role="group" aria-label="Pilih durasi timer">
                        <button type="button" class="timer-mode-btn is-active" data-timer-mode="demo">Demo Cepat (30 dtk)</button>
                        <button type="button" class="timer-mode-btn" data-timer-mode="full">Penuh ({{ $exercise->duration_minutes }} mnt)</button>
                    </div>
                </div>

                <div class="timer-active-step">
                    <div style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #7fece1;">
                        Langkah Aktif <span id="timer-step-counter">1</span> / {{ max(1, count($stepsList)) }}
                    </div>
                    <div id="timer-step-text" style="font-size: 0.95rem; font-weight: 600; color: #ffffff; margin-top: 5px; line-height: 1.5;">
                        {{ $stepsList[0] ?? 'Ikuti ritme gerakan secara terkontrol sambil menjaga pernapasan tetap teratur.' }}
                    </div>
                </div>

                <div style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center;">
                    <button type="button" class="btn-glass btn-glass--amber" id="timer-start-btn">&#9654; Mulai Sesi</button>
                    <button type="button" class="btn-glass btn-glass--translucent" id="timer-next-step-btn">Langkah Berikutnya &rarr;</button>
                    <button type="button" class="btn-glass btn-glass--translucent" id="timer-reset-btn">Ulangi</button>
                    <button type="button" class="btn-glass btn-glass--white btn-glass--sm" id="timer-complete-btn" style="margin-left: auto;">
                        &#10003; Selesaikan &amp; Catat
                    </button>
                </div>

                <div class="celebration-banner {{ $completedToday ? 'is-visible' : '' }}" id="timer-celebration" role="status">
                    <span id="timer-celebration-text">
                        {{ $completedToday ? 'Sesi latihan ini sudah tercatat selesai hari ini! Pertahankan konsistensi Anda.' : '' }}
                    </span>
                    <a class="btn-glass btn-glass--white btn-glass--sm" href="{{ route('welcome') }}">Lihat di Beranda &rarr;</a>
                </div>
            </div>
        </div>
    </section>

    <section class="glass-card section-card reveal-up" style="animation-delay: 0.08s;">
        <div class="section-head">
            <h2>Panduan Tahapan Pelaksanaan</h2>
            <span class="pill pill--emerald">{{ count($stepsList) }} langkah terstruktur</span>
        </div>

        <ol class="step-list" id="exercise-step-list">
            @foreach ($stepsList as $index => $step)
                <li data-step-index="{{ $index }}" class="{{ $index === 0 ? 'is-current-step' : '' }}">
                    <span class="step-num">{{ $index + 1 }}</span>
                    <span>{{ $step }}</span>
                </li>
            @endforeach
        </ol>
    </section>
@endsection

@push('scripts')
    <script>
        (function () {
            const steps = @json($stepsList);
            const fullDurationSec = @json($fullSeconds);
            const exerciseMinutes = @json($exercise->duration_minutes);
            const completeUrl = @json(route('dashboard.exercises.complete', $exercise));
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            const circumference = 2 * Math.PI * 90;
            const ringEl = document.getElementById('timer-ring-progress');
            const clockEl = document.getElementById('timer-clock-display');
            const statusEl = document.getElementById('timer-status-label');
            const stepCounterEl = document.getElementById('timer-step-counter');
            const stepTextEl = document.getElementById('timer-step-text');
            const startBtn = document.getElementById('timer-start-btn');
            const nextStepBtn = document.getElementById('timer-next-step-btn');
            const resetBtn = document.getElementById('timer-reset-btn');
            const completeBtn = document.getElementById('timer-complete-btn');
            const celebrationEl = document.getElementById('timer-celebration');
            const celebrationTextEl = document.getElementById('timer-celebration-text');
            const streakPill = document.getElementById('header-streak-pill');
            const donePill = document.getElementById('header-done-pill');
            const stepItems = document.querySelectorAll('#exercise-step-list li');
            const modeBtns = document.querySelectorAll('[data-timer-mode]');

            let totalSec = 30;
            let remainingSec = 30;
            let currentStep = 0;
            let intervalId = null;
            let audioCtx = null;

            const playChime = (freq = 660, duration = 0.22) => {
                try {
                    const Ctx = window.AudioContext || window.webkitAudioContext;
                    if (!Ctx) return;
                    if (!audioCtx) audioCtx = new Ctx();
                    const osc = audioCtx.createOscillator();
                    const gain = audioCtx.createGain();
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(freq, audioCtx.currentTime);
                    gain.gain.setValueAtTime(0.09, audioCtx.currentTime);
                    gain.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + duration);
                    osc.connect(gain);
                    gain.connect(audioCtx.destination);
                    osc.start();
                    osc.stop(audioCtx.currentTime + duration);
                } catch (_) {}
            };

            const formatClock = (sec) => {
                const m = Math.floor(sec / 60).toString().padStart(2, '0');
                const s = Math.floor(sec % 60).toString().padStart(2, '0');
                return `${m}:${s}`;
            };

            const renderStep = () => {
                if (!steps.length) return;
                const clamped = Math.max(0, Math.min(steps.length - 1, currentStep));
                currentStep = clamped;
                if (stepCounterEl) stepCounterEl.textContent = String(clamped + 1);
                if (stepTextEl) stepTextEl.textContent = steps[clamped];
                stepItems.forEach((li, idx) => {
                    li.classList.toggle('is-current-step', idx === clamped);
                    li.classList.toggle('is-done-step', idx < clamped);
                });
            };

            const renderTimer = () => {
                if (clockEl) clockEl.textContent = formatClock(remainingSec);
                const elapsedRatio = totalSec > 0 ? (totalSec - remainingSec) / totalSec : 0;
                if (ringEl) {
                    ringEl.style.strokeDashoffset = String(circumference * (1 - elapsedRatio));
                }
                if (steps.length > 1 && intervalId) {
                    const autoStep = Math.min(steps.length - 1, Math.floor(elapsedRatio * steps.length));
                    if (autoStep !== currentStep) {
                        currentStep = autoStep;
                        renderStep();
                        playChime(740, 0.16);
                    }
                }
            };

            const stopInterval = () => {
                if (intervalId) {
                    clearInterval(intervalId);
                    intervalId = null;
                }
            };

            const logCompletion = async () => {
                stopInterval();
                if (completeBtn) completeBtn.disabled = true;
                if (startBtn) startBtn.textContent = '▶ Mulai Lagi';
                if (statusEl) statusEl.textContent = 'Sesi Selesai!';
                playChime(880, 0.25);
                setTimeout(() => playChime(1174, 0.35), 140);

                try {
                    const res = await fetch(completeUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                        },
                        body: JSON.stringify({ duration_minutes: exerciseMinutes }),
                    });
                    if (res.ok) {
                        const data = await res.json();
                        if (celebrationTextEl) celebrationTextEl.textContent = data.message;
                        celebrationEl?.classList.add('is-visible');
                        if (streakPill) streakPill.textContent = `Streak: ${data.streak_days} Hari`;
                        if (donePill) donePill.textContent = `Selesai: ${data.exercise_count}x`;
                    }
                } finally {
                    if (completeBtn) completeBtn.disabled = false;
                }
            };

            startBtn?.addEventListener('click', () => {
                if (intervalId) {
                    stopInterval();
                    startBtn.textContent = '▶ Lanjutkan';
                    if (statusEl) statusEl.textContent = 'Dijeda';
                    return;
                }
                if (remainingSec <= 0) {
                    remainingSec = totalSec;
                    currentStep = 0;
                    renderStep();
                }
                playChime(587, 0.15);
                startBtn.textContent = '❚❚ Jeda Sesi';
                if (statusEl) statusEl.textContent = 'Sedang Berlangsung';

                intervalId = setInterval(() => {
                    remainingSec = Math.max(0, remainingSec - 1);
                    renderTimer();
                    if (remainingSec === 0) {
                        logCompletion();
                    }
                }, 1000);
            });

            nextStepBtn?.addEventListener('click', () => {
                if (!steps.length) return;
                currentStep = (currentStep + 1) % steps.length;
                renderStep();
                playChime(700, 0.14);
            });

            resetBtn?.addEventListener('click', () => {
                stopInterval();
                remainingSec = totalSec;
                currentStep = 0;
                if (startBtn) startBtn.textContent = '▶ Mulai Sesi';
                if (statusEl) statusEl.textContent = 'Siap Mulai';
                renderStep();
                renderTimer();
            });

            completeBtn?.addEventListener('click', () => {
                remainingSec = 0;
                renderTimer();
                logCompletion();
            });

            modeBtns.forEach((btn) => {
                btn.addEventListener('click', () => {
                    stopInterval();
                    modeBtns.forEach((b) => b.classList.remove('is-active'));
                    btn.classList.add('is-active');
                    totalSec = btn.dataset.timerMode === 'full' ? fullDurationSec : 30;
                    remainingSec = totalSec;
                    currentStep = 0;
                    if (startBtn) startBtn.textContent = '▶ Mulai Sesi';
                    if (statusEl) statusEl.textContent = 'Siap Mulai';
                    renderStep();
                    renderTimer();
                });
            });

            renderStep();
            renderTimer();
        })();
    </script>
@endpush
