<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProgramRequest extends FormRequest
{
    /**
     * Izinkan request pembaruan data program.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Task 03 (Week 12): Validasi perubahan data; file gambar baru bersifat opsional saat edit,
     * namun jika dikirim wajib berupa image dan maksimal 2048 KB.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100'],
            'deskripsi' => ['required', 'string'],
            'image' => ['nullable', 'image', 'max:2048'],
        ];
    }

    /**
     * Pesan validasi berbahasa Indonesia untuk form edit program.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama program wajib diisi.',
            'nama.max' => 'Nama program maksimal 100 karakter.',
            'deskripsi.required' => 'Deskripsi program wajib diisi.',
            'image.image' => 'File pengganti harus berupa gambar yang valid (JPG, PNG, WEBP, GIF, atau SVG).',
            'image.max' => 'Ukuran file gambar maksimal 2048 KB (2 MB).',
            'image.uploaded' => 'File gambar gagal diunggah ke server (pastikan ukuran maks. 2048 KB atau jalankan ulang php artisan serve).',
        ];
    }
}
