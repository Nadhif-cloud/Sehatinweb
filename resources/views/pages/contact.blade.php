@extends('pages.layout')

@section('title', 'Hubungi Kami')

@section('content')
    <div class="dash-page-header reveal-up">
        <div>
            <span class="dash-eyebrow">DUKUNGAN PENGGUNA</span>
            <h1 class="dash-title">Hubungi <em>Tim Sehatin</em></h1>
            <p class="dash-subtitle">Kami sangat senang mendengar masukan, pertanyaan, maupun saran untuk mengembangkan platform Sehatin menjadi lebih baik.</p>
        </div>
    </div>

    @if (session('contact_success'))
        <div class="dash-alert dash-alert--success reveal-up" role="status">
            <span>{{ session('contact_success') }}</span>
        </div>
    @endif

    <div class="calc-layout">
        <section class="glass-card glass-card--dark calc-panel reveal-up">
            <span class="dash-eyebrow dash-eyebrow--light">INFORMASI KONTAK</span>
            <h2 style="margin: 6px 0 14px; font-size: 1.45rem; font-weight: 800;">Mari Terhubung</h2>
            <p style="margin: 0 0 22px; font-size: 0.92rem; line-height: 1.65; color: rgba(224, 248, 246, 0.88);">
                Tim kami siap membantu pertanyaan terkait akun, fitur kebugaran, maupun kolaborasi pameran teknologi kesehatan.
            </p>

            <div style="display: flex; flex-direction: column; gap: 14px;">
                <div class="hero-stat-tile">
                    <span class="hero-stat-label">Email Resmi</span>
                    <strong style="display: block; margin-top: 4px; font-size: 1rem;">support@sehatin.id</strong>
                </div>
                <div class="hero-stat-tile">
                    <span class="hero-stat-label">Telepon Layanan</span>
                    <strong style="display: block; margin-top: 4px; font-size: 1rem;">+62 812-3456-7890</strong>
                </div>
                <div class="hero-stat-tile">
                    <span class="hero-stat-label">Lokasi</span>
                    <strong style="display: block; margin-top: 4px; font-size: 1rem;">Jl. Kesehatan No. 123, Jakarta, Indonesia</strong>
                </div>
            </div>
        </section>

        <section class="glass-card calc-panel reveal-up" style="animation-delay: 0.08s;">
            <h2 style="margin: 0 0 6px; font-size: 1.15rem; font-weight: 800;">Kirim Pesan Langsung</h2>
            <p style="margin: 0 0 18px; font-size: 0.86rem; color: var(--ink-soft);">Kami akan merespons pesan Anda melalui alamat email yang dicantumkan.</p>

            <form method="POST" action="{{ route('pages.contact.send') }}" class="field-stack">
                @csrf
                <div>
                    <label class="field-label" for="contact-name">Nama Lengkap</label>
                    <input id="contact-name" name="name" type="text" class="field-input" value="{{ old('name') }}" placeholder="Nama Anda" required>
                    @error('name')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="field-label" for="contact-email">Alamat Email</label>
                    <input id="contact-email" name="email" type="email" class="field-input" value="{{ old('email') }}" placeholder="nama@email.com" required>
                    @error('email')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="field-label" for="contact-message">Pesan Anda</label>
                    <textarea id="contact-message" name="message" rows="4" class="field-textarea" placeholder="Tulis pertanyaan atau masukan Anda..." required>{{ old('message') }}</textarea>
                    @error('message')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="btn-glass btn-glass--primary">Kirim Pesan</button>
            </form>
        </section>
    </div>
@endsection
