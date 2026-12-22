@extends('pages.layout')

@section('title', 'Kebijakan Privasi')

@section('content')
    <div class="dash-page-header reveal-up">
        <div>
            <span class="dash-eyebrow">LEGAL &amp; PRIVASI</span>
            <h1 class="dash-title">Kebijakan <em>Privasi</em></h1>
            <p class="dash-subtitle">Komitmen Sehatin dalam melindungi data profil, riwayat BMI, dan catatan kalori harian Anda.</p>
        </div>
    </div>

    <article class="glass-card calc-panel legal-prose reveal-up">
        <p>
            Selamat datang di <strong>Sehatin</strong>. Privasi Anda adalah prioritas utama kami. Kebijakan ini menjelaskan bagaimana kami mengelola data saat Anda menggunakan layanan kalkulator kesehatan, jadwal latihan, dan inspirasi makanan sehat kami.
        </p>

        <h3>1. Data yang Kami Simpan</h3>
        <p>
            Saat Anda mendaftar dan menggunakan Sehatin, kami menyimpan nama lengkap, alamat email, kata sandi terenkripsi, riwayat perhitungan BMI, riwayat kebutuhan kalori harian, serta item resep dan latihan favorit Anda.
        </p>

        <h3>2. Tujuan Penggunaan Data</h3>
        <p>
            Seluruh data digunakan semata-mata untuk menyajikan pengalaman pemantauan kesehatan yang personal, menampilkan progres riwayat Anda, serta menjaga keamanan sesi akun.
        </p>

        <h3>3. Keamanan &amp; Perlindungan</h3>
        <p>
            Kata sandi disimpan menggunakan hashing kriptografis modern dan akses data personal hanya diberikan kepada pemilik akun yang telah terautentikasi. Kami tidak membagikan data pribadi Anda kepada pihak ketiga tanpa persetujuan.
        </p>

        <h3>4. Kontak Privasi</h3>
        <p>
            Jika Anda memiliki pertanyaan terkait kebijakan privasi ini, silakan hubungi kami melalui halaman <a href="{{ route('pages.contact') }}" style="color: var(--petrol); font-weight: 700;">Hubungi Kami</a> atau email <a href="mailto:support@sehatin.id" style="color: var(--petrol); font-weight: 700;">support@sehatin.id</a>.
        </p>
    </article>
@endsection
