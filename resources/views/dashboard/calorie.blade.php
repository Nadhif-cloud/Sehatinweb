@extends('layouts.dashboard')

@section('title', 'Kalkulator Kalori Harian')

@php
    $bmrVal = $latest ? (int) $latest->bmr : 1608;
    $tdeeVal = $latest ? (int) $latest->tdee : 2492;
    $cutVal = max(1200, $tdeeVal - 350);
    $bulkVal = $tdeeVal + 300;
    $selectedGender = old('gender', $latest->gender ?? 'male');
    $selectedActivity = (string) old('activity_level', $latest ? (string) $latest->activity_level : '1.55');
@endphp

@section('content')
    <div class="dash-page-header reveal-up">
        <div>
            <span class="dash-eyebrow">ESTIMASI ENERGI · MIFFLIN-ST JEOR</span>
            <h1 class="dash-title">Kalkulator <em>Kalori Harian</em></h1>
            <p class="dash-subtitle">Hitung kebutuhan kalori basal (BMR) dan total energi harian (TDEE) agar pola makan Anda selaras dengan target berat badan.</p>
        </div>
        <a class="btn-glass btn-glass--ghost" href="{{ route('dashboard.recipes') }}">Cari Resep Sesuai Kalori &rarr;</a>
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
        <!-- Form Kalkulator Kalori -->
        <section class="glass-card calc-panel reveal-up">
            <h2 style="margin: 0 0 6px; font-size: 1.15rem; font-weight: 800;">Profil Aktivitas &amp; Fisik</h2>
            <p style="margin: 0 0 20px; font-size: 0.86rem; color: var(--ink-soft);">Lengkapi detail di bawah ini untuk menghitung target kalori harian Anda.</p>

            <form method="POST" action="{{ route('dashboard.calorie.store') }}" class="field-stack">
                @csrf

                <div>
                    <span class="field-label">Jenis Kelamin</span>
                    <div class="gender-toggle">
                        <div class="gender-option">
                            <input type="radio" id="gender-male" name="gender" value="male" {{ $selectedGender === 'male' ? 'checked' : '' }}>
                            <label for="gender-male">Pria</label>
                        </div>
                        <div class="gender-option">
                            <input type="radio" id="gender-female" name="gender" value="female" {{ $selectedGender === 'female' ? 'checked' : '' }}>
                            <label for="gender-female">Wanita</label>
                        </div>
                    </div>
                </div>

                <div class="field-grid-2">
                    <div>
                        <label class="field-label" for="age">Usia (tahun)</label>
                        <input id="age" name="age" type="number" min="10" max="120" class="field-input" value="{{ old('age', $latest->age ?? 22) }}" required>
                        @error('age')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="field-label" for="weight_kg">Berat Badan (kg)</label>
                        <input id="weight_kg" name="weight_kg" type="number" step="0.1" min="20" max="300" class="field-input" value="{{ old('weight_kg', $latest->weight_kg ?? 65) }}" required>
                        @error('weight_kg')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="field-grid-2">
                    <div>
                        <label class="field-label" for="height_cm">Tinggi Badan (cm)</label>
                        <input id="height_cm" name="height_cm" type="number" step="0.1" min="80" max="250" class="field-input" value="{{ old('height_cm', $latest->height_cm ?? 170) }}" required>
                        @error('height_cm')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="field-label" for="activity_level">Tingkat Aktivitas</label>
                        <select id="activity_level" name="activity_level" class="field-select" required>
                            @foreach ($activityLevels as $multiplier => $meta)
                                <option value="{{ $multiplier }}" {{ (float) $selectedActivity === (float) $multiplier ? 'selected' : '' }}>
                                    {{ $meta['label'] }}
                                </option>
                            @endforeach
                        </select>
                        @error('activity_level')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                </div>

                <button type="submit" class="btn-glass btn-glass--primary" style="width: 100%; padding: 14px 20px;">
                    Hitung &amp; Simpan Kebutuhan Kalori
                </button>
            </form>
        </section>

        <!-- Result Spotlight Card -->
        <section class="glass-card glass-card--dark bmi-result-hero reveal-up" style="animation-delay: 0.08s;">
            <div>
                <span class="dash-eyebrow dash-eyebrow--light">ESTIMASI KEBUTUHAN HARIAN (TDEE)</span>
                <div class="bmi-score-row" style="margin-top: 8px;">
                    <div>
                        <div class="bmi-big-number" id="live-tdee">{{ number_format($tdeeVal, 0, ',', '.') }}</div>
                        <div style="font-size: 0.84rem; color: rgba(207, 250, 254, 0.85); margin-top: 4px;">kkal / hari untuk mempertahankan berat badan</div>
                    </div>
                </div>
            </div>

            <div style="padding: 14px 16px; border-radius: 16px; background: rgba(255, 255, 255, 0.12); border: 1px solid rgba(255, 255, 255, 0.18); display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <div style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.08em; color: rgba(186, 244, 240, 0.85); font-weight: 700;">Metabolisme Basal (BMR)</div>
                    <div style="font-size: 0.82rem; color: rgba(236, 252, 250, 0.8); margin-top: 2px;">Energi minimum saat tubuh beristirahat</div>
                </div>
                <strong id="live-bmr" style="font-size: 1.35rem; font-weight: 800; color: #7fece1;">{{ number_format($bmrVal, 0, ',', '.') }} kkal</strong>
            </div>

            <div class="calorie-goals-grid">
                <div class="calorie-goal-tile">
                    <span>Defisit Lemak</span>
                    <strong id="live-cut">{{ number_format($cutVal, 0, ',', '.') }}</strong>
                    <span>kkal / hari</span>
                </div>
                <div class="calorie-goal-tile" style="background: rgba(94, 234, 212, 0.2); border-color: rgba(94, 234, 212, 0.4);">
                    <span>Jaga Berat</span>
                    <strong id="live-maintain">{{ number_format($tdeeVal, 0, ',', '.') }}</strong>
                    <span>kkal / hari</span>
                </div>
                <div class="calorie-goal-tile">
                    <span>Surplus Otot</span>
                    <strong id="live-bulk">{{ number_format($bulkVal, 0, ',', '.') }}</strong>
                    <span>kkal / hari</span>
                </div>
            </div>
        </section>
    </div>

    <!-- Riwayat Perhitungan Kalori -->
    <section class="glass-card history-card reveal-up" style="animation-delay: 0.14s;">
        <div class="section-head">
            <h2>Riwayat Perhitungan Kalori</h2>
            <span class="pill pill--amber">{{ $histories->count() }} catatan terakhir</span>
        </div>

        @if ($histories->isEmpty())
            <div class="dash-empty" style="padding: 28px 16px;">
                <h3>Belum ada riwayat kalori tersimpan</h3>
                <p>Hitung kebutuhan kalori harian Anda pada form di atas untuk menyimpannya secara otomatis.</p>
            </div>
        @else
            <div class="history-list">
                @foreach ($histories as $item)
                    <div class="history-row">
                        <div class="history-row-main">
                            <span class="history-score" style="min-width: 112px;">{{ number_format($item->tdee, 0, ',', '.') }} kkal</span>
                            <span class="pill pill--teal">BMR {{ number_format($item->bmr, 0, ',', '.') }}</span>
                            <span style="font-size: 0.85rem; font-weight: 600; color: var(--ink-soft);">
                                {{ $item->gender === 'male' ? 'Pria' : 'Wanita' }}, {{ $item->age }} th &middot; {{ $item->weight_kg }} kg &middot; {{ $item->height_cm }} cm
                            </span>
                        </div>
                        <div style="display: flex; align-items: center; gap: 12px;">
                            <span style="font-size: 0.78rem; color: var(--ink-muted); font-weight: 600;">
                                {{ $item->created_at->format('d M Y, H:i') }}
                            </span>
                            <form method="POST" action="{{ route('dashboard.calorie.destroy', $item) }}" style="margin: 0;" onsubmit="this.querySelector('button').disabled=true">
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
            const fmt = (n) => new Intl.NumberFormat('id-ID').format(Math.round(n));
            const ageEl = document.getElementById('age');
            const weightEl = document.getElementById('weight_kg');
            const heightEl = document.getElementById('height_cm');
            const actEl = document.getElementById('activity_level');
            const genders = document.querySelectorAll('input[name="gender"]');

            const updateCalc = () => {
                const age = parseFloat(ageEl.value);
                const weight = parseFloat(weightEl.value);
                const height = parseFloat(heightEl.value);
                const act = parseFloat(actEl.value);
                const gender = document.querySelector('input[name="gender"]:checked')?.value || 'male';
                if (!age || !weight || !height || !act) return;

                const bmrRaw = gender === 'male'
                    ? (10 * weight) + (6.25 * height) - (5 * age) + 5
                    : (10 * weight) + (6.25 * height) - (5 * age) - 161;

                const bmr = Math.max(800, Math.round(bmrRaw));
                const tdee = Math.round(bmr * act);

                document.getElementById('live-tdee').textContent = fmt(tdee);
                document.getElementById('live-bmr').textContent = `${fmt(bmr)} kkal`;
                document.getElementById('live-cut').textContent = fmt(Math.max(1200, tdee - 350));
                document.getElementById('live-maintain').textContent = fmt(tdee);
                document.getElementById('live-bulk').textContent = fmt(tdee + 300);
            };

            [ageEl, weightEl, heightEl, actEl].forEach((el) => el?.addEventListener('input', updateCalc));
            genders.forEach((r) => r.addEventListener('change', updateCalc));
        })();
    </script>
@endpush
