@extends('layouts.dashboard')

@section('title', 'Inspirasi Makanan Sehat')

@section('content')
    <div class="dash-page-header reveal-up">
        <div>
            <span class="dash-eyebrow">NUTRISI &amp; KULINER SEHAT</span>
            <h1 class="dash-title">Inspirasi <em>Makanan Sehat</em></h1>
            <p class="dash-subtitle">
                Temukan menu bergizi harian lengkap dengan estimasi kalori &amp; makronutrisi. Strategi aktif Anda:
                <strong style="color: var(--petrol-deep);">{{ $smartPlan['strategy']['label'] }} ({{ number_format($smartPlan['strategy']['target_calories'], 0, ',', '.') }} kkal/hari)</strong>.
            </p>
        </div>
        <a class="btn-glass btn-glass--ghost" href="{{ route('dashboard.favorites') }}">Resep Favorit Saya &rarr;</a>
    </div>

    <!-- Floating Glass Search & Category Filter Toolbar -->
    @if ($hasPersonalProfile && $profileSafetyNote)
        <div class="dash-alert dash-alert--success reveal-up" style="margin-bottom: 14px;" role="status">
            <span><strong>Personalisasi Profil Aktif:</strong> {{ $profileSafetyNote }}</span>
        </div>
    @endif

    <div class="glass-card catalog-toolbar reveal-up" style="animation-delay: 0.05s;">
        <form method="GET" action="{{ route('dashboard.recipes') }}" class="search-box">
            <input type="hidden" name="category" value="{{ $selectedCategory }}">
            @if ($filterByProfile)
                <input type="hidden" name="sesuai_profil" value="1">
            @endif
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
            </svg>
            <input type="search" name="q" value="{{ $search }}" placeholder="Cari resep sehat (mis. salmon, smoothie, salad)...">
        </form>

        <div class="filter-pills" role="tablist" aria-label="Filter kategori makanan">
            @foreach ($categories as $category)
                <a
                    class="filter-pill {{ $selectedCategory === $category ? 'is-active' : '' }}"
                    href="{{ route('dashboard.recipes', array_filter(['category' => $category === 'Semua' ? null : $category, 'q' => $search ?: null, 'sesuai_profil' => $filterByProfile ? 1 : null])) }}"
                >
                    {{ $category }}
                </a>
            @endforeach
            @if ($hasPersonalProfile)
                <a
                    class="filter-pill {{ $filterByProfile ? 'is-active' : '' }}"
                    href="{{ route('dashboard.recipes', array_filter(['category' => $selectedCategory === 'Semua' ? null : $selectedCategory, 'q' => $search ?: null, 'sesuai_profil' => $filterByProfile ? null : 1])) }}"
                >
                    {{ $filterByProfile ? '✓ Sesuai Profil Aktif' : '✓ Sesuai Profil Saya' }}
                </a>
            @endif
        </div>
    </div>

    @if ($recipes->isEmpty())
        <section class="glass-card dash-empty reveal-up">
            <h3>Resep tidak ditemukan</h3>
            <p>Coba ubah kata kunci pencarian atau pilih kategori lain untuk melihat inspirasi menu sehat lainnya.</p>
            <a class="btn-glass btn-glass--primary" href="{{ route('dashboard.recipes') }}">Tampilkan Semua Resep</a>
        </section>
    @else
        <div class="catalog-grid">
            @foreach ($recipes as $idx => $recipe)
                @php
                    $isFav = in_array($recipe->id, $favoriteRecipeIds, true);
                    $isSafeForProfile = in_array($recipe->id, $safeRecipeIds, true);
                @endphp
                <article class="glass-card glass-card--interactive media-card reveal-up" style="animation-delay: {{ 0.06 + ($idx * 0.04) }}s;">
                    <div class="media-card-cover">
                        <img src="{{ asset($recipe->image_url) }}" alt="{{ $recipe->name }}" loading="lazy" decoding="async">
                        <div class="media-card-overlay"></div>
                        <div class="media-card-badges">
                            <span class="pill pill--dark">{{ $recipe->category }}</span>
                            <span class="pill pill--emerald" style="background: rgba(236, 253, 245, 0.94); color: #065f46;">{{ $recipe->calories }} kkal</span>
                            @if (in_array($recipe->id, $smartMatchIds, true))
                                <span class="pill pill--amber" style="background: rgba(255, 191, 32, 0.95); color: #062029;">&#9733; Cocok Target Anda</span>
                            @endif
                            @if ($hasDietConstraint)
                                @if ($isSafeForProfile)
                                    <span class="pill pill--emerald" style="background: rgba(236, 253, 245, 0.95); color: #065f46;">&#10003; Aman untuk Profilmu</span>
                                @else
                                    <span class="pill pill--rose" style="background: rgba(255, 241, 242, 0.95); color: #9f1239;">&#9888; Hindari (Alergi/Diet)</span>
                                @endif
                            @endif
                        </div>
                        <button
                            type="button"
                            class="fav-heart-btn {{ $isFav ? 'is-favorited' : '' }}"
                            data-favorite-toggle
                            data-favorite-type="recipe"
                            data-favorite-id="{{ $recipe->id }}"
                            aria-label="Simpan {{ $recipe->name }} ke favorit"
                            aria-pressed="{{ $isFav ? 'true' : 'false' }}"
                        >
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>
                            </svg>
                        </button>
                    </div>

                    <div class="media-card-body">
                        <h3 class="media-card-title">{{ $recipe->name }}</h3>
                        <p class="media-card-desc">{{ $recipe->description }}</p>

                        <div class="media-card-metrics">
                            <span class="metric-chip">{{ $recipe->prep_time_minutes }} mnt</span>
                            <span class="metric-chip">P {{ $recipe->protein_g }}g</span>
                            <span class="metric-chip">K {{ $recipe->carbs_g }}g</span>
                            <span class="metric-chip">L {{ $recipe->fat_g }}g</span>
                        </div>

                        <div class="media-card-footer">
                            <span style="font-size: 0.78rem; font-weight: 700; color: var(--ink-muted);">{{ count($recipe->ingredients) }} bahan segar</span>
                            <a class="btn-glass btn-glass--primary btn-glass--sm" href="{{ route('dashboard.recipes.show', $recipe) }}">Lihat Resep &rarr;</a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
@endsection
