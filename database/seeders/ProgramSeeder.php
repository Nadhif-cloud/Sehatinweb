<?php

namespace Database\Seeders;

use App\Models\Program;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class ProgramSeeder extends Seeder
{
    /**
     * Isi katalog program resmi Sehatin beserta foto editorial konsisten di storage disk public.
     */
    public function run(): void
    {
        $items = [
            [
                'nama' => 'Program Latihan 7 Hari',
                'deskripsi' => 'Jadwal kebugaran terstruktur dari Senin hingga Minggu mencakup kekuatan, kardio HIIT, dan yoga flow lengkap dengan Live Timer.',
                'source' => 'catalog/exercise-hiit-strength.jpg',
                'target' => 'program-latihan-7-hari.jpg',
            ],
            [
                'nama' => 'Inspirasi Menu Sehat',
                'deskripsi' => 'Koleksi resep bergizi untuk sarapan, makan siang, makan malam, dan camilan lengkap dengan rincian kalori serta makronutrisi.',
                'source' => 'catalog/recipe-smoothie-bowl.jpg',
                'target' => 'inspirasi-menu-sehat.jpg',
            ],
            [
                'nama' => 'Analisis BMI & Kalori Harian',
                'deskripsi' => 'Pemantauan Indeks Massa Tubuh standar WHO, grafik tren progres berkala, serta estimasi kebutuhan kalori TDEE Mifflin-St Jeor.',
                'source' => 'catalog/recipe-avocado-salad.jpg',
                'target' => 'analisis-bmi-kalori.jpg',
            ],
            [
                'nama' => 'Yoga & Pemulihan Aktif',
                'deskripsi' => 'Rangkaian peregangan, vinyasa yoga pagi, dan kontrol pernapasan untuk menjaga fleksibilitas sendi serta pemulihan otot.',
                'source' => 'catalog/exercise-yoga-flow.jpg',
                'target' => 'yoga-pemulihan-aktif.jpg',
            ],
            [
                'nama' => 'Kardio HIIT & Pembakaran Lemak',
                'deskripsi' => 'Sesi interval 20 menit intensitas terukur untuk meningkatkan daya tahan jantung dan membakar kalori optimal di rumah.',
                'source' => 'catalog/exercise-hiit-cardio.jpg',
                'target' => 'kardio-hiit-fatburn.jpg',
            ],
        ];

        foreach ($items as $item) {
            $relativePath = 'programs/'.$item['target'];
            $sourceFile = public_path('assets/'.$item['source']);

            if (is_file($sourceFile)) {
                try {
                    Storage::disk('public')->put($relativePath, file_get_contents($sourceFile));
                } catch (\Throwable) {
                    // Runtime serverless dengan storage read-only akan dilayani lewat fallback route /storage.
                }
            }

            Program::query()->updateOrCreate(
                ['nama' => $item['nama']],
                [
                    'deskripsi' => $item['deskripsi'],
                    'image' => is_file($sourceFile) ? $relativePath : null,
                ],
            );
        }
    }
}
