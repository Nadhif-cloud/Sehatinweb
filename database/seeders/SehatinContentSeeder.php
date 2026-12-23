<?php

namespace Database\Seeders;

use App\Models\BmiHistory;
use App\Models\CalorieHistory;
use App\Models\Exercise;
use App\Models\Recipe;
use App\Models\User;
use App\Models\UserFavorite;
use App\Models\WaterLog;
use App\Models\WorkoutSession;
use Illuminate\Database\Seeder;

class SehatinContentSeeder extends Seeder
{
    public function run(): void
    {
        $exercises = [
            // Senin (1) - Kekuatan Tubuh Bagian Atas
            [
                'slug' => 'latihan-kekuatan-tubuh-bagian-atas',
                'name' => 'Latihan Kekuatan Tubuh Bagian Atas',
                'category' => 'Kekuatan',
                'difficulty' => 'Menengah',
                'level' => 'menengah',
                'dampak' => 'low_impact',
                'fokus' => 'kekuatan',
                'hindari_untuk' => ['bahu', 'punggung', 'pergelangan'],
                'duration_minutes' => 30,
                'calories_burned' => 240,
                'day_of_week' => 1,
                'plan_name' => 'Kekuatan Tubuh Bagian Atas',
                'plan_description' => 'Fokus membangun daya tahan otot dada, bahu, punggung atas, dan lengan menggunakan ritme terkontrol.',
                'sets' => '4 Set',
                'reps' => '10–12 Repetisi',
                'description' => 'Program 30 menit untuk memperkuat otot dada, punggung, bahu, dan lengan dengan dumbbell ringan maupun resistance band di rumah.',
                'steps' => [
                    'Pemanasan rotasi bahu dan peregangan dada selama 4 menit.',
                    'Lakukan Dumbbell Floor Press 4 set x 12 repetisi dengan jeda istirahat 45 detik.',
                    'Lanjutkan dengan Bent-Over Dumbbell Row 4 set x 12 repetisi sambil menjaga punggung tetap netral.',
                    'Tutup sesi dengan Shoulder Press dan peregangan lengan atas selama 5 menit.',
                ],
                'image_url' => 'assets/catalog/exercise-hiit-strength.jpg',
            ],
            [
                'slug' => 'push-up-incline-triceps-dip',
                'name' => 'Push-Up Incline & Triceps Dip',
                'category' => 'Kekuatan',
                'difficulty' => 'Pemula',
                'level' => 'pemula',
                'dampak' => 'low_impact',
                'fokus' => 'kekuatan',
                'hindari_untuk' => ['bahu', 'pergelangan'],
                'duration_minutes' => 15,
                'calories_burned' => 135,
                'day_of_week' => 1,
                'plan_name' => 'Kekuatan Tubuh Bagian Atas',
                'plan_description' => 'Fokus membangun daya tahan otot dada, bahu, punggung atas, dan lengan menggunakan ritme terkontrol.',
                'sets' => '3 Set',
                'reps' => '12–15 Repetisi',
                'description' => 'Rangkaian gerakan berat badan ramah pemula untuk melatih otot dada depan, bahu, dan trisep secara bertahap tanpa beban tambahan.',
                'steps' => [
                    'Letakkan kedua tangan pada permukaan kokoh setinggi pinggang.',
                    'Turunkan dada perlahan hingga hampir menyentuh tumpuan lalu dorong kembali dengan napas teratur.',
                    'Lanjutkan dengan Bench Triceps Dip 3 set x 12 repetisi dengan tempo terkendali.',
                ],
                'image_url' => 'assets/catalog/exercise-hiit-cardio.jpg',
            ],

            // Selasa (2) - Kardio HIIT Pembakar Lemak
            [
                'slug' => 'latihan-kardio-hiit-20-menit',
                'name' => 'Latihan Kardio HIIT 20 Menit',
                'category' => 'Kardio',
                'difficulty' => 'Menengah',
                'level' => 'menengah',
                'dampak' => 'high_impact',
                'fokus' => 'kardio',
                'hindari_untuk' => ['lutut', 'punggung', 'pergelangan'],
                'duration_minutes' => 20,
                'calories_burned' => 280,
                'day_of_week' => 2,
                'plan_name' => 'Kardio HIIT Pembakar Lemak',
                'plan_description' => 'Interval intensitas tinggi singkat untuk meningkatkan kapasitas jantung, stamina, dan pembakaran kalori optimal.',
                'sets' => '4 Ronde',
                'reps' => '40 dtk kerja / 20 dtk jeda',
                'description' => 'Sesi HIIT singkat namun efektif untuk membakar kalori maksimal, memacu metabolisme, dan melatih ketahanan kardiovaskular.',
                'steps' => [
                    'Pemanasan dinamis high-knees ringan dan arm circles selama 3 menit.',
                    'Eksekusi sirkuit Squat Jump, Burpee modifikasi, dan Fast Feet masing-masing 40 detik.',
                    'Istirahat aktif 20 detik antar gerakan dan 60 detik antar ronde.',
                    'Pendinginan jalan di tempat dan pernapasan dalam selama 3 menit.',
                ],
                'image_url' => 'assets/catalog/exercise-hiit-cardio.jpg',
            ],
            [
                'slug' => 'jumping-jacks-mountain-climbers',
                'name' => 'Jumping Jacks & Mountain Climbers',
                'category' => 'Kardio',
                'difficulty' => 'Pemula',
                'level' => 'pemula',
                'dampak' => 'high_impact',
                'fokus' => 'kardio',
                'hindari_untuk' => ['lutut', 'pergelangan', 'bahu'],
                'duration_minutes' => 15,
                'calories_burned' => 190,
                'day_of_week' => 2,
                'plan_name' => 'Kardio HIIT Pembakar Lemak',
                'plan_description' => 'Interval intensitas tinggi singkat untuk meningkatkan kapasitas jantung, stamina, dan pembakaran kalori optimal.',
                'sets' => '3 Ronde',
                'reps' => '45 Detik per Gerakan',
                'description' => 'Kombinasi kardio cepat yang aman dilakukan di ruangan terbatas untuk memompa denyut jantung dan mengaktifkan otot inti.',
                'steps' => [
                    'Mulai dengan Jumping Jacks ritmis selama 45 detik sambil mendarat lembut di ujung kaki.',
                    'Ambil posisi plank tinggi lalu tarik lutut bergantian ke arah dada (Mountain Climbers).',
                    'Ulangi selama 3 ronde dengan jeda hidrasi 30 detik.',
                ],
                'image_url' => 'assets/catalog/exercise-hiit-strength.jpg',
            ],

            // Rabu (3) - Yoga & Mobilitas Pagi
            [
                'slug' => 'yoga-flow-pagi-hari',
                'name' => 'Yoga Flow Pagi Hari',
                'category' => 'Fleksibilitas',
                'difficulty' => 'Pemula',
                'level' => 'pemula',
                'dampak' => 'low_impact',
                'fokus' => 'fleksibilitas',
                'hindari_untuk' => ['pergelangan'],
                'duration_minutes' => 25,
                'calories_burned' => 140,
                'day_of_week' => 3,
                'plan_name' => 'Yoga & Mobilitas Pagi',
                'plan_description' => 'Rangkaian aliran vinyasa untuk memulihkan otot, meningkatkan kelenturan sendi, dan menenangkan fokus pikiran.',
                'sets' => '1 Alur Penuh',
                'reps' => '25 Menit Mengalir',
                'description' => 'Awali hari dengan sesi yoga vinyasa yang lembut untuk meningkatkan fleksibilitas, keseimbangan postur, dan ketenangan pikiran.',
                'steps' => [
                    'Duduk bersila dan atur pernapasan diafragma selama 2 menit.',
                    'Lakukan 5 siklus Cat-Cow dan Downward Facing Dog untuk melonggarkan tulang belakang.',
                    'Alirkan Sun Salutation A & B secara perlahan mengikuti tarikan dan embusan napas.',
                    'Akhiri dengan pose Child’s Pose dan Savasana singkat.',
                ],
                'image_url' => 'assets/catalog/exercise-yoga-flow.jpg',
            ],
            [
                'slug' => 'peregangan-tulang-belakang-bahu',
                'name' => 'Peregangan Tulang Belakang & Bahu',
                'category' => 'Fleksibilitas',
                'difficulty' => 'Pemula',
                'level' => 'pemula',
                'dampak' => 'low_impact',
                'fokus' => 'fleksibilitas',
                'hindari_untuk' => [],
                'duration_minutes' => 15,
                'calories_burned' => 85,
                'day_of_week' => 3,
                'plan_name' => 'Yoga & Mobilitas Pagi',
                'plan_description' => 'Rangkaian aliran vinyasa untuk memulihkan otot, meningkatkan kelenturan sendi, dan menenangkan fokus pikiran.',
                'sets' => '2 Set',
                'reps' => '60 Detik per Pose',
                'description' => 'Sangat ideal bagi pekerja atau mahasiswa yang sering duduk lama di depan layar untuk melepaskan ketegangan leher dan punggung.',
                'steps' => [
                    'Lakukan Thread-the-Needle di matras selama 60 detik di setiap sisi.',
                    'Lanjutkan dengan Thoracic Open Book untuk membuka rongga dada.',
                    'Tutup dengan Seated Forward Fold untuk peregangan hamstring lembut.',
                ],
                'image_url' => 'assets/catalog/exercise-yoga-flow.jpg',
            ],

            // Kamis (4) - Kekuatan Tubuh Bagian Bawah
            [
                'slug' => 'squat-reverse-lunge-dinamis',
                'name' => 'Squat & Reverse Lunge Dinamis',
                'category' => 'Kekuatan',
                'difficulty' => 'Menengah',
                'level' => 'menengah',
                'dampak' => 'low_impact',
                'fokus' => 'kekuatan',
                'hindari_untuk' => ['lutut'],
                'duration_minutes' => 25,
                'calories_burned' => 230,
                'day_of_week' => 4,
                'plan_name' => 'Kekuatan Tubuh Bagian Bawah',
                'plan_description' => 'Memperkuat otot paha, pinggul, dan stabilitas lutut guna mendukung postur serta aktivitas harian.',
                'sets' => '4 Set',
                'reps' => '12–15 Repetisi',
                'description' => 'Kombinasi gerakan fungsional tubuh bagian bawah untuk melatih otot quadriceps, hamstring, dan glutes secara seimbang.',
                'steps' => [
                    'Buka kaki selebar bahu, turunkan pinggul ke belakang layaknya duduk di kursi (Bodyweight Squat).',
                    'Pastikan lutut sejajar dengan arah jari kaki dan dada tetap tegak.',
                    'Lanjutkan dengan Reverse Lunge bergantian kanan dan kiri 12 repetisi per sisi.',
                ],
                'image_url' => 'assets/catalog/exercise-hiit-strength.jpg',
            ],
            [
                'slug' => 'glute-bridge-calf-raises',
                'name' => 'Glute Bridge & Calf Raises',
                'category' => 'Kekuatan',
                'difficulty' => 'Pemula',
                'level' => 'pemula',
                'dampak' => 'low_impact',
                'fokus' => 'kekuatan',
                'hindari_untuk' => [],
                'duration_minutes' => 18,
                'calories_burned' => 145,
                'day_of_week' => 4,
                'plan_name' => 'Kekuatan Tubuh Bagian Bawah',
                'plan_description' => 'Memperkuat otot paha, pinggul, dan stabilitas lutut guna mendukung postur serta aktivitas harian.',
                'sets' => '3 Set',
                'reps' => '15–20 Repetisi',
                'description' => 'Latihan isolasi rendah benturan untuk mengaktifkan otot pinggul bagian belakang dan memperkuat pergelangan kaki.',
                'steps' => [
                    'Berbaring telentang dengan lutut ditekuk, angkat pinggul ke atas sambil kencangkan glutes selama 2 detik.',
                    'Turunkan perlahan dan ulangi 15 repetisi.',
                    'Berdiri tegak dan lakukan Standing Calf Raises 20 repetisi dengan tempo terkontrol.',
                ],
                'image_url' => 'assets/catalog/exercise-hiit-cardio.jpg',
            ],

            // Jumat (5) - Penguatan Inti & Stabilitas
            [
                'slug' => 'core-plank-dead-bug-series',
                'name' => 'Core Plank & Dead Bug Series',
                'category' => 'Inti & Mobilitas',
                'difficulty' => 'Menengah',
                'level' => 'menengah',
                'dampak' => 'low_impact',
                'fokus' => 'kekuatan',
                'hindari_untuk' => ['bahu'],
                'duration_minutes' => 20,
                'calories_burned' => 175,
                'day_of_week' => 5,
                'plan_name' => 'Penguatan Inti & Stabilitas',
                'plan_description' => 'Melatih otot perut dalam, punggung bawah, serta keseimbangan inti demi postur tubuh yang prima.',
                'sets' => '3 Set',
                'reps' => '45–60 Detik',
                'description' => 'Latihan stabilitas inti terstruktur yang aman bagi tulang belakang dan sangat efektif membentuk kekuatan otot perut dalam.',
                'steps' => [
                    'Tahan posisi Forearm Plank selama 45 detik dengan tubuh membentuk satu garis lurus.',
                    'Berbaring telentang dan eksekusi Dead Bug bergantian tangan-kaki berlawanan 12 repetisi.',
                    'Tambahkan Side Plank 30 detik pada sisi kiri dan kanan.',
                ],
                'image_url' => 'assets/catalog/exercise-yoga-flow.jpg',
            ],
            [
                'slug' => 'pilates-pernapasan-kontrol-inti',
                'name' => 'Pilates Pernapasan & Kontrol Inti',
                'category' => 'Inti & Mobilitas',
                'difficulty' => 'Pemula',
                'level' => 'pemula',
                'dampak' => 'low_impact',
                'fokus' => 'fleksibilitas',
                'hindari_untuk' => [],
                'duration_minutes' => 22,
                'calories_burned' => 155,
                'day_of_week' => 5,
                'plan_name' => 'Penguatan Inti & Stabilitas',
                'plan_description' => 'Melatih otot perut dalam, punggung bawah, serta keseimbangan inti demi postur tubuh yang prima.',
                'sets' => '3 Set',
                'reps' => '12 Repetisi Perlahan',
                'description' => 'Metode latihan low-impact yang menyatukan pernapasan dalam, keseimbangan, dan kontrol presisi otot tubuh.',
                'steps' => [
                    'Aktifkan otot perut dalam saat mengembuskan napas perlahan.',
                    'Lakukan Pelvic Curl, Hundred prep, dan Single Leg Stretch dengan tempo mulus.',
                    'Akhiri dengan peregangan Spine Twist untuk melemaskan pinggang.',
                ],
                'image_url' => 'assets/catalog/exercise-yoga-flow.jpg',
            ],

            // Sabtu (6) - Full Body Conditioning
            [
                'slug' => 'sirkuit-full-body-tanpa-alat',
                'name' => 'Sirkuit Full Body Tanpa Alat',
                'category' => 'Kardio',
                'difficulty' => 'Lanjutan',
                'level' => 'lanjut',
                'dampak' => 'high_impact',
                'fokus' => 'kardio',
                'hindari_untuk' => ['lutut', 'punggung', 'bahu', 'pergelangan'],
                'duration_minutes' => 30,
                'calories_burned' => 320,
                'day_of_week' => 6,
                'plan_name' => 'Full Body Conditioning',
                'plan_description' => 'Tantangan kebugaran menyeluruh akhir pekan yang memadukan kekuatan, kardio, dan kelincahan tubuh.',
                'sets' => '4 Ronde',
                'reps' => '12 Repetisi / Gerakan',
                'description' => 'Program sirkuit dinamis yang melibatkan seluruh kelompok otot utama dalam satu sesi padat penuh energi.',
                'steps' => [
                    'Rangkaian 1 ronde terdiri dari: 12 Jump Squat, 12 Push-Up, 20 Mountain Climbers, dan 12 Alternating Lunges.',
                    'Istirahat 60 detik setelah menyelesaikan satu ronde penuh.',
                    'Selesaikan 4 ronde dengan teknik yang tetap rapi dan aman.',
                ],
                'image_url' => 'assets/catalog/exercise-hiit-strength.jpg',
            ],
            [
                'slug' => 'pendinginan-relaksasi-pernapasan',
                'name' => 'Pendinginan & Relaksasi Pernapasan',
                'category' => 'Fleksibilitas',
                'difficulty' => 'Pemula',
                'level' => 'pemula',
                'dampak' => 'low_impact',
                'fokus' => 'fleksibilitas',
                'hindari_untuk' => [],
                'duration_minutes' => 12,
                'calories_burned' => 65,
                'day_of_week' => 6,
                'plan_name' => 'Full Body Conditioning',
                'plan_description' => 'Tantangan kebugaran menyeluruh akhir pekan yang memadukan kekuatan, kardio, dan kelincahan tubuh.',
                'sets' => '1 Sesi',
                'reps' => '12 Menit',
                'description' => 'Bantu tubuh menurunkan detak jantung secara bertahap dan mempercepat pemulihan otot menjelang hari istirahat Minggu.',
                'steps' => [
                    'Peregangan paha depan, hamstring, dan betis masing-masing 45 detik per sisi.',
                    'Peregangan dada dan bahu dengan kedua tangan saling mengait di belakang punggung.',
                    'Tutup dengan teknik pernapasan kotak 4-4-4-4 selama 3 menit.',
                ],
                'image_url' => 'assets/catalog/exercise-yoga-flow.jpg',
            ],
        ];

        foreach ($exercises as $item) {
            Exercise::query()->updateOrCreate(['slug' => $item['slug']], $item);
        }

        $recipes = [
            [
                'slug' => 'smoothie-bowl-buah-naga-berry',
                'name' => 'Smoothie Bowl Buah Naga & Berry',
                'category' => 'Sarapan',
                'kategori_diet' => ['vegetarian', 'rendah_kalori'],
                'alergen' => ['kacang', 'gluten'],
                'description' => 'Energi pagi dengan smoothie bowl kaya antioksidan, topping granola renyah, biji chia, dan irisan buah segar.',
                'prep_time_minutes' => 10,
                'calories' => 320,
                'protein_g' => 12,
                'carbs_g' => 48,
                'fat_g' => 9,
                'ingredients' => [
                    '150 gram buah naga merah beku, potong dadu',
                    '1 buah pisang matang beku',
                    '60 gram campuran stroberi dan bluberi',
                    '100 ml susu almond tanpa pemanis',
                    '2 sdm granola panggang rendah gula',
                    '1 sdm biji chia & potongan kiwi segar untuk topping',
                ],
                'instructions' => [
                    'Masukkan buah naga beku, pisang, berry, dan susu almond ke dalam blender.',
                    'Haluskan hingga tekstur lembut dan kental menyerupai sorbet.',
                    'Tuang ke dalam mangkuk saji lalu ratakan permukaannya.',
                    'Tata granola, biji chia, dan irisan buah segar di atasnya, lalu sajikan segera.',
                ],
                'image_url' => 'assets/catalog/recipe-smoothie-bowl.jpg',
            ],
            [
                'slug' => 'salmon-panggang-asparagus-lemon',
                'name' => 'Salmon Panggang Asparagus Lemon',
                'category' => 'Makan Malam',
                'kategori_diet' => ['bebas', 'tinggi_protein'],
                'alergen' => ['seafood'],
                'description' => 'Hidangan utama lezat kaya protein dan omega-3, fillet salmon dipanggang bersama asparagus segar dan aroma lemon dill.',
                'prep_time_minutes' => 25,
                'calories' => 460,
                'protein_g' => 38,
                'carbs_g' => 18,
                'fat_g' => 24,
                'ingredients' => [
                    '180 gram fillet salmon segar',
                    '120 gram asparagus hijau, potong bagian pangkalnya',
                    '1 sdm minyak zaitun extra virgin',
                    '1/2 buah lemon, iris tipis & ambil air perasannya',
                    '2 siung bawang putih cincang halus',
                    'Sejumput garam laut, lada hitam, dan daun dill segar',
                ],
                'instructions' => [
                    'Panaskan oven pada suhu 200°C atau siapkan wajan panggang anti lengket.',
                    'Lumuri salmon dan asparagus dengan minyak zaitun, bawang putih, garam, lada, dan perasan lemon.',
                    'Panggang salmon selama 12–15 menit hingga bagian luar keemasan dan daging mudah terkelupas.',
                    'Sajikan hangat bersama asparagus panggang, irisan lemon, dan taburan daun dill.',
                ],
                'image_url' => 'assets/catalog/recipe-salmon-asparagus.jpg',
            ],
            [
                'slug' => 'salad-chickpea-alpukat-segar',
                'name' => 'Salad Chickpea & Alpukat Segar',
                'category' => 'Makan Siang',
                'kategori_diet' => ['vegetarian', 'tinggi_protein'],
                'alergen' => ['kacang'],
                'description' => 'Salad ringan namun mengenyangkan, paduan kacang arab kaya serat, alpukat lembut, tomat ceri, dan dressing madu mustard.',
                'prep_time_minutes' => 15,
                'calories' => 380,
                'protein_g' => 15,
                'carbs_g' => 34,
                'fat_g' => 21,
                'ingredients' => [
                    '150 gram kacang arab (chickpea) rebus, tiriskan',
                    '1 buah alpukat matang, potong dadu',
                    '100 gram tomat ceri, belah dua',
                    '1/2 mentimun jepang, potong dadu kecil',
                    '1 sdm minyak zaitun, 1 sdt madu, dan 1 sdt perasan lemon',
                    'Daun peterseli segar, garam, dan lada hitam secukupnya',
                ],
                'instructions' => [
                    'Campurkan kacang arab, tomat ceri, mentimun, dan daun peterseli dalam mangkuk besar.',
                    'Kocok minyak zaitun, madu, perasan lemon, garam, dan lada untuk membuat saus dressing.',
                    'Masukkan potongan alpukat lalu siram dengan saus dressing.',
                    'Aduk perlahan agar alpukat tetap utuh, kemudian sajikan dalam keadaan segar.',
                ],
                'image_url' => 'assets/catalog/recipe-avocado-salad.jpg',
            ],
            [
                'slug' => 'salad-sayuran-mediterania-segar',
                'name' => 'Salad Sayuran Mediterania Segar',
                'category' => 'Makan Siang',
                'kategori_diet' => ['vegetarian', 'rendah_kalori'],
                'alergen' => ['susu'],
                'description' => 'Kombinasi sayuran renyah, buah zaitun, keju feta rendah lemak, dan dressing lemon herb. Sempurna untuk makan siang ringan.',
                'prep_time_minutes' => 12,
                'calories' => 310,
                'protein_g' => 12,
                'carbs_g' => 26,
                'fat_g' => 17,
                'ingredients' => [
                    '100 gram selada romaine dan bayam muda segar',
                    '80 gram tomat ceri dan 1/2 paprika merah iris tipis',
                    '35 gram keju feta, potong dadu',
                    '30 gram buah zaitun hitam tanpa biji',
                    '1 sdm minyak zaitun, 1/2 sdt oregano kering, dan air lemon',
                ],
                'instructions' => [
                    'Cuci bersih semua sayuran hijau lalu keringkan agar teksturnya tetap renyah.',
                    'Tata sayuran, tomat ceri, paprika, zaitun, dan keju feta di mangkuk saji.',
                    'Campurkan minyak zaitun, air lemon, dan oregano lalu tuangkan merata sebelum dinikmati.',
                ],
                'image_url' => 'assets/catalog/recipe-mediterranean-salad.jpg',
            ],
            [
                'slug' => 'smoothie-mangga-bayam-energi',
                'name' => 'Smoothie Mangga & Bayam Penuh Energi',
                'category' => 'Sarapan',
                'kategori_diet' => ['vegetarian', 'rendah_kalori'],
                'alergen' => [],
                'description' => 'Boost energi pagi Anda dengan smoothie hijau kaya vitamin, paduan mangga manis tropis dan bayam segar yang lembut.',
                'prep_time_minutes' => 8,
                'calories' => 245,
                'protein_g' => 9,
                'carbs_g' => 42,
                'fat_g' => 5,
                'ingredients' => [
                    '150 gram daging mangga manis matang',
                    '1 genggam penuh daun bayam muda segar',
                    '150 ml air kelapa murni atau susu oat',
                    '1 sdt biji rami (flaxseed)',
                    'Es batu secukupnya',
                ],
                'instructions' => [
                    'Blender bayam dan air kelapa terlebih dahulu hingga benar-benar halus.',
                    'Tambahkan potongan mangga, flaxseed, dan es batu lalu proses hingga lembut.',
                    'Tuang ke dalam gelas tinggi, hias dengan potongan mangga segar, dan nikmati dingin.',
                ],
                'image_url' => 'assets/catalog/recipe-mango-smoothie.jpg',
            ],
            [
                'slug' => 'oatmeal-chia-pisang-kayu-manis',
                'name' => 'Oatmeal Chia Pisang Kayu Manis',
                'category' => 'Sarapan',
                'kategori_diet' => ['vegetarian', 'rendah_kalori'],
                'alergen' => ['kacang', 'susu', 'gluten'],
                'description' => 'Sarapan karbohidrat kompleks yang menjaga rasa kenyang lebih lama dengan aroma kayu manis hangat dan potongan almond.',
                'prep_time_minutes' => 10,
                'calories' => 340,
                'protein_g' => 14,
                'carbs_g' => 52,
                'fat_g' => 8,
                'ingredients' => [
                    '50 gram rolled oats utuh',
                    '200 ml susu rendah lemak atau susu kedelai',
                    '1 sdm biji chia',
                    '1 buah pisang, iris serong',
                    '1/2 sdt kayu manis bubuk dan 1 sdm irisan almond panggang',
                ],
                'instructions' => [
                    'Masak rolled oats bersama susu dan biji chia di api kecil selama 5–6 menit sambil diaduk.',
                    'Taburkan kayu manis bubuk saat tekstur sudah creamy.',
                    'Sajikan hangat dalam mangkuk dengan topping irisan pisang dan almond panggang.',
                ],
                'image_url' => 'assets/catalog/recipe-smoothie-bowl.jpg',
            ],
            [
                'slug' => 'dada-ayam-herbal-quinoa-hangat',
                'name' => 'Dada Ayam Herbal & Quinoa Hangat',
                'category' => 'Makan Malam',
                'kategori_diet' => ['bebas', 'tinggi_protein'],
                'alergen' => [],
                'description' => 'Menu pemulihan otot tinggi protein lengkap dengan quinoa pulen, brokoli kukus, dan marinasi rempah rosemary.',
                'prep_time_minutes' => 22,
                'calories' => 440,
                'protein_g' => 42,
                'carbs_g' => 36,
                'fat_g' => 12,
                'ingredients' => [
                    '160 gram fillet dada ayam tanpa kulit',
                    '80 gram quinoa matang',
                    '100 gram brokoli dan wortel kukus',
                    '1 sdt minyak zaitun, rosemary, bawang putih bubuk, dan lada',
                ],
                'instructions' => [
                    'Bumbui dada ayam dengan minyak zaitun, rosemary, bawang putih, garam, dan lada selama 10 menit.',
                    'Panggang di wajan panas 5–6 menit per sisi hingga matang sempurna dan juicy.',
                    'Iris serong dada ayam lalu sajikan di atas quinoa hangat dan sayuran kukus.',
                ],
                'image_url' => 'assets/catalog/recipe-salmon-asparagus.jpg',
            ],
            [
                'slug' => 'parfait-yogurt-yunani-madu-granola',
                'name' => 'Parfait Yogurt Yunani & Madu Granola',
                'category' => 'Camilan',
                'kategori_diet' => ['vegetarian', 'rendah_kalori', 'tinggi_protein'],
                'alergen' => ['susu', 'gluten'],
                'description' => 'Camilan sore tinggi protein dan probiotik untuk menahan rasa lapar tanpa lonjakan gula berlebih.',
                'prep_time_minutes' => 5,
                'calories' => 210,
                'protein_g' => 16,
                'carbs_g' => 24,
                'fat_g' => 6,
                'ingredients' => [
                    '150 gram Greek yogurt tawar rendah lemak',
                    '2 sdm granola oat panggang',
                    '1 sdt madu murni',
                    '50 gram potongan buah berry atau mangga segar',
                ],
                'instructions' => [
                    'Susun lapisan Greek yogurt di dasar gelas saji.',
                    'Tambahkan potongan buah segar dan taburan granola di lapisan tengah.',
                    'Ulangi lapisan yogurt dan beri tetesan madu murni di atasnya sebelum dinikmati.',
                ],
                'image_url' => 'assets/catalog/recipe-mango-smoothie.jpg',
            ],
        ];

        foreach ($recipes as $item) {
            Recipe::query()->updateOrCreate(['slug' => $item['slug']], $item);
        }

        // Seed sample histories, hydration, workout streak & favorites for demo user
        $demoUser = User::query()->where('email', 'user@example.com')->first();
        if ($demoUser) {
            if ($demoUser->bmiHistories()->count() < 4) {
                $existingCount = $demoUser->bmiHistories()->count();
                if ($existingCount === 0) {
                    $samples = [
                        ['weight' => 71.0, 'height' => 170.0, 'bmi_value' => 24.6, 'category' => 'Berat Badan Ideal', 'days' => 28],
                        ['weight' => 68.8, 'height' => 170.0, 'bmi_value' => 23.8, 'category' => 'Berat Badan Ideal', 'days' => 19],
                        ['weight' => 67.0, 'height' => 170.0, 'bmi_value' => 23.2, 'category' => 'Berat Badan Ideal', 'days' => 10],
                        ['weight' => 65.0, 'height' => 170.0, 'bmi_value' => 22.5, 'category' => 'Berat Badan Ideal', 'days' => 2],
                    ];
                    foreach ($samples as $s) {
                        BmiHistory::query()->create([
                            'user_id' => $demoUser->id,
                            'weight' => $s['weight'],
                            'height' => $s['height'],
                            'bmi_value' => $s['bmi_value'],
                            'category' => $s['category'],
                            'created_at' => now()->subDays($s['days']),
                        ]);
                    }
                } elseif ($existingCount === 2) {
                    // Tambahkan 2 titik awal agar grafik tren BMI terlihat halus pada data lama
                    BmiHistory::query()->create([
                        'user_id' => $demoUser->id,
                        'weight' => 71.0,
                        'height' => 170.0,
                        'bmi_value' => 24.6,
                        'category' => 'Berat Badan Ideal',
                        'created_at' => now()->subDays(28),
                    ]);
                    BmiHistory::query()->create([
                        'user_id' => $demoUser->id,
                        'weight' => 68.8,
                        'height' => 170.0,
                        'bmi_value' => 23.8,
                        'category' => 'Berat Badan Ideal',
                        'created_at' => now()->subDays(19),
                    ]);
                }
            }

            WaterLog::query()->firstOrCreate(
                ['user_id' => $demoUser->id, 'log_date' => now()->toDateString()],
                ['glasses' => 5, 'target_glasses' => 8],
            );

            if ($demoUser->workoutSessions()->count() === 0) {
                $yoga = Exercise::query()->where('slug', 'yoga-flow-pagi-hari')->first();
                $hiit = Exercise::query()->where('slug', 'latihan-kardio-hiit-20-menit')->first();
                $upper = Exercise::query()->where('slug', 'latihan-kekuatan-tubuh-bagian-atas')->first();

                $seededWorkouts = [
                    [$upper, 2],
                    [$hiit, 1],
                    [$yoga, 0],
                ];
                foreach ($seededWorkouts as [$ex, $daysAgo]) {
                    if ($ex) {
                        WorkoutSession::query()->create([
                            'user_id' => $demoUser->id,
                            'exercise_id' => $ex->id,
                            'duration_minutes' => $ex->duration_minutes,
                            'calories_burned' => $ex->calories_burned,
                            'completed_at' => now()->subDays($daysAgo)->subHours(2),
                        ]);
                    }
                }
            }

            if ($demoUser->calorieHistories()->count() === 0) {
                CalorieHistory::query()->create([
                    'user_id' => $demoUser->id,
                    'age' => 22,
                    'gender' => 'male',
                    'weight_kg' => 65.0,
                    'height_cm' => 170.0,
                    'activity_level' => 1.55,
                    'bmr' => 1608,
                    'tdee' => 2492,
                    'created_at' => now()->subDays(1),
                ]);
            }

            if ($demoUser->favorites()->count() === 0) {
                $firstExercise = Exercise::query()->where('slug', 'yoga-flow-pagi-hari')->first();
                $firstRecipe = Recipe::query()->where('slug', 'smoothie-bowl-buah-naga-berry')->first();
                $secondRecipe = Recipe::query()->where('slug', 'salmon-panggang-asparagus-lemon')->first();

                if ($firstExercise) {
                    UserFavorite::query()->firstOrCreate([
                        'user_id' => $demoUser->id,
                        'exercise_id' => $firstExercise->id,
                    ]);
                }
                if ($firstRecipe) {
                    UserFavorite::query()->firstOrCreate([
                        'user_id' => $demoUser->id,
                        'recipe_id' => $firstRecipe->id,
                    ]);
                }
                if ($secondRecipe) {
                    UserFavorite::query()->firstOrCreate([
                        'user_id' => $demoUser->id,
                        'recipe_id' => $secondRecipe->id,
                    ]);
                }
            }
        }
    }
}
