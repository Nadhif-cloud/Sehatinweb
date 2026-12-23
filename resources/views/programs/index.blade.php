@extends('layouts.app')

@section('title', 'Kelola Program Sehatin')

@section('content')
    <div class="page-heading">
        <div>
            <p class="eyebrow">SEHATIN · KATALOG PROGRAM KESEHATAN</p>
            <h1>Kelola Program Sehatin</h1>
            <p class="muted">Tambah, perbarui, atau kelola katalog program kesehatan beserta gambar ilustrasinya.</p>
        </div>
        <a class="button button-primary" href="{{ route('programs.create') }}">+ Tambah Program</a>
    </div>

    @if (session('success') || session('status'))
        <div class="alert alert-success" role="status">{{ session('success') ?? session('status') }}</div>
    @endif

    <section class="panel">
        <div class="panel-heading">
            <div>
                <h2>Daftar Program</h2>
                <p class="muted">Semua program kesehatan aktif yang tersedia untuk pengguna Sehatin.</p>
            </div>
            <span class="count-badge">{{ $programs->count() }} program</span>
        </div>

        @if ($programs->isEmpty())
            <div class="empty-state">
                <h3>Belum ada program</h3>
                <p class="muted">Tambahkan program pertama beserta gambarnya untuk melihatnya di daftar ini.</p>
                <a class="button button-primary" href="{{ route('programs.create') }}">Tambah Program</a>
            </div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                    <tr>
                        <th>No</th>
                        <th>Gambar</th>
                        <th>Nama Program</th>
                        <th>Deskripsi</th>
                        <th>Aksi</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($programs as $index => $program)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td class="program-media-cell">
                                {{-- Task 04 (Week 12): Tampilkan gambar dari storage menggunakan path pada kolom image. --}}
                                @if ($program->image)
                                    <a href="{{ route('programs.show', $program) }}" class="program-thumb-link" title="Lihat detail {{ $program->nama }}">
                                        <img
                                            class="program-thumb"
                                            src="{{ asset('storage/' . $program->image) }}"
                                            alt="{{ $program->nama }}"
                                            loading="lazy"
                                        >
                                    </a>
                                @else
                                    <span class="program-thumb-empty">Tanpa gambar</span>
                                @endif
                            </td>
                            <td>
                                <div class="program-name">{{ $program->nama }}</div>
                            </td>
                            <td>{{ $program->deskripsi }}</td>
                            <td>
                                <div class="actions">
                                    <a class="button button-small button-view" href="{{ route('programs.show', $program) }}">Lihat</a>
                                    <a class="button button-small button-edit" href="{{ route('programs.edit', $program) }}">Edit</a>
                                    <form method="post" action="{{ route('programs.destroy', $program) }}" onsubmit="return confirm('Hapus program ini beserta file gambarnya?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="button button-small button-delete" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    {{-- Editor Label Keamanan Personalisasi (Latihan & Resep) Khusus Admin --}}
    <details class="panel" style="margin-top: 20px;">
        <summary class="panel-heading" style="cursor: pointer; list-style: none; margin-bottom: 0;">
            <div>
                <h2>Label Keamanan Personalisasi (Latihan &amp; Resep)</h2>
                <p class="muted">Klik untuk mengatur tag level, dampak, hindari cedera pada latihan serta kategori diet &amp; alergen pada resep.</p>
            </div>
            <span class="count-badge">{{ ($exercises ?? collect())->count() }} latihan &middot; {{ ($recipes ?? collect())->count() }} resep</span>
        </summary>

        <div style="margin-top: 18px;">
            <h3 style="margin: 0 0 10px; font-size: 1rem;">Label Program Latihan</h3>
            <div class="table-wrap">
                <table>
                    <thead>
                    <tr>
                        <th>Latihan</th>
                        <th>Level &amp; Dampak &amp; Fokus</th>
                        <th>Hindari Untuk Cedera</th>
                        <th>Simpan</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach (($exercises ?? collect()) as $exercise)
                        @php $avoidList = is_array($exercise->hindari_untuk) ? $exercise->hindari_untuk : []; @endphp
                        <tr>
                            <td><strong>{{ $exercise->name }}</strong></td>
                            <td colspan="3">
                                <form method="POST" action="{{ route('admin.tags.exercise', $exercise) }}" style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                                    @csrf
                                    @method('PUT')
                                    <select name="level" style="padding: 6px 8px; border-radius: 8px; border: 1px solid #cbd5e1; font-size: 0.82rem;">
                                        @foreach (['pemula' => 'Pemula', 'menengah' => 'Menengah', 'lanjut' => 'Lanjut'] as $k => $lbl)
                                            <option value="{{ $k }}" @selected($exercise->level === $k)>{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                    <select name="dampak" style="padding: 6px 8px; border-radius: 8px; border: 1px solid #cbd5e1; font-size: 0.82rem;">
                                        <option value="low_impact" @selected($exercise->dampak === 'low_impact')>Low Impact</option>
                                        <option value="high_impact" @selected($exercise->dampak === 'high_impact')>High Impact</option>
                                    </select>
                                    <select name="fokus" style="padding: 6px 8px; border-radius: 8px; border: 1px solid #cbd5e1; font-size: 0.82rem;">
                                        @foreach (['kardio' => 'Kardio', 'kekuatan' => 'Kekuatan', 'fleksibilitas' => 'Fleksibilitas'] as $k => $lbl)
                                            <option value="{{ $k }}" @selected($exercise->fokus === $k)>{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                    <div style="display: flex; gap: 8px; flex-wrap: wrap; font-size: 0.78rem;">
                                        @foreach (['lutut' => 'Lutut', 'punggung' => 'Punggung', 'bahu' => 'Bahu', 'pergelangan' => 'Pergelangan'] as $inj => $lbl)
                                            <label style="display: inline-flex; align-items: center; gap: 3px;">
                                                <input type="checkbox" name="hindari_untuk[]" value="{{ $inj }}" @checked(in_array($inj, $avoidList, true))>
                                                {{ $lbl }}
                                            </label>
                                        @endforeach
                                    </div>
                                    <button type="submit" class="button button-small button-edit">Simpan</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            <h3 style="margin: 22px 0 10px; font-size: 1rem;">Label Diet &amp; Alergen Resep</h3>
            <div class="table-wrap">
                <table>
                    <thead>
                    <tr>
                        <th>Resep</th>
                        <th>Kategori Diet &amp; Alergen</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach (($recipes ?? collect()) as $recipe)
                        @php
                            $dietList = is_array($recipe->kategori_diet) ? $recipe->kategori_diet : [];
                            $alergenList = is_array($recipe->alergen) ? $recipe->alergen : [];
                        @endphp
                        <tr>
                            <td>
                                <strong>{{ $recipe->name }}</strong>
                                <div class="muted" style="font-size: 0.76rem;">{{ $recipe->calories }} kkal &middot; P {{ $recipe->protein_g }}g</div>
                            </td>
                            <td>
                                <form method="POST" action="{{ route('admin.tags.recipe', $recipe) }}" style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                                    @csrf
                                    @method('PUT')
                                    <div style="display: flex; gap: 8px; flex-wrap: wrap; font-size: 0.78rem;">
                                        <strong style="color: #005563;">Diet:</strong>
                                        @foreach (['bebas' => 'Bebas', 'vegetarian' => 'Vegetarian', 'rendah_kalori' => 'Rendah Kalori', 'tinggi_protein' => 'Tinggi Protein'] as $k => $lbl)
                                            <label style="display: inline-flex; align-items: center; gap: 3px;">
                                                <input type="checkbox" name="kategori_diet[]" value="{{ $k }}" @checked(in_array($k, $dietList, true))>
                                                {{ $lbl }}
                                            </label>
                                        @endforeach
                                    </div>
                                    <div style="display: flex; gap: 8px; flex-wrap: wrap; font-size: 0.78rem;">
                                        <strong style="color: #be123c;">Alergen:</strong>
                                        @foreach (['kacang' => 'Kacang', 'susu' => 'Susu', 'telur' => 'Telur', 'seafood' => 'Seafood', 'gluten' => 'Gluten'] as $k => $lbl)
                                            <label style="display: inline-flex; align-items: center; gap: 3px;">
                                                <input type="checkbox" name="alergen[]" value="{{ $k }}" @checked(in_array($k, $alergenList, true))>
                                                {{ $lbl }}
                                            </label>
                                        @endforeach
                                    </div>
                                    <button type="submit" class="button button-small button-edit">Simpan</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </details>
@endsection
