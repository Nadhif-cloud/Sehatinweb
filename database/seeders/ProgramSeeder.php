<?php

namespace Database\Seeders;

use App\Models\Program;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class ProgramSeeder extends Seeder
{
    /**
     * Isi data awal program Sehatin sekaligus menyalin gambar contoh ke storage disk public.
     */
    public function run(): void
    {
        $items = [
            [
                'nama' => 'Program Olahraga',
                'deskripsi' => 'Rangkaian latihan untuk menjaga kebugaran tubuh.',
                'asset' => 'workout_routine_feature.jpg',
            ],
            [
                'nama' => 'Rekomendasi Menu Sehat',
                'deskripsi' => 'Pilihan resep sehat lengkap dengan bahan, kalori, dan waktu memasak.',
                'asset' => 'healthy_food_feature.jpg',
            ],
            [
                'nama' => 'Kalkulator BMI',
                'deskripsi' => 'Hitung indeks massa tubuh berdasarkan tinggi dan berat badan.',
                'asset' => 'bmi_calculator_feature.jpg',
            ],
            [
                'nama' => 'Agenda Harian',
                'deskripsi' => 'Rencana aktivitas harian untuk membantu membangun kebiasaan sehat.',
                'asset' => 'daily_plan_feature.jpg',
            ],
        ];

        foreach ($items as $item) {
            // Salin gambar bawaan Sehatin ke storage/app/public/programs agar memiliki path storage nyata.
            $relativePath = 'programs/'.$item['asset'];
            $sourceFile = public_path('assets/'.$item['asset']);

            if (is_file($sourceFile) && ! Storage::disk('public')->exists($relativePath)) {
                Storage::disk('public')->put($relativePath, file_get_contents($sourceFile));
            }

            $program = Program::firstOrCreate(
                ['nama' => $item['nama']],
                [
                    'deskripsi' => $item['deskripsi'],
                    'image' => is_file($sourceFile) ? $relativePath : null,
                ],
            );

            // Lengkapi kolom image pada data lama yang belum memiliki gambar.
            if ($program->image === null && is_file($sourceFile)) {
                $program->update(['image' => $relativePath]);
            }
        }
    }
}
