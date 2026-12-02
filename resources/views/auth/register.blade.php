@extends('layouts.auth')

@section('title', 'Registrasi Akun Baru')

@section('showcase_headline')
    Bangun kebiasaan sehat yang <em>selaras dengan waktumu.</em>
@endsection

@section('showcase_lead')
    Daftarkan akun Sehatin Anda dalam hitungan detik untuk menyimpan preferensi, mengelola daftar program kesehatan, dan mendapatkan akses token JWT secara otomatis.
@endsection

@section('content')
    <p class="atelier-eyebrow">REGISTRASI ANGGOTA BARU</p>
    <h2 class="atelier-title">Buat akun Sehatin</h2>
    <p class="atelier-subtitle">
        Lengkapi profil singkat di bawah ini. Anda akan langsung diarahkan menuju Halaman Selamat Datang setelah pendaftaran selesai.
    </p>

    @if ($errors->any())
        <div class="notice-banner notice-banner--error" role="alert">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"/>
                <line x1="12" y1="8" x2="12" y2="12"/>
                <line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
            <span>Mohon periksa kembali isian formulir yang ditandai di bawah ini.</span>
        </div>
    @endif

    <form class="auth-form" method="POST" action="{{ route('register.store') }}" novalidate>
        @csrf

        <div class="field-group">
            <div class="field-label-row">
                <label class="field-label" for="name">Nama Lengkap</label>
                <span class="field-hint-inline">Maks. 100 karakter</span>
            </div>
            <div class="input-frame">
                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                    <circle cx="12" cy="7" r="4"/>
                </svg>
                <input
                    id="name"
                    name="name"
                    type="text"
                    class="auth-input @error('name') is-invalid @enderror"
                    value="{{ old('name') }}"
                    placeholder="Contoh: Nadhif Pratama"
                    autocomplete="name"
                    required
                    autofocus
                >
            </div>
            @error('name')
                <p class="field-error-msg">{{ $message }}</p>
            @enderror
        </div>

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
                    placeholder="nama@kampus.ac.id"
                    autocomplete="email"
                    required
                >
            </div>
            @error('email')
                <p class="field-error-msg">{{ $message }}</p>
            @enderror
        </div>

        <div class="field-group">
            <div class="field-label-row">
                <label class="field-label" for="password">Kata Sandi</label>
                <span class="field-hint-inline">Minimal 6 karakter</span>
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
                    placeholder="Buat kata sandi yang aman"
                    autocomplete="new-password"
                    required
                >
                <button type="button" class="pw-toggle-btn" data-toggle-password="password" aria-label="Tampilkan atau sembunyikan kata sandi">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                </button>
            </div>

            <div class="strength-meter" aria-live="polite">
                <div class="strength-bars" id="strength-bars">
                    <span class="strength-bar"></span>
                    <span class="strength-bar"></span>
                    <span class="strength-bar"></span>
                    <span class="strength-bar"></span>
                </div>
                <div class="strength-caption">
                    <span id="strength-label">Kekuatan sandi belum diukur</span>
                    <span id="strength-count">0 karakter</span>
                </div>
            </div>

            @error('password')
                <p class="field-error-msg">{{ $message }}</p>
            @enderror
        </div>

        <div class="field-group">
            <div class="field-label-row">
                <label class="field-label" for="password_confirmation">Konfirmasi Kata Sandi</label>
                <span class="field-hint-inline" id="confirm-match-hint"></span>
            </div>
            <div class="input-frame">
                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                </svg>
                <input
                    id="password_confirmation"
                    name="password_confirmation"
                    type="password"
                    class="auth-input"
                    placeholder="Ketik ulang kata sandi"
                    autocomplete="new-password"
                    required
                >
                <button type="button" class="pw-toggle-btn" data-toggle-password="password_confirmation" aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                </button>
            </div>
        </div>

        <button type="submit" class="btn-auth-submit">
            <span>Buat Akun &amp; Lanjut ke Ruang Sambutan</span>
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M5 12h14M12 5l7 7-7 7"/>
            </svg>
        </button>
    </form>

    <p class="atelier-footer-note">
        Sudah memiliki akun Sehatin? <a href="{{ route('login') }}">Masuk dengan akun Anda</a>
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

        const pwInput = document.getElementById('password');
        const pwConfirm = document.getElementById('password_confirmation');
        const bars = document.querySelectorAll('#strength-bars .strength-bar');
        const strengthLabel = document.getElementById('strength-label');
        const strengthCount = document.getElementById('strength-count');
        const matchHint = document.getElementById('confirm-match-hint');

        const evaluatePassword = () => {
            const val = pwInput.value;
            strengthCount.textContent = `${val.length} karakter`;

            let score = 0;
            if (val.length >= 6) score++;
            if (val.length >= 10) score++;
            if (/[A-Z]/.test(val) && /[a-z]/.test(val)) score++;
            if (/[0-9]/.test(val) || /[^A-Za-z0-9]/.test(val)) score++;

            const labels = [
                'Terlalu pendek (min. 6 karakter)',
                'Cukup — tambahkan variasi huruf/angka',
                'Baik — kombinasi cukup kuat',
                'Kuat — kata sandi solid',
                'Sangat kuat — proteksi optimal'
            ];

            strengthLabel.textContent = val.length === 0 ? 'Kekuatan sandi belum diukur' : labels[score];

            bars.forEach((bar, idx) => {
                bar.className = 'strength-bar';
                if (val.length > 0 && idx < Math.max(1, score)) {
                    bar.classList.add(`level-${Math.max(1, score)}`);
                }
            });

            checkMatch();
        };

        const checkMatch = () => {
            if (!pwConfirm.value) {
                matchHint.textContent = '';
                return;
            }
            if (pwConfirm.value === pwInput.value) {
                matchHint.textContent = 'Cocok';
                matchHint.style.color = '#0f7b55';
            } else {
                matchHint.textContent = 'Belum sama';
                matchHint.style.color = '#c93545';
            }
        };

        pwInput?.addEventListener('input', evaluatePassword);
        pwConfirm?.addEventListener('input', checkMatch);
    </script>
@endpush
