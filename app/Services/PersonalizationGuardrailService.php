<?php

namespace App\Services;

use App\Http\Controllers\DashboardController;
use App\Models\BmiHistory;
use App\Models\CalorieHistory;
use App\Models\Exercise;
use App\Models\Recipe;
use App\Models\UserPersonalizationProfile;
use Illuminate\Support\Collection;

/**
 * Aturan keamanan (rule-based guardrail) personalisasi Sehatin.
 * Diterapkan dua kali: sebelum kandidat dikirim ke Gemini dan setelah jawaban Gemini diterima.
 */
class PersonalizationGuardrailService
{
    private const ALLERGY_KEYWORDS = [
        'kacang' => ['kacang', 'almond', 'chickpea', 'mete', 'kenari', 'walnut', 'peanut', 'hazelnut', 'pistachio'],
        'susu' => ['keju', 'feta', 'yogurt', 'yoghurt', 'susu rendah lemak', 'susu sapi', 'mentega', 'krim', 'dairy', 'milk'],
        'telur' => ['telur', 'egg'],
        'seafood' => ['seafood', 'salmon', 'ikan', 'udang', 'cumi', 'tuna', 'kerang', 'tongkol', 'cakalang'],
        'gluten' => ['gluten', 'gandum', 'terigu', 'roti', 'oat', 'oats', 'granola', 'pasta', 'mie'],
    ];

    /**
     * Saring daftar latihan agar 100% aman terhadap kondisi cedera pengguna.
     *
     * @param  Collection<int, Exercise>  $exercises
     * @return Collection<int, Exercise>
     */
    public function filterExercises(Collection $exercises, ?UserPersonalizationProfile $profile): Collection
    {
        $injuries = $profile?->activeInjuries() ?? [];

        if ($injuries === []) {
            return $exercises->values();
        }

        return $exercises
            ->filter(fn (Exercise $exercise) => $this->isExerciseSafe($exercise, $injuries))
            ->values();
    }

    /**
     * Cek apakah satu latihan aman untuk daftar cedera aktif pengguna.
     *
     * @param  array<int, string>  $injuries
     */
    public function isExerciseSafe(Exercise $exercise, array $injuries): bool
    {
        if ($injuries === []) {
            return true;
        }

        $dampak = strtolower((string) ($exercise->dampak ?? 'low_impact'));
        $hindari = array_map(
            fn ($item) => strtolower(trim((string) $item)),
            is_array($exercise->hindari_untuk) ? $exercise->hindari_untuk : [],
        );

        foreach ($injuries as $injury) {
            // Cedera lutut, punggung, atau lainnya: blokir semua latihan high_impact.
            if (in_array($injury, ['lutut', 'punggung', 'lainnya'], true) && $dampak === 'high_impact') {
                return false;
            }

            // Blokir latihan yang secara eksplisit melarang area cedera tersebut.
            if (in_array($injury, $hindari, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Saring daftar resep berdasarkan alergi dan preferensi diet pengguna.
     *
     * @param  Collection<int, Recipe>  $recipes
     * @return Collection<int, Recipe>
     */
    public function filterRecipes(Collection $recipes, ?UserPersonalizationProfile $profile): Collection
    {
        $allergies = $profile?->normalizedAllergies() ?? [];
        $preference = strtolower((string) ($profile?->preferensi_makan ?? 'bebas'));

        return $recipes
            ->filter(fn (Recipe $recipe) => $this->isRecipeSafe($recipe, $allergies, $preference))
            ->values();
    }

    /**
     * Cek apakah satu resep bebas dari alergen pengguna dan sesuai aturan vegetarian.
     *
     * @param  array<int, string>  $allergies
     */
    public function isRecipeSafe(Recipe $recipe, array $allergies, string $preference = 'bebas'): bool
    {
        $dietTags = array_map(
            fn ($tag) => strtolower(trim((string) $tag)),
            is_array($recipe->kategori_diet) ? $recipe->kategori_diet : [],
        );

        // Aturan wajib: pengguna vegetarian hanya boleh menerima resep berlabel vegetarian.
        if ($preference === 'vegetarian' && ! in_array('vegetarian', $dietTags, true)) {
            return false;
        }

        if ($allergies === []) {
            return true;
        }

        $recipeAllergens = array_map(
            fn ($tag) => strtolower(trim((string) $tag)),
            is_array($recipe->alergen) ? $recipe->alergen : [],
        );

        $ingredientsText = strtolower(implode(' ', array_merge(
            [$recipe->name, $recipe->description],
            is_array($recipe->ingredients) ? $recipe->ingredients : [],
        )));

        foreach ($allergies as $allergy) {
            if (in_array($allergy, $recipeAllergens, true)) {
                return false;
            }

            $keywords = self::ALLERGY_KEYWORDS[$allergy] ?? [$allergy];
            foreach ($keywords as $keyword) {
                if ($keyword !== '' && str_contains($ingredientsText, $keyword)) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Hitung target kalori harian berdasarkan TDEE terakhir dan tujuan profil pengguna.
     */
    public function computeTargetCalories(
        ?UserPersonalizationProfile $profile,
        ?CalorieHistory $latestCalorie,
        ?BmiHistory $latestBmi,
    ): int {
        $baseTdee = $latestCalorie ? (int) $latestCalorie->tdee : 2100;
        $tujuan = $profile?->tujuan;

        if (! $tujuan && $latestBmi) {
            $tujuan = match ($latestBmi->category) {
                'Berat Badan Berlebih', 'Obesitas' => 'turun_berat',
                'Berat Badan Kurang' => 'naik_massa_otot',
                default => 'jaga_kebugaran',
            };
        }

        return match ($tujuan) {
            'turun_berat' => max(1300, $baseTdee - 350),
            'naik_massa_otot' => min(4200, $baseTdee + 300),
            default => $baseTdee,
        };
    }

    /**
     * Ringkasan aturan keamanan aktif untuk ditampilkan secara transparan kepada pengguna.
     */
    public function buildSafetyNote(?UserPersonalizationProfile $profile): string
    {
        $parts = [];
        $injuries = $profile?->activeInjuries() ?? [];
        $allergies = $profile?->normalizedAllergies() ?? [];
        $preference = (string) ($profile?->preferensi_makan ?? '');

        if ($injuries !== []) {
            $labels = array_map(
                fn (string $key) => UserPersonalizationProfile::CEDERA_OPTIONS[$key] ?? ucfirst($key),
                $injuries,
            );
            $parts[] = 'Latihan berdampak tinggi atau berisiko pada '.implode(', ', $labels).' telah diblokir otomatis';
        }

        if ($allergies !== []) {
            $parts[] = 'Resep yang mengandung alergen ('.implode(', ', $allergies).') telah disaring keluar';
        }

        if ($preference === 'vegetarian') {
            $parts[] = 'Hanya menu vegetarian yang disertakan';
        } elseif ($preference === 'rendah_kalori') {
            $parts[] = 'Menu diprioritaskan pada pilihan kalori terkontrol';
        } elseif ($preference === 'tinggi_protein') {
            $parts[] = 'Menu diprioritaskan pada asupan protein lebih tinggi';
        }

        if ($parts === []) {
            return 'Seluruh rekomendasi berasal dari katalog Sehatin yang tervalidasi. Lakukan pemanasan 5 menit sebelum mulai dan sesuaikan intensitas dengan kenyamanan tubuh.';
        }

        return implode('. ', $parts).'.';
    }

    /**
     * Validasi tahap kedua terhadap output JSON dari Gemini:
     * hanya ID yang benar-benar ada di kandidat lolos guardrail yang diterima.
     *
     * @param  array<string, mixed>  $decoded
     * @param  Collection<int, Exercise>  $safeExercises
     * @param  Collection<int, Recipe>  $safeRecipes
     * @return array<string, mixed>|null
     */
    public function validateAiPayload(
        array $decoded,
        Collection $safeExercises,
        Collection $safeRecipes,
        ?UserPersonalizationProfile $profile,
        int $expectedTargetCalories,
    ): ?array {
        $ringkasan = trim((string) ($decoded['ringkasan'] ?? ''));
        if ($ringkasan === '' || mb_strlen($ringkasan) < 15) {
            return null;
        }

        $safeExerciseMap = $safeExercises->keyBy('id');
        $safeRecipeMap = $safeRecipes->keyBy('id');
        $validDays = array_column(DashboardController::DAYS, 'name');

        $validatedExercises = [];
        $seenEx = [];
        if (is_array($decoded['latihan'] ?? null)) {
            foreach ($decoded['latihan'] as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $id = (int) ($item['id'] ?? 0);
                if ($id <= 0 || isset($seenEx[$id]) || ! $safeExerciseMap->has($id)) {
                    continue;
                }

                /** @var Exercise $exercise */
                $exercise = $safeExerciseMap->get($id);
                // Validasi ulang ganda terhadap aturan keamanan cedera.
                if (! $this->isExerciseSafe($exercise, $profile?->activeInjuries() ?? [])) {
                    continue;
                }

                $rawDay = trim((string) ($item['hari'] ?? ''));
                $dayName = in_array($rawDay, $validDays, true)
                    ? $rawDay
                    : (DashboardController::DAYS[$exercise->day_of_week]['name'] ?? 'Senin');

                $alasan = trim((string) ($item['alasan'] ?? ''));
                if ($alasan === '') {
                    $alasan = "Sesuai fokus {$exercise->fokus} dan aman untuk profil Anda.";
                }

                $seenEx[$id] = true;
                $validatedExercises[] = [
                    'id' => $exercise->id,
                    'hari' => $dayName,
                    'alasan' => mb_substr($alasan, 0, 220),
                ];

                if (count($validatedExercises) >= 4) {
                    break;
                }
            }
        }

        $validatedRecipes = [];
        $seenRec = [];
        $allergies = $profile?->normalizedAllergies() ?? [];
        $preference = strtolower((string) ($profile?->preferensi_makan ?? 'bebas'));

        if (is_array($decoded['resep'] ?? null)) {
            foreach ($decoded['resep'] as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $id = (int) ($item['id'] ?? 0);
                if ($id <= 0 || isset($seenRec[$id]) || ! $safeRecipeMap->has($id)) {
                    continue;
                }

                /** @var Recipe $recipe */
                $recipe = $safeRecipeMap->get($id);
                // Validasi ulang ganda terhadap alergi dan diet vegetarian.
                if (! $this->isRecipeSafe($recipe, $allergies, $preference)) {
                    continue;
                }

                $alasan = trim((string) ($item['alasan'] ?? ''));
                if ($alasan === '') {
                    $alasan = "Cocok untuk kebutuhan nutrisi harian ({$recipe->calories} kkal, protein {$recipe->protein_g}g).";
                }

                $seenRec[$id] = true;
                $validatedRecipes[] = [
                    'id' => $recipe->id,
                    'alasan' => mb_substr($alasan, 0, 220),
                ];

                if (count($validatedRecipes) >= 4) {
                    break;
                }
            }
        }

        // Jika daftar kandidat aman tersedia tetapi AI tidak mengembalikan item valid, paksa retry / fallback.
        if ($safeExercises->isNotEmpty() && $validatedExercises === []) {
            return null;
        }
        if ($safeRecipes->isNotEmpty() && $validatedRecipes === []) {
            return null;
        }

        $rawCalories = (int) ($decoded['target_kalori'] ?? $expectedTargetCalories);
        $targetCalories = ($rawCalories >= 1100 && $rawCalories <= 4500)
            ? $rawCalories
            : $expectedTargetCalories;

        $aiSafetyNote = trim((string) ($decoded['catatan_keamanan'] ?? ''));
        $guardrailSummary = $this->buildSafetyNote($profile);
        $finalSafetyNote = $aiSafetyNote !== ''
            ? mb_substr($aiSafetyNote, 0, 260)
            : $guardrailSummary;

        // Pastikan informasi guardrail cedera/alergi tetap tercermin bila ada pembatasan aktif.
        if (($profile?->activeInjuries() ?? []) !== [] || ($profile?->normalizedAllergies() ?? []) !== [] || $preference === 'vegetarian') {
            $finalSafetyNote = $guardrailSummary;
        }

        return [
            'ringkasan' => mb_substr($ringkasan, 0, 500),
            'latihan' => $validatedExercises,
            'resep' => $validatedRecipes,
            'target_kalori' => $targetCalories,
            'catatan_keamanan' => $finalSafetyNote,
        ];
    }
}
