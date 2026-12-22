@extends('pages.layout')

@section('title', 'Syarat & Ketentuan')

@section('content')
    <div class="dash-page-header reveal-up">
        <div>
            <span class="dash-eyebrow">LEGAL &amp; KETENTUAN</span>
            <h1 class="dash-title">Syarat &amp; <em>Ketentuan</em></h1>
            <p class="dash-subtitle">Ketentuan umum penggunaan layanan kesehatan dan kebugaran digital Sehatin.</p>
        </div>
    </div>

    <article class="glass-card calc-panel legal-prose reveal-up">
        <p>
            Selamat datang di <strong>Sehatin</strong>. Dengan mengakses dan menggunakan layanan kami, Anda dianggap telah membaca, memahami, dan menyetujui seluruh syarat dan ketentuan berikut.
        </p>

        <h3>1. Penggunaan Aplikasi</h3>
        <p>
            Sehatin disediakan untuk membantu Anda memantau kebugaran, termasuk perhitungan BMI, estimasi kalori harian, panduan latihan, dan inspirasi resep sehat. Seluruh informasi bersifat edukatif dan tidak dimaksudkan sebagai pengganti diagnosis atau saran medis profesional.
        </p>

        <h3>2. Privasi &amp; Keamanan Akun</h3>
        <p>
            Data pribadi Anda dilindungi sesuai dengan <a href="{{ route('pages.privacy') }}" style="color: var(--petrol); font-weight: 700;">Kebijakan Privasi</a> Sehatin. Anda bertanggung jawab menjaga kerahasiaan kata sandi akun Anda.
        </p>

        <h3>3. Pembaruan Layanan</h3>
        <p>
            Sehatin dapat memperbarui konten resep, panduan latihan, maupun fitur aplikasi secara berkala demi meningkatkan kenyamanan dan kualitas pengalaman pengguna.
        </p>

        <h3>4. Kontak</h3>
        <p>
            Untuk pertanyaan lebih lanjut, silakan hubungi kami melalui halaman <a href="{{ route('pages.contact') }}" style="color: var(--petrol); font-weight: 700;">Hubungi Kami</a>.
        </p>
    </article>
@endsection
