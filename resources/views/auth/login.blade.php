@extends('layouts.auth')

@section('title', 'Masuk ke Ruang Sehatin')

@section('showcase_headline')
    Ritme hidup sehat berawal dari <em>data tubuh yang terukur.</em>
@endsection

@section('showcase_lead')
    Masuk ke akun Sehatin Anda untuk mengakses ruang sambutan personal, mengelola katalog program kesehatan, serta memperoleh token autentikasi JWT untuk REST API.
@endsection

@section('content')
    <p class="atelier-eyebrow">AUTENTIKASI PENGGUNA · SPRINT 09</p>
    <h2 class="atelier-title">Selamat datang kembali</h2>
    <p class="atelier-subtitle">
        Masukkan kredensial akun Anda. Setelah berhasil masuk, Anda akan diarahkan ke Halaman Selamat Datang terlebih dahulu.
    </p>

    @if (session('status'))
        <div class="notice-banner notice-banner--success" role="status">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                <polyline points="22 4 12 14.01 9 11.01"/>
            </svg>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="notice-banner notice-banner--error" role="alert">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"/>
                <line x1="12" y1="8" x2="12" y2="12"/>
                <line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <form class="auth-form" method="POST" action="{{ route('login.attempt') }}" novalidate>
        @csrf

        <div class="field-group">
            <div class="field-label-row">
                <label class="field-label" for="email">Alamat Email</label>
            </div>
            <div class="input-frame">
                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="2" y="4" width="20" height="16" rx="3"/>
                    <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>
                </svg>
                <input
                    id="email"
                    name="email"
                    type="email"
                    class="auth-input @error('email') is-invalid @enderror"
                    value="{{ old('email') }}"
                    placeholder="nama@email.com"
                    autocomplete="email"
                    required
                    autofocus
                >
            </div>
            @error('email')
                <p class="field-error-msg">{{ $message }}</p>
            @enderror
        </div>

        <div class="field-group">
            <div class="field-label-row">
                <label class="field-label" for="password">Kata Sandi</label>
            </div>
            <div class="input-frame">
                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                </svg>
                <input
                    id="password"
                    name="password"
                    type="password"
                    class="auth-input @error('password') is-invalid @enderror"
                    placeholder="Masukkan kata sandi"
                    autocomplete="current-password"
                    required
                >
                <button type="button" class="pw-toggle-btn" data-toggle-password="password" aria-label="Tampilkan atau sembunyikan kata sandi">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                </button>
            </div>
            @error('password')
                <p class="field-error-msg">{{ $message }}</p>
            @enderror
        </div>

        <div class="remember-row">
            <label class="checkbox-label">
                <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                <span>Biarkan sesi tetap aktif di perangkat ini</span>
            </label>
        </div>

        <button type="submit" class="btn-auth-submit">
            <span>Masuk ke Ruang Sehatin</span>
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M5 12h14M12 5l7 7-7 7"/>
            </svg>
        </button>
    </form>

    <div class="demo-credential-box">
        <div class="demo-credential-meta">
            <p class="demo-credential-title">Akun Pengujian Modul (Task 01–03)</p>
            <p class="demo-credential-code">user@example.com &middot; password</p>
        </div>
        <button type="button" id="fill-demo-btn" class="btn-demo-fill">Isi Otomatis</button>
    </div>

    <p class="atelier-footer-note">
        Belum memiliki akun Sehatin? <a href="{{ route('register') }}">Daftar akun baru di sini</a>
    </p>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const input = document.getElementById(btn.dataset.togglePassword);
                if (!input) return;
                input.type = input.type === 'password' ? 'text' : 'password';
            });
        });

        const fillDemoBtn = document.getElementById('fill-demo-btn');
        if (fillDemoBtn) {
            fillDemoBtn.addEventListener('click', () => {
                const emailInput = document.getElementById('email');
                const passwordInput = document.getElementById('password');
                if (emailInput && passwordInput) {
                    emailInput.value = 'user@example.com';
                    passwordInput.value = 'password';
                    emailInput.focus();
                }
            });
        }
    </script>
@endpush
