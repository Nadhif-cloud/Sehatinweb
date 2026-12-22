@extends('layouts.dashboard')

@section('title', 'Item Favorit Saya')

@section('content')
    <div class="dash-page-header reveal-up">
        <div>
            <span class="dash-eyebrow">KOLEKSI PERSONAL</span>
            <h1 class="dash-title">Item <em>Favorit Saya</em></h1>
            <p class="dash-subtitle">Akses cepat ke resep makanan sehat dan program latihan yang telah Anda tandai agar rutinitas harian makin praktis.</p>
        </div>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <a class="btn-glass btn-glass--ghost btn-glass--sm" href="{{ route('dashboard.recipes') }}">+ Jelajahi Resep</a>
            <a class="btn-glass btn-glass--primary btn-glass--sm" href="{{ route('dashboard.exercises') }}">+ Jelajahi Latihan</a>
        </div>
    </div>

    @if (session('success'))
        <div class="dash-alert dash-alert--success reveal-up" role="status">
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <!-- Resep Favorit -->
    <section class="glass-card section-card reveal-up" style="margin-bottom: 22px;">
        <div class="section-head">
            <h2>Resep Sehat Favorit ({{ $recipeFavorites->count() }})</h2>
            <a href="{{ route('dashboard.recipes') }}">Lihat Semua Resep &rarr;</a>
        </div>

        @if ($recipeFavorites->isEmpty())
            <div class="dash-empty" style="padding: 28px 16px;">
                <h3>Belum ada resep favorit</h3>
                <p>Klik ikon hati pada resep makanan sehat untuk menyimpannya di sini.</p>
                <a class="btn-glass btn-glass--primary btn-glass--sm" href="{{ route('dashboard.recipes') }}">Cari Resep Sehat</a>
            </div>
        @else
            <div class="catalog-grid">
                @foreach ($recipeFavorites as $fav)
                    @php $recipe = $fav->recipe; @endphp
                    <article class="glass-card glass-card--interactive media-card">
                        <div class="media-card-cover" style="height: 176px;">
                            <img src="{{ asset($recipe->image_url) }}" alt="{{ $recipe->name }}" loading="lazy">
                            <div class="media-card-overlay"></div>
                            <div class="media-card-badges">
                                <span class="pill pill--dark">{{ $recipe->category }}</span>
                                <span class="pill pill--emerald" style="background: rgba(236, 253, 245, 0.92); color: #065f46;">{{ $recipe->calories }} kkal</span>
                            </div>
                        </div>
                        <div class="media-card-body">
                            <h3 class="media-card-title">{{ $recipe->name }}</h3>
                            <p class="media-card-desc">{{ $recipe->description }}</p>
                            <div class="media-card-footer">
                                <form method="POST" action="{{ route('dashboard.favorites.destroy', $fav) }}" style="margin: 0;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-glass btn-glass--danger btn-glass--sm">Hapus</button>
                                </form>
                                <a class="btn-glass btn-glass--primary btn-glass--sm" href="{{ route('dashboard.recipes.show', $recipe) }}">Buka Resep &rarr;</a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <!-- Latihan Favorit -->
    <section class="glass-card section-card reveal-up" style="animation-delay: 0.08s;">
        <div class="section-head">
            <h2>Latihan Kebugaran Favorit ({{ $exerciseFavorites->count() }})</h2>
            <a href="{{ route('dashboard.exercises') }}">Lihat Semua Latihan &rarr;</a>
        </div>

        @if ($exerciseFavorites->isEmpty())
            <div class="dash-empty" style="padding: 28px 16px;">
                <h3>Belum ada latihan favorit</h3>
                <p>Simpan sesi latihan andalan Anda agar lebih cepat diakses setiap hari.</p>
                <a class="btn-glass btn-glass--primary btn-glass--sm" href="{{ route('dashboard.exercises') }}">Jelajahi Program Latihan</a>
            </div>
        @else
            <div class="catalog-grid">
                @foreach ($exerciseFavorites as $fav)
                    @php $exercise = $fav->exercise; @endphp
                    <article class="glass-card glass-card--interactive media-card">
                        <div class="media-card-cover" style="height: 176px;">
                            <img src="{{ asset($exercise->image_url) }}" alt="{{ $exercise->name }}" loading="lazy">
                            <div class="media-card-overlay"></div>
                            <div class="media-card-badges">
                                <span class="pill pill--dark">{{ $exercise->category }}</span>
                                <span class="pill pill--amber" style="background: rgba(255, 191, 32, 0.92); color: #062029;">{{ $exercise->duration_minutes }} mnt</span>
                            </div>
                        </div>
                        <div class="media-card-body">
                            <h3 class="media-card-title">{{ $exercise->name }}</h3>
                            <p class="media-card-desc">{{ $exercise->description }}</p>
                            <div class="media-card-footer">
                                <form method="POST" action="{{ route('dashboard.favorites.destroy', $fav) }}" style="margin: 0;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-glass btn-glass--danger btn-glass--sm">Hapus</button>
                                </form>
                                <a class="btn-glass btn-glass--primary btn-glass--sm" href="{{ route('dashboard.exercises.show', $exercise) }}">Mulai Sesi &rarr;</a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
@endsection
