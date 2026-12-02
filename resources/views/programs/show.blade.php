@extends('layouts.app')

@section('title', $program->nama)

@section('content')
    <div class="page-heading">
        <div>
            <p class="eyebrow">DETAIL PROGRAM &amp; FILE STORAGE</p>
            <h1>{{ $program->nama }}</h1>
        </div>
        <a class="button button-secondary" href="{{ route('programs.index') }}">Kembali ke daftar</a>
    </div>

    <section class="panel detail-panel">
        {{-- Task 04 (Week 12): Tampilkan gambar program menggunakan path dari database melalui symbolic link public/storage. --}}
        @if ($program->image)
            <div class="detail-image-frame">
                <img
                    class="detail-image"
                    src="{{ asset('storage/' . $program->image) }}"
                    alt="{{ $program->nama }}"
                >
                <div class="detail-storage-bar">
                    <span>Path Database: <code>{{ $program->image }}</code></span>
                    <span>URL Publik: <code>/storage/{{ $program->image }}</code></span>
                </div>
            </div>
        @endif

        <h2>Deskripsi</h2>
        <p class="detail-description">{{ $program->deskripsi }}</p>

        <div class="actions">
            <a class="button button-edit" href="{{ route('programs.edit', $program) }}">Edit Program</a>
            <a class="button button-secondary" href="{{ route('programs.index') }}">Daftar Program</a>
        </div>
    </section>
@endsection
