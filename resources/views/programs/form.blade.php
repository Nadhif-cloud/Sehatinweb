@extends('layouts.app')

@section('title', $formTitle)

@section('content')
    <div class="page-heading">
        <div>
            <p class="eyebrow">SPRINT 10 · FILE STORAGE &amp; PROGRAM MANAGEMENT</p>
            <h1>{{ $formTitle }}</h1>
            <p class="muted">Lengkapi nama, deskripsi, dan unggah gambar ilustrasi program kesehatan.</p>
        </div>
        <a class="button button-secondary" href="{{ route('programs.index') }}">Kembali ke daftar</a>
    </div>

    <section class="panel form-panel">
        {{-- Task 02 (Week 12): Gunakan enctype="multipart/form-data" agar file gambar ikut terkirim dalam HTTP request. --}}
        <form id="program-form" method="post" action="{{ $formAction }}" enctype="multipart/form-data" novalidate>
            {{-- Token CSRF melindungi form dari request lintas situs yang tidak sah. --}}
            @csrf
            @if ($formMethod !== 'POST')
                {{-- Browser mengirim POST; directive ini membuat Laravel memprosesnya sebagai PUT saat edit. --}}
                @method($formMethod)
            @endif

            <div class="form-field">
                <label for="nama">Nama Program</label>
                <input id="nama" name="nama" type="text" value="{{ old('nama', $program->nama) }}" aria-describedby="nama-help nama-count nama-required-error nama-length-error" required>
                <div class="field-meta">
                    <span id="nama-help" class="field-hint">Nama program maksimal 100 karakter.</span>
                    <span id="nama-count" class="field-count">0/100</span>
                </div>
                <p id="nama-required-error" class="field-error" role="alert" hidden>Nama program wajib diisi.</p>
                <p id="nama-length-error" class="field-error" role="alert" hidden>Nama program maksimal 100 karakter.</p>
                @error('nama') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div class="form-field">
                <label for="deskripsi">Deskripsi</label>
                <textarea id="deskripsi" name="deskripsi" rows="5" aria-describedby="deskripsi-required-error" required>{{ old('deskripsi', $program->deskripsi) }}</textarea>
                <p id="deskripsi-required-error" class="field-error" role="alert" hidden>Deskripsi program wajib diisi.</p>
                @error('deskripsi') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            {{-- Task 02 & Task 03 (Week 12): Input upload gambar bernama "image" dengan batas ukuran 2048 KB. --}}
            <div class="form-field">
                <label for="image">
                    Gambar Program {{ $formMethod === 'POST' ? '(Wajib)' : '(Opsional — pilih file baru untuk mengganti)' }}
                </label>

                {{-- Tampilkan gambar saat ini apabila sedang berada pada mode Edit dan program sudah punya gambar. --}}
                @if ($formMethod !== 'POST' && $program->image)
                    <div class="current-image-card" id="current-image-card">
                        <img class="current-image-thumb" src="{{ asset('storage/' . $program->image) }}" alt="{{ $program->nama }}">
                        <div class="current-image-meta">
                            <strong>Gambar tersimpan saat ini</strong>
                            <span>Path database: <code>{{ $program->image }}</code></span>
                        </div>
                    </div>
                @endif

                <div class="upload-box" id="upload-box">
                    <input
                        id="image"
                        name="image"
                        type="file"
                        accept="image/*"
                        class="file-input"
                        aria-describedby="image-help image-required-error image-type-error image-size-error"
                        {{ $formMethod === 'POST' ? 'required' : '' }}
                    >
                    <div class="field-meta">
                        <span id="image-help" class="field-hint">Format gambar (JPG, PNG, WEBP, GIF, SVG) · Maksimal 2048 KB (2 MB).</span>
                        <span id="image-file-info" class="field-count">Belum ada file dipilih</span>
                    </div>
                </div>

                {{-- Preview gambar baru di sisi browser sebelum dikirim ke server. --}}
                <div id="image-preview-wrap" class="image-preview-wrap" hidden>
                    <img id="image-preview-img" class="image-preview-img" src="" alt="Preview gambar baru">
                    <div class="image-preview-caption">
                        <strong id="image-preview-name">-</strong>
                        <span id="image-preview-size">-</span>
                    </div>
                </div>

                <p id="image-required-error" class="field-error" role="alert" hidden>File gambar program wajib dipilih sebelum disimpan.</p>
                <p id="image-type-error" class="field-error" role="alert" hidden>File yang dipilih bukan gambar. Harap pilih file berformat gambar.</p>
                <p id="image-size-error" class="field-error" role="alert" hidden>Ukuran file melebihi batas maksimal 2048 KB (2 MB).</p>
                @error('image') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            </div>

            <div class="form-actions">
                <button class="button button-primary" type="submit">{{ $formMethod === 'POST' ? 'Simpan Program' : 'Simpan Perubahan' }}</button>
                <a class="button button-secondary" href="{{ route('programs.index') }}">Batal</a>
            </div>
        </form>
    </section>

    @push('scripts')
        <script>
            const namaInput = document.getElementById('nama');
            const namaCount = document.getElementById('nama-count');
            const namaRequiredError = document.getElementById('nama-required-error');
            const namaLengthError = document.getElementById('nama-length-error');
            const deskripsiInput = document.getElementById('deskripsi');
            const deskripsiRequiredError = document.getElementById('deskripsi-required-error');
            const imageInput = document.getElementById('image');
            const imageFileInfo = document.getElementById('image-file-info');
            const imageRequiredError = document.getElementById('image-required-error');
            const imageTypeError = document.getElementById('image-type-error');
            const imageSizeError = document.getElementById('image-size-error');
            const previewWrap = document.getElementById('image-preview-wrap');
            const previewImg = document.getElementById('image-preview-img');
            const previewName = document.getElementById('image-preview-name');
            const previewSize = document.getElementById('image-preview-size');
            const programForm = document.getElementById('program-form');

            const isImageRequired = @json($formMethod === 'POST');
            const maxNamaLength = 100;
            const maxImageBytes = 2048 * 1024; // 2048 KB sesuai aturan modul Week 12
            let hasSubmitted = false;
            let previewObjectUrl = null;

            // Validasi panjang & keberadaan nama program secara langsung.
            const updateNamaLength = () => {
                const length = [...namaInput.value].length;
                const isTooLong = length > maxNamaLength;
                const isEmpty = namaInput.value.trim() === '';

                namaCount.textContent = `${length}/${maxNamaLength}`;
                namaRequiredError.hidden = !hasSubmitted || !isEmpty;
                namaLengthError.hidden = !isTooLong;
                namaInput.setAttribute('aria-invalid', String((hasSubmitted && isEmpty) || isTooLong));
            };

            // Validasi keberadaan deskripsi program.
            const updateDeskripsiRequired = () => {
                const isEmpty = deskripsiInput.value.trim() === '';

                deskripsiRequiredError.hidden = !hasSubmitted || !isEmpty;
                deskripsiInput.setAttribute('aria-invalid', String(hasSubmitted && isEmpty));
            };

            // Validasi file gambar di browser & tampilkan preview sebelum upload ke storage server.
            const validateAndPreviewImage = () => {
                const file = imageInput.files && imageInput.files[0] ? imageInput.files[0] : null;

                if (previewObjectUrl) {
                    URL.revokeObjectURL(previewObjectUrl);
                    previewObjectUrl = null;
                }

                if (!file) {
                    imageFileInfo.textContent = 'Belum ada file dipilih';
                    previewWrap.hidden = true;
                    imageTypeError.hidden = true;
                    imageSizeError.hidden = true;
                    const missingError = hasSubmitted && isImageRequired;
                    imageRequiredError.hidden = !missingError;
                    imageInput.setAttribute('aria-invalid', String(missingError));
                    return !missingError;
                }

                const sizeKb = Math.ceil(file.size / 1024);
                imageFileInfo.textContent = `${sizeKb.toLocaleString('id-ID')} KB`;

                const isNotImage = !file.type.startsWith('image/');
                const isTooLarge = file.size > maxImageBytes;

                imageRequiredError.hidden = true;
                imageTypeError.hidden = !isNotImage;
                imageSizeError.hidden = isNotImage || !isTooLarge;
                imageInput.setAttribute('aria-invalid', String(isNotImage || isTooLarge));

                if (!isNotImage) {
                    previewObjectUrl = URL.createObjectURL(file);
                    previewImg.src = previewObjectUrl;
                    previewName.textContent = file.name;
                    previewSize.textContent = `Ukuran file: ${sizeKb.toLocaleString('id-ID')} KB (batas maks. 2.048 KB)`;
                    previewWrap.hidden = false;
                } else {
                    previewWrap.hidden = true;
                }

                return !isNotImage && !isTooLarge;
            };

            namaInput.addEventListener('input', updateNamaLength);
            deskripsiInput.addEventListener('input', updateDeskripsiRequired);
            imageInput.addEventListener('change', validateAndPreviewImage);

            programForm.addEventListener('submit', (event) => {
                hasSubmitted = true;
                updateNamaLength();
                updateDeskripsiRequired();
                const isImageValid = validateAndPreviewImage();

                const isNamaInvalid = namaInput.value.trim() === '' || [...namaInput.value].length > maxNamaLength;
                const isDeskripsiInvalid = deskripsiInput.value.trim() === '';

                // Tahan pengiriman form jika masih ada input teks atau file gambar yang belum sesuai aturan.
                if (isNamaInvalid || isDeskripsiInvalid || !isImageValid) {
                    event.preventDefault();
                    if (isNamaInvalid) {
                        namaInput.focus();
                    } else if (isDeskripsiInvalid) {
                        deskripsiInput.focus();
                    } else {
                        imageInput.focus();
                    }
                }
            });

            updateNamaLength();
            updateDeskripsiRequired();
        </script>
    @endpush
@endsection
