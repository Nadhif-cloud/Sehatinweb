@extends('layouts.app')

@section('title', 'Kelola Program Sehatin')

@section('content')
    <div class="page-heading">
        <div>
            <p class="eyebrow">SEHATIN · PROGRAM &amp; FILE MANAGEMENT</p>
            <h1>Kelola Program Sehatin</h1>
            <p class="muted">Kelola program kesehatan beserta aset gambar yang tersimpan di storage Laravel.</p>
        </div>
        <a class="button button-primary" href="{{ route('programs.create') }}">+ Tambah Program</a>
    </div>

    @if (session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif

    <section class="panel">
        <div class="panel-heading">
            <div>
                <h2>Daftar Program</h2>
                <p class="muted">Metadata dan path tersimpan di tabel <code>programs</code>, sedangkan file gambar berada di <code>storage/app/public/programs</code>.</p>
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
                                @if ($program->image)
                                    <code class="program-path-badge">{{ $program->image }}</code>
                                @endif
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
@endsection
