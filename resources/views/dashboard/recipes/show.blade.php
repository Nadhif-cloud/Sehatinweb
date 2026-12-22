@extends('layouts.dashboard')

@section('title', $recipe->name)

@section('content')
    <div style="margin-bottom: 18px;">
        <a class="btn-glass btn-glass--ghost btn-glass--sm" href="{{ route('dashboard.recipes', ['category' => $recipe->category]) }}">
            &larr; Kembali ke Inspirasi Makanan
        </a>
    </div>

    <section class="glass-card detail-hero-card reveal-up">
        <div class="detail-hero-grid">
            <div class="detail-hero-media">
                <img src="{{ asset($recipe->image_url) }}" alt="{{ $recipe->name }}">
            </div>

            <div class="detail-hero-content">
                <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                    <span class="pill pill--teal">{{ $recipe->category }}</span>
                    <span class="pill pill--emerald">{{ $recipe->prep_time_minutes }} Menit Persiapan</span>
                </div>

                <h1 class="dash-title" style="font-size: clamp(1.55rem, 2.4vw, 2.15rem);">{{ $recipe->name }}</h1>
                <p style="margin: 0; font-size: 0.94rem; line-height: 1.6; color: var(--ink-soft);">{{ $recipe->description }}</p>

                <div class="detail-metrics-grid">
                    <div class="detail-metric-box">
                        <span>Kalori</span>
                        <strong>{{ $recipe->calories }} kkal</strong>
                    </div>
                    <div class="detail-metric-box">
                        <span>Protein</span>
                        <strong>{{ $recipe->protein_g }} g</strong>
                    </div>
                    <div class="detail-metric-box">
                        <span>Karbo</span>
                        <strong>{{ $recipe->carbs_g }} g</strong>
                    </div>
                    <div class="detail-metric-box">
                        <span>Lemak</span>
                        <strong>{{ $recipe->fat_g }} g</strong>
                    </div>
                </div>

                <div style="display: flex; flex-wrap: wrap; gap: 12px; margin-top: 6px;">
                    <button
                        type="button"
                        class="btn-glass {{ $isFavorite ? 'btn-glass--amber' : 'btn-glass--primary' }}"
                        data-favorite-toggle
                        data-favorite-type="recipe"
                        data-favorite-id="{{ $recipe->id }}"
                        aria-pressed="{{ $isFavorite ? 'true' : 'false' }}"
                    >
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="{{ $isFavorite ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>
                        </svg>
                        <span data-favorite-label>{{ $isFavorite ? 'Tersimpan di Favorit' : 'Simpan ke Favorit' }}</span>
                    </button>
                    <a class="btn-glass btn-glass--ghost" href="{{ route('dashboard.calorie') }}">Sesuaikan Kalori Harian</a>
                </div>
            </div>
        </div>
    </section>

    <div class="detail-two-col">
        <section class="glass-card section-card reveal-up" style="animation-delay: 0.08s;">
            <div class="section-head">
                <h2>Daftar Bahan</h2>
                <span class="pill pill--teal">{{ count($recipe->ingredients) }} item</span>
            </div>
            <ul class="checklist-items">
                @foreach ($recipe->ingredients as $ingredient)
                    <li>
                        <input type="checkbox" aria-label="Tandai bahan {{ $ingredient }}">
                        <span>{{ $ingredient }}</span>
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="glass-card section-card reveal-up" style="animation-delay: 0.12s;">
            <div class="section-head">
                <h2>Cara Membuat</h2>
                <span class="pill pill--emerald">{{ count($recipe->instructions) }} langkah</span>
            </div>
            <ol class="step-list">
                @foreach ($recipe->instructions as $index => $instruction)
                    <li>
                        <span class="step-num">{{ $index + 1 }}</span>
                        <span>{{ $instruction }}</span>
                    </li>
                @endforeach
            </ol>
        </section>
    </div>
@endsection
