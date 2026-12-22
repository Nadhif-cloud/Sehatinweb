@extends('layouts.dashboard')

@section('title', 'Kalkulator BMI')

@php
    $bmiVal = $latest ? (float) $latest->bmi_value : 22.5;
    $bmiCat = $latest ? $latest->category : 'Berat Badan Ideal';
    $markerPct = max(4, min(96, (($bmiVal - 14) / 22) * 100));

    $advice = match ($bmiCat) {
        'Berat Badan Kurang' => 'Asupan energi Anda perlu ditingkatkan secara bertahap dengan sumber protein berkualitas, karbohidrat kompleks, serta latihan beban ringan.',
        'Berat Badan Ideal' => 'Kondisi tubuh Anda berada di rentang ideal! Pertahankan ritme olahraga rutin 3–5 kali seminggu dan pola makan seimbang.',
        'Berat Badan Berlebih' => 'Mulai defisit kalori ringan 250–350 kkal/hari dipadukan dengan sesi kardio HIIT atau jalan cepat 30 menit setiap hari.',
        default => 'Fokus pada kebiasaan makan tinggi serat & protein, perbanyak aktivitas fisik rendah benturan, dan konsultasikan target bertahap dengan tenaga kesehatan.',
    };
@endphp

@section('content')
    <div class="dash-page-header reveal-up">
        <div>
            <span class="dash-eyebrow">ANALISIS KOMPOSISI TUBUH</span>
            <h1 class="dash-title">Kalkulator <em>Indeks Massa Tubuh</em></h1>
            <p class="dash-subtitle">Ketahui kategori berat badan ideal Anda secara instan dan pantau perubahan progres melalui riwayat perhitungan tersimpan.</p>
        </div>
        <a class="btn-glass btn-glass--ghost" href="{{ route('dashboard.calorie') }}">Lanjut ke Kalori Harian &rarr;</a>
    </div>

    @if (session('success'))
        <div class="dash-alert dash-alert--success reveal-up" role="status">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <div class="calc-layout">
        <!-- Input Form -->
        <section class="glass-card calc-panel reveal-up">
            <h2 style="margin: 0 0 6px; font-size: 1.15rem; font-weight: 800;">Masukkan Data Tubuh Anda</h2>
            <p style="margin: 0 0 22px; font-size: 0.86rem; color: var(--ink-soft);">Hasil akan diperbarui secara langsung dan tersimpan ke akun Sehatin Anda.</p>

            <form method="POST" action="{{ route('dashboard.bmi.store') }}" class="field-stack" id="bmi-form">
                @csrf
                <div class="field-grid-2">
                    <div>
                        <label class="field-label" for="weight">Berat Badan (kg)</label>
                        <input
                            id="weight"
                            name="weight"
                            type="number"
                            step="0.1"
                            min="20"
                            max="300"
                            class="field-input"
                            value="{{ old('weight', $latest->weight ?? 65) }}"
                            placeholder="Contoh: 65"
                            required
                        >
                        @error('weight')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="field-label" for="height">Tinggi Badan (cm)</label>
                        <input
                            id="height"
                            name="height"
                            type="number"
                            step="0.1"
                            min="80"
                            max="250"
                            class="field-input"
                            value="{{ old('height', $latest->height ?? 170) }}"
                            placeholder="Contoh: 170"
                            required
                        >
                        @error('height')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div style="padding: 14px 16px; border-radius: 16px; background: rgba(0, 119, 137, 0.06); border: 1px solid rgba(0, 119, 137, 0.1); font-size: 0.82rem; color: var(--ink-soft);">
                    <strong>Rentang Berat Ideal untuk tinggi <span id="ideal-height-label">{{ $latest->height ?? 170 }}</span> cm:</strong>
                    <span id="ideal-range-label" style="color: var(--petrol-deep); font-weight: 800;">
                        @php
                            $hM = ((float) ($latest->height ?? 170)) / 100;
                            $minIdeal = round(18.5 * $hM * $hM, 1);
                            $maxIdeal = round(24.9 * $hM * $hM, 1);
                        @endphp
                        {{ $minIdeal }} – {{ $maxIdeal }} kg
                    </span>
                </div>

                <button type="submit" class="btn-glass btn-glass--primary" style="width: 100%; padding: 14px 20px;">
                    Hitung &amp; Simpan ke Riwayat
                </button>
            </form>
        </section>

        <!-- Result Spectrum Card -->
        <section class="glass-card glass-card--dark bmi-result-hero reveal-up" style="animation-delay: 0.08s;">
            <div>
                <span class="dash-eyebrow dash-eyebrow--light">HASIL ANALISIS BMI</span>
                <div class="bmi-score-row" style="margin-top: 6px;">
                    <div>
                        <div class="bmi-big-number" id="live-bmi-score">{{ number_format($bmiVal, 1) }}</div>
                        <div style="font-size: 0.82rem; color: rgba(207, 250, 254, 0.82); margin-top: 4px;">Indeks Massa Tubuh (kg/m&sup2;)</div>
                    </div>
                    <span class="pill" id="live-bmi-badge" style="background: rgba(94, 234, 212, 0.22); color: #ffffff; border: 1px solid rgba(255,255,255,0.28); padding: 8px 14px; font-size: 0.84rem;">
                        {{ $bmiCat }}
                    </span>
                </div>
            </div>

            <div class="bmi-spectrum">
                <div class="bmi-spectrum-track">
                    <div class="bmi-spectrum-marker" id="live-bmi-marker" style="left: {{ $markerPct }}%;"></div>
                </div>
                <div class="bmi-spectrum-labels">
                    <span>&lt;18.5 Kurang</span>
                    <span>18.5–24.9 Ideal</span>
                    <span>25–29.9 Berlebih</span>
                    <span>&ge;30 Obesitas</span>
                </div>
            </div>

            <div class="bmi-advice-box" id="live-bmi-advice">
                {{ $advice }}
            </div>
        </section>
    </div>

    <!-- Grafik Tren Progres BMI (SVG Smooth Area Curve) -->
    @if ($bmiTrend->count() >= 2)
        @php
            $svgW = 760;
            $svgH = 220;
            $padL = 44;
            $padR = 26;
            $padT = 22;
            $padB = 34;
            $plotW = $svgW - $padL - $padR;
            $plotH = $svgH - $padT - $padB;

            $vals = $bmiTrend->pluck('bmi_value')->map(fn ($v) => (float) $v);
            $minY = max(12.0, floor(min(17.5, $vals->min() - 1.5)));
            $maxY = min(40.0, ceil(max(26.0, $vals->max() + 1.5)));
            $spanY = max(4.0, $maxY - $minY);

            $yFor = fn (float $val) => round($padT + $plotH - (($val - $minY) / $spanY) * $plotH, 1);
            $idealTop = $yFor(min($maxY, 24.9));
            $idealBottom = $yFor(max($minY, 18.5));
            $idealHeight = max(2, $idealBottom - $idealTop);

            $points = [];
            $count = $bmiTrend->count();
            foreach ($bmiTrend as $i => $row) {
                $x = round($padL + ($count > 1 ? ($i / ($count - 1)) * $plotW : $plotW / 2), 1);
                $y = $yFor((float) $row->bmi_value);
                $points[] = [
                    'x' => $x,
                    'y' => $y,
                    'bmi' => number_format($row->bmi_value, 1),
                    'weight' => $row->weight,
                    'date' => $row->created_at->format('d M'),
                    'category' => $row->category,
                ];
            }

            // Bangun kurva Bezier halus
            $lineD = "M {$points[0]['x']} {$points[0]['y']}";
            for ($i = 0; $i < count($points) - 1; $i++) {
                $p0 = $points[$i];
                $p1 = $points[$i + 1];
                $cx = round(($p0['x'] + $p1['x']) / 2, 1);
                $lineD .= " C {$cx} {$p0['y']}, {$cx} {$p1['y']}, {$p1['x']} {$p1['y']}";
            }
            $lastPt = $points[count($points) - 1];
            $baseY = $padT + $plotH;
            $areaD = "{$lineD} L {$lastPt['x']} {$baseY} L {$points[0]['x']} {$baseY} Z";

            $deltaBmi = round((float) $bmiTrend->last()->bmi_value - (float) $bmiTrend->first()->bmi_value, 1);
        @endphp
        <section class="glass-card bmi-chart-card reveal-up" style="animation-delay: 0.11s;">
            <div class="section-head">
                <div>
                    <h2>Grafik Tren Progres BMI</h2>
                    <p style="margin: 4px 0 0; font-size: 0.83rem; color: var(--ink-soft);">
                        Area hijau lembut menandakan zona BMI Ideal (18.5 – 24.9). Arahkan kursor pada titik untuk melihat detail.
                    </p>
                </div>
                <span class="pill {{ $deltaBmi <= 0 ? 'pill--emerald' : 'pill--amber' }}">
                    {{ $deltaBmi > 0 ? '+' : '' }}{{ number_format($deltaBmi, 1) }} poin dari catatan awal
                </span>
            </div>

            <div class="bmi-chart-wrap" id="bmi-chart-wrap">
                <div class="bmi-chart-tooltip" id="bmi-chart-tooltip"></div>
                <svg class="bmi-chart-svg" viewBox="0 0 {{ $svgW }} {{ $svgH }}" role="img" aria-label="Grafik tren perkembangan BMI">
                    <defs>
                        <linearGradient id="bmiAreaGrad" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#14b8c4" stop-opacity="0.34"/>
                            <stop offset="100%" stop-color="#14b8c4" stop-opacity="0.02"/>
                        </linearGradient>
                    </defs>

                    <!-- Zona BMI Ideal (18.5 - 24.9) -->
                    <rect x="{{ $padL }}" y="{{ $idealTop }}" width="{{ $plotW }}" height="{{ $idealHeight }}" rx="8" fill="rgba(16, 185, 129, 0.11)"/>
                    <text x="{{ $svgW - $padR - 6 }}" y="{{ $idealTop + 14 }}" text-anchor="end" font-size="10.5" font-weight="700" fill="#047857">Zona Ideal (18.5–24.9)</text>

                    <!-- Garis grid horizontal -->
                    @foreach ([$minY, round(($minY + $maxY) / 2, 1), $maxY] as $tick)
                        @php $ty = $yFor((float) $tick); @endphp
                        <line x1="{{ $padL }}" y1="{{ $ty }}" x2="{{ $svgW - $padR }}" y2="{{ $ty }}" stroke="rgba(0, 119, 137, 0.12)" stroke-dasharray="4 4"/>
                        <text x="{{ $padL - 8 }}" y="{{ $ty + 4 }}" text-anchor="end" font-size="11" font-weight="700" fill="#647f87">{{ $tick }}</text>
                    @endforeach

                    <!-- Kurva area & garis utama -->
                    <path d="{{ $areaD }}" fill="url(#bmiAreaGrad)"/>
                    <path d="{{ $lineD }}" fill="none" stroke="#007789" stroke-width="3.2" stroke-linecap="round"/>

                    <!-- Titik data interaktif -->
                    @foreach ($points as $pt)
                        <circle
                            class="bmi-chart-dot"
                            cx="{{ $pt['x'] }}"
                            cy="{{ $pt['y'] }}"
                            r="6"
                            fill="#ffffff"
                            stroke="#007789"
                            stroke-width="3"
                            data-label="BMI {{ $pt['bmi'] }} ({{ $pt['weight'] }} kg) · {{ $pt['date'] }}"
                        />
                        <text x="{{ $pt['x'] }}" y="{{ $svgH - 10 }}" text-anchor="middle" font-size="11" font-weight="700" fill="#4f6378">{{ $pt['date'] }}</text>
                    @endforeach
                </svg>
            </div>
        </section>
    @endif

    <!-- Riwayat Perhitungan BMI -->
    <section class="glass-card history-card reveal-up" style="animation-delay: 0.14s;">
        <div class="section-head">
            <h2>Riwayat Perhitungan BMI</h2>
            <span class="pill pill--teal">{{ $histories->count() }} catatan terakhir</span>
        </div>

        @if ($histories->isEmpty())
            <div class="dash-empty" style="padding: 28px 16px;">
                <h3>Belum ada riwayat BMI tersimpan</h3>
                <p>Isi berat dan tinggi badan di atas lalu tekan simpan untuk mulai merekam perkembangan tubuh Anda.</p>
            </div>
        @else
            <div class="history-list">
                @foreach ($histories as $item)
                    @php
                        $badgeClass = match ($item->category) {
                            'Berat Badan Kurang' => 'pill--sky',
                            'Berat Badan Ideal' => 'pill--emerald',
                            'Berat Badan Berlebih' => 'pill--amber',
                            default => 'pill--rose',
                        };
                    @endphp
                    <div class="history-row">
                        <div class="history-row-main">
                            <span class="history-score">{{ number_format($item->bmi_value, 1) }}</span>
                            <span class="pill {{ $badgeClass }}">{{ $item->category }}</span>
                            <span style="font-size: 0.86rem; font-weight: 600; color: var(--ink-soft);">
                                {{ $item->weight }} kg &middot; {{ $item->height }} cm
                            </span>
                        </div>
                        <div style="display: flex; align-items: center; gap: 12px;">
                            <span style="font-size: 0.78rem; color: var(--ink-muted); font-weight: 600;">
                                {{ $item->created_at->format('d M Y, H:i') }}
                            </span>
                            <form method="POST" action="{{ route('dashboard.bmi.destroy', $item) }}" style="margin: 0;" onsubmit="this.querySelector('button').disabled=true">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-glass btn-glass--danger btn-glass--sm">Hapus</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
@endsection

@push('scripts')
    <script>
        (function () {
            const weightInput = document.getElementById('weight');
            const heightInput = document.getElementById('height');
            const scoreEl = document.getElementById('live-bmi-score');
            const badgeEl = document.getElementById('live-bmi-badge');
            const markerEl = document.getElementById('live-bmi-marker');
            const adviceEl = document.getElementById('live-bmi-advice');
            const idealH = document.getElementById('ideal-height-label');
            const idealRange = document.getElementById('ideal-range-label');

            const updatePreview = () => {
                const w = parseFloat(weightInput.value);
                const h = parseFloat(heightInput.value);
                if (!w || !h || h < 80) return;

                const hm = h / 100;
                const bmi = w / (hm * hm);
                const bmiFixed = bmi.toFixed(1);

                let cat = 'Obesitas';
                let advice = 'Fokus pada kebiasaan makan tinggi serat & protein, perbanyak aktivitas fisik rendah benturan, dan konsultasikan target bertahap dengan tenaga kesehatan.';
                if (bmi < 18.5) {
                    cat = 'Berat Badan Kurang';
                    advice = 'Asupan energi Anda perlu ditingkatkan secara bertahap dengan sumber protein berkualitas, karbohidrat kompleks, serta latihan beban ringan.';
                } else if (bmi < 25) {
                    cat = 'Berat Badan Ideal';
                    advice = 'Kondisi tubuh Anda berada di rentang ideal! Pertahankan ritme olahraga rutin 3–5 kali seminggu dan pola makan seimbang.';
                } else if (bmi < 30) {
                    cat = 'Berat Badan Berlebih';
                    advice = 'Mulai defisit kalori ringan 250–350 kkal/hari dipadukan dengan sesi kardio HIIT atau jalan cepat 30 menit setiap hari.';
                }

                const pct = Math.max(4, Math.min(96, ((bmi - 14) / 22) * 100));
                scoreEl.textContent = bmiFixed;
                badgeEl.textContent = cat;
                markerEl.style.left = `${pct}%`;
                adviceEl.textContent = advice;
                idealH.textContent = h.toFixed(0);
                idealRange.textContent = `${(18.5 * hm * hm).toFixed(1)} – ${(24.9 * hm * hm).toFixed(1)} kg`;
            };

            weightInput?.addEventListener('input', updatePreview);
            heightInput?.addEventListener('input', updatePreview);

            // Interactive hover tooltip pada grafik tren BMI
            const chartWrap = document.getElementById('bmi-chart-wrap');
            const tooltip = document.getElementById('bmi-chart-tooltip');
            if (chartWrap && tooltip) {
                chartWrap.querySelectorAll('.bmi-chart-dot').forEach((dot) => {
                    dot.addEventListener('mouseenter', (e) => {
                        const rect = chartWrap.getBoundingClientRect();
                        const dotRect = e.target.getBoundingClientRect();
                        tooltip.textContent = dot.dataset.label || '';
                        tooltip.style.left = `${dotRect.left - rect.left + dotRect.width / 2}px`;
                        tooltip.style.top = `${dotRect.top - rect.top}px`;
                        tooltip.style.opacity = '1';
                    });
                    dot.addEventListener('mouseleave', () => {
                        tooltip.style.opacity = '0';
                    });
                });
            }
        })();
    </script>
@endpush
