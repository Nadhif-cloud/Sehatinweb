@extends('layouts.dashboard')

@section('title', 'Pengaturan Akun')

@section('content')
    <div class="dash-page-header reveal-up">
        <div>
            <span class="dash-eyebrow">PROFIL &amp; KEAMANAN</span>
            <h1 class="dash-title">Pengaturan <em>Akun Anda</em></h1>
            <p class="dash-subtitle">Kelola nama tampilan, perbarui kata sandi akun, dan pantau ringkasan data kesehatan yang tersimpan di Sehatin.</p>
        </div>
    </div>

    <!-- Account Overview Hero -->
    <section class="glass-card glass-card--dark plan-banner reveal-up">
        <div>
            <span class="dash-eyebrow dash-eyebrow--light">ANGGOTA TERVERIFIKASI SEHATIN</span>
            <h2 style="margin: 4px 0 6px; font-size: 1.65rem; font-weight: 800; color: #ffffff;">{{ $user->name }}</h2>
            <p style="margin: 0; font-size: 0.92rem; color: rgba(207, 250, 254, 0.85);">{{ $user->email }}</p>
        </div>

        <div class="plan-stats-row">
            <div class="plan-stat-box">
                <span>Riwayat BMI</span>
                <strong>{{ $stats['bmi_count'] }}</strong>
            </div>
            <div class="plan-stat-box">
                <span>Riwayat Kalori</span>
                <strong>{{ $stats['calorie_count'] }}</strong>
            </div>
            <div class="plan-stat-box">
                <span>Item Favorit</span>
                <strong>{{ $stats['favorite_count'] }}</strong>
            </div>
        </div>
    </section>

    <div class="settings-grid">
        <!-- Update Profile -->
        <section class="glass-card calc-panel reveal-up" style="animation-delay: 0.06s;">
            <h2 style="margin: 0 0 6px; font-size: 1.15rem; font-weight: 800;">Perbarui Profil</h2>
            <p style="margin: 0 0 18px; font-size: 0.85rem; color: var(--ink-soft);">Nama ini ditampilkan pada halaman selamat datang dan navigasi akun Anda.</p>

            @if (session('profile_success'))
                <div class="dash-alert dash-alert--success" role="status">{{ session('profile_success') }}</div>
            @endif

            <form method="POST" action="{{ route('dashboard.settings.profile') }}" class="field-stack">
                @csrf
                @method('PUT')

                <div>
                    <label class="field-label" for="settings-name">Nama Lengkap</label>
                    <input id="settings-name" name="name" type="text" class="field-input" value="{{ old('name', $user->name) }}" required>
                    @error('name')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="field-label" for="settings-email">Alamat Email</label>
                    <input id="settings-email" type="email" class="field-input" value="{{ $user->email }}" disabled style="opacity: 0.72; cursor: not-allowed;">
                </div>

                <button type="submit" class="btn-glass btn-glass--primary">Simpan Perubahan Profil</button>
            </form>
        </section>

        <!-- Update Password -->
        <section class="glass-card calc-panel reveal-up" style="animation-delay: 0.12s;">
            <h2 style="margin: 0 0 6px; font-size: 1.15rem; font-weight: 800;">Ubah Kata Sandi</h2>
            <p style="margin: 0 0 18px; font-size: 0.85rem; color: var(--ink-soft);">Gunakan kata sandi minimal 6 karakter untuk menjaga keamanan akun kesehatan Anda.</p>

            @if (session('password_success'))
                <div class="dash-alert dash-alert--success" role="status">{{ session('password_success') }}</div>
            @endif

            <form method="POST" action="{{ route('dashboard.settings.password') }}" class="field-stack">
                @csrf
                @method('PUT')

                <div>
                    <label class="field-label" for="new-password">Kata Sandi Baru</label>
                    <input id="new-password" name="password" type="password" class="field-input" placeholder="Minimal 6 karakter" required>
                    @error('password')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="field-label" for="new-password-confirm">Konfirmasi Kata Sandi Baru</label>
                    <input id="new-password-confirm" name="password_confirmation" type="password" class="field-input" placeholder="Ulangi kata sandi baru" required>
                </div>

                <button type="submit" class="btn-glass btn-glass--primary">Perbarui Kata Sandi</button>
            </form>
        </section>
    </div>

    <!-- Personalization Profile Form -->
    @php
        $selectedCedera = old('kondisi_cedera', $personalizationProfile?->kondisi_cedera ?? []);
        $selectedAlergi = old('alergi', $personalizationProfile?->alergi ?? []);
        if (! is_array($selectedCedera)) { $selectedCedera = []; }
        if (! is_array($selectedAlergi)) { $selectedAlergi = []; }
    @endphp
    <section id="personalisasi" class="glass-card calc-panel reveal-up" style="margin-top: 20px; animation-delay: 0.16s;">
        <div class="section-head" style="margin-bottom: 12px; align-items: flex-start; flex-wrap: wrap; gap: 10px;">
            <div>
                <span class="dash-eyebrow" style="margin-bottom: 6px;">PERSONALISASI REKOMENDASI</span>
                <h2 style="margin: 0 0 4px; font-size: 1.2rem; font-weight: 800;">Profil Personalisasi Kesehatan</h2>
                <p style="margin: 0; font-size: 0.85rem; color: var(--ink-soft);">
                    Semua kolom bersifat opsional. Data ini digunakan untuk menyaring latihan aman dan menyusun rekomendasi resep personal di Beranda.
                </p>
            </div>
            <span class="pill {{ $profileCompletion['filled'] >= 4 ? 'pill--emerald' : 'pill--teal' }}">
                Profil personalisasi: {{ $profileCompletion['filled'] }}/{{ $profileCompletion['total'] }} terisi
            </span>
        </div>

        @if (session('personalization_success'))
            <div class="dash-alert dash-alert--success" role="status">{{ session('personalization_success') }}</div>
        @endif

        <form method="POST" action="{{ route('dashboard.settings.personalization') }}" class="field-stack">
            @csrf
            @method('PUT')

            <div class="field-grid-2">
                <div>
                    <label class="field-label" for="pers-tujuan">Tujuan Utama</label>
                    <select id="pers-tujuan" name="tujuan" class="field-input">
                        <option value="">-- Pilih tujuan (opsional) --</option>
                        @foreach ($tujuanOptions as $val => $label)
                            <option value="{{ $val }}" @selected(old('tujuan', $personalizationProfile?->tujuan) === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('tujuan')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="field-label" for="pers-level">Level Latihan</label>
                    <select id="pers-level" name="level_latihan" class="field-input">
                        <option value="">-- Pilih level latihan (opsional) --</option>
                        @foreach ($levelOptions as $val => $label)
                            <option value="{{ $val }}" @selected(old('level_latihan', $personalizationProfile?->level_latihan) === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('level_latihan')<p class="field-error">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <span class="field-label">Kondisi / Riwayat Cedera (bisa pilih lebih dari satu)</span>
                <div class="choice-chip-group">
                    @foreach ($cederaOptions as $val => $label)
                        <label class="choice-chip">
                            <input type="checkbox" name="kondisi_cedera[]" value="{{ $val }}" @checked(in_array($val, $selectedCedera, true))>
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
                @error('kondisi_cedera')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div class="field-grid-2">
                <div>
                    <label class="field-label" for="pers-pref">Preferensi Makan</label>
                    <select id="pers-pref" name="preferensi_makan" class="field-input">
                        <option value="">-- Pilih preferensi makan (opsional) --</option>
                        @foreach ($preferensiOptions as $val => $label)
                            <option value="{{ $val }}" @selected(old('preferensi_makan', $personalizationProfile?->preferensi_makan) === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('preferensi_makan')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="field-label" for="pers-alergi-lain">Alergi Lainnya (opsional, pisahkan koma)</label>
                    <input id="pers-alergi-lain" name="alergi_lainnya" type="text" class="field-input" value="{{ old('alergi_lainnya', $personalizationProfile?->alergi_lainnya) }}" placeholder="Misal: alpukat, wijen, kedelai">
                    @error('alergi_lainnya')<p class="field-error">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <span class="field-label">Alergi Bahan Makanan Umum</span>
                <div class="choice-chip-group">
                    <label class="choice-chip">
                        <input type="checkbox" name="alergi[]" value="tidak_ada" @checked(in_array('tidak_ada', $selectedAlergi, true))>
                        <span>Tidak Ada Alergi</span>
                    </label>
                    @foreach ($alergiOptions as $val => $label)
                        <label class="choice-chip">
                            <input type="checkbox" name="alergi[]" value="{{ $val }}" @checked(in_array($val, $selectedAlergi, true))>
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
                @error('alergi')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="field-label" for="pers-catatan">Catatan Tambahan (opsional)</label>
                <textarea id="pers-catatan" name="catatan_tambahan" rows="3" class="field-input" placeholder="Misal: olahraga di pagi hari 20 menit, lebih suka menu praktis tanpa oven">{{ old('catatan_tambahan', $personalizationProfile?->catatan_tambahan) }}</textarea>
                @error('catatan_tambahan')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
                <button type="submit" class="btn-glass btn-glass--primary">Simpan Profil Personalisasi</button>
                <a class="btn-glass btn-glass--ghost btn-glass--sm" href="{{ route('welcome') }}#rekomendasi-personal">Lihat Rekomendasi di Beranda &rarr;</a>
            </div>
        </form>
    </section>

    <section class="glass-card section-card reveal-up" style="margin-top: 20px; display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap;">
        <div>
            <h2 style="margin: 0 0 4px; font-size: 1.05rem; font-weight: 800;">Keluar dari Perangkat Ini</h2>
            <p style="margin: 0; font-size: 0.85rem; color: var(--ink-soft);">Mengakhiri sesi aktif dan menonaktifkan token autentikasi secara aman.</p>
        </div>
        <form method="POST" action="{{ route('logout') }}" style="margin: 0;">
            @csrf
            <button type="submit" class="btn-glass btn-glass--danger">Keluar dari Akun</button>
        </form>
    </section>
@endsection
