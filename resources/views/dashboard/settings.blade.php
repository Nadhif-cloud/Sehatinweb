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
