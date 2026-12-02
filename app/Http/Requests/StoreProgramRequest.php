<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreProgramRequest extends FormRequest
{
    /**
     * Izinkan request diproses setelah melewati autentikasi route.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Task 03 (Week 12): Validasi data program beserta aturan file gambar (required|image|max:2048).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Pada form web gambar wajib diunggah; pada REST API bersifat opsional agar kompatibel dengan request JSON murni.
        $imagePresenceRule = $this->is('api/*') ? 'nullable' : 'required';

        return [
            'nama' => ['required', 'string', 'max:100'],
            'deskripsi' => ['required', 'string'],
            'image' => [$imagePresenceRule, 'image', 'max:2048'],
        ];
    }

    /**
     * Pesan validasi berbahasa Indonesia agar mudah dipahami pengguna saat file ditolak.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama program wajib diisi.',
            'nama.max' => 'Nama program maksimal 100 karakter.',
            'deskripsi.required' => 'Deskripsi program wajib diisi.',
            'image.required' => 'File gambar program wajib dipilih sebelum disimpan.',
            'image.image' => 'File yang diunggah harus berupa gambar yang valid (JPG, PNG, WEBP, GIF, atau SVG).',
            'image.max' => 'Ukuran file gambar maksimal 2048 KB (2 MB).',
            'image.uploaded' => 'File gambar gagal diunggah ke server (pastikan ukuran maks. 2048 KB atau jalankan ulang php artisan serve).',
        ];
    }
}
