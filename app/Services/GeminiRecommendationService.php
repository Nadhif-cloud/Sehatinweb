<?php

namespace App\Services;

use App\Http\Controllers\DashboardController;
use App\Models\BmiHistory;
use App\Models\CalorieHistory;
use App\Models\Exercise;
use App\Models\PersonalRecommendation;
use App\Models\Recipe;
use App\Models\User;
use App\Models\UserPersonalizationProfile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use JsonException;

/**
 * Menyusun rekomendasi personal latihan & resep memakai API Gemini di backend,
 * divalidasi ganda oleh PersonalizationGuardrailService dengan fallback aturan otomatis.
 */
class GeminiRecommendationService
{
    public function __construct(
        private readonly PersonalizationGuardrailService $guardrail,
    ) {}

    /**
     * Hasilkan rekomendasi baru untuk user yang login lalu simpan ke database.
     */
    public function generateAndStore(User $user): PersonalRecommendation
    {
        /** @var UserPersonalizationProfile|null $profile */
        $profile = $user->personalizationProfile()->first();
        /** @var BmiHistory|null $latestBmi */
        $latestBmi = $user->bmiHistories()->first();
        /** @var CalorieHistory|null $latestCalorie */
        $latestCalorie = $user->calorieHistories()->first();

        $allExercises = Exercise::query()->orderBy('day_of_week')->orderBy('id')->get();
        $allRecipes = Recipe::query()->orderBy('id')->get();

        // Guardrail tahap 1: saring kandidat sebelum dikirim ke Gemini.
        $safeExercises = $this->guardrail->filterExercises($allExercises, $profile);
        $safeRecipes = $this->guardrail->filterRecipes($allRecipes, $profile);
        $targetCalories = $this->guardrail->computeTargetCalories($profile, $latestCalorie, $latestBmi);

        $apiKey = trim((string) config('services.gemini.api_key', ''));
        $model = trim((string) config('services.gemini.model', 'gemini-3.5-flash-lite')) ?: 'gemini-3.5-flash-lite';
        $timeout = max(5, (int) config('services.gemini.timeout', 20));

        $result = null;
        $source = 'fallback';
        $modelUsed = null;

        if ($apiKey !== '' && ($safeExercises->isNotEmpty() || $safeRecipes->isNotEmpty())) {
            $prompt = $this->buildPrompt($profile, $latestBmi, $latestCalorie, $targetCalories, $safeExercises, $safeRecipes);

            // Maksimal 2 percobaan (1 panggilan utama + 1 ulangan jika JSON tidak valid).
            for ($attempt = 1; $attempt <= 2; $attempt++) {
                $attemptPrompt = $attempt === 1
                    ? $prompt
                    : $prompt."\n\nPERINGATAN PENTING: Jawaban sebelumnya tidak sesuai format. Balas HANYA satu objek JSON valid tanpa markdown dan gunakan HANYA id yang ada di daftar kandidat.";

                $rawText = $this->callGeminiApi($apiKey, $model, $attemptPrompt, $timeout);
                if ($rawText === null) {
                    // Jika koneksi/HTTP gagal, hentikan segera dan gunakan fallback.
                    break;
                }

                $decoded = $this->parseJsonResponse($rawText);
                if ($decoded === null) {
                    continue;
                }

                // Guardrail tahap 2: validasi semua ID dan aturan keamanan setelah jawaban AI diterima.
                $validated = $this->guardrail->validateAiPayload(
                    $decoded,
                    $safeExercises,
                    $safeRecipes,
                    $profile,
                    $targetCalories,
                );

                if ($validated !== null) {
                    $result = $validated;
                    $source = 'gemini';
                    $modelUsed = $model;
                    break;
                }
            }
        }

        if ($result === null) {
            $result = $this->buildFallbackRecommendation($profile, $latestBmi, $targetCalories, $safeExercises, $safeRecipes);
            $source = 'fallback';
            $modelUsed = null;
        }

        $snapshot = [
            'tujuan' => $profile?->tujuan,
            'level_latihan' => $profile?->level_latihan,
            'kondisi_cedera' => $profile?->activeInjuries() ?? [],
            'alergi' => $profile?->normalizedAllergies() ?? [],
            'preferensi_makan' => $profile?->preferensi_makan,
        ];

        return PersonalRecommendation::query()->create([
            'user_id' => $user->id,
            'source' => $source,
            'model_used' => $modelUsed,
            'ringkasan' => $result['ringkasan'],
            'latihan' => $result['latihan'],
            'resep' => $result['resep'],
            'target_kalori' => $result['target_kalori'],
            'catatan_keamanan' => $result['catatan_keamanan'],
            'profile_snapshot' => $snapshot,
            'generated_at' => now(),
        ]);
    }

    /**
     * Lengkapi data rekomendasi tersimpan dengan objek Exercise & Recipe asli dari database untuk tampilan UI & JSON.
     *
     * @param  array<int, int>  $favoriteRecipeIds
     * @return array<string, mixed>|null
     */
    public function hydrateForPresentation(?PersonalRecommendation $recommendation, array $favoriteRecipeIds = []): ?array
    {
        if (! $recommendation) {
            return null;
        }

        $exerciseIds = collect($recommendation->latihan ?? [])->pluck('id')->filter()->all();
        $recipeIds = collect($recommendation->resep ?? [])->pluck('id')->filter()->all();

        $exercisesById = Exercise::query()->whereIn('id', $exerciseIds)->get()->keyBy('id');
        $recipesById = Recipe::query()->whereIn('id', $recipeIds)->get()->keyBy('id');

        $hydratedExercises = [];
        foreach ($recommendation->latihan ?? [] as $row) {
            $ex = $exercisesById->get((int) ($row['id'] ?? 0));
            if (! $ex) {
                continue;
            }
            $hydratedExercises[] = [
                'id' => $ex->id,
                'name' => $ex->name,
                'hari' => (string) ($row['hari'] ?? (DashboardController::DAYS[$ex->day_of_week]['name'] ?? 'Senin')),
                'alasan' => (string) ($row['alasan'] ?? ''),
                'level' => $ex->level,
                'dampak' => $ex->dampak,
                'fokus' => $ex->fokus,
                'duration_minutes' => $ex->duration_minutes,
                'calories_burned' => $ex->calories_burned,
                'image_url' => asset($ex->image_url),
                'url' => route('dashboard.exercises.show', $ex),
            ];
        }

        $hydratedRecipes = [];
        foreach ($recommendation->resep ?? [] as $row) {
            $rec = $recipesById->get((int) ($row['id'] ?? 0));
            if (! $rec) {
                continue;
            }
            $hydratedRecipes[] = [
                'id' => $rec->id,
                'name' => $rec->name,
                'category' => $rec->category,
                'alasan' => (string) ($row['alasan'] ?? ''),
                'calories' => $rec->calories,
                'protein_g' => $rec->protein_g,
                'carbs_g' => $rec->carbs_g,
                'fat_g' => $rec->fat_g,
                'prep_time_minutes' => $rec->prep_time_minutes,
                'image_url' => asset($rec->image_url),
                'url' => route('dashboard.recipes.show', $rec),
                'is_favorited' => in_array($rec->id, $favoriteRecipeIds, true),
            ];
        }

        return [
            'id' => $recommendation->id,
            'source' => $recommendation->source,
            'source_label' => $recommendation->source === 'gemini' ? 'Disusun AI Gemini' : 'Mode Aturan Keamanan',
            'ringkasan' => $recommendation->ringkasan,
            'latihan' => $hydratedExercises,
            'resep' => $hydratedRecipes,
            'target_kalori' => $recommendation->target_kalori,
            'catatan_keamanan' => $recommendation->catatan_keamanan,
            'generated_at_human' => $recommendation->generated_at
                ? $recommendation->generated_at->locale('id')->diffForHumans()
                : 'baru saja',
            'generated_at_iso' => $recommendation->generated_at?->toIso8601String(),
        ];
    }

    /**
     * Rekomendasi cadangan berbasis aturan murni (tanpa AI) dari kandidat yang sudah lolos guardrail.
     *
     * @param  Collection<int, Exercise>  $safeExercises
     * @param  Collection<int, Recipe>  $safeRecipes
     * @return array<string, mixed>
     */
    public function buildFallbackRecommendation(
        ?UserPersonalizationProfile $profile,
        ?BmiHistory $latestBmi,
        int $targetCalories,
        Collection $safeExercises,
        Collection $safeRecipes,
    ): array {
        $tujuan = $profile?->tujuan ?? 'jaga_kebugaran';
        $level = $profile?->level_latihan ?? 'pemula';
        $preference = $profile?->preferensi_makan ?? 'bebas';

        $preferredFocus = match ($tujuan) {
            'turun_berat' => ['kardio', 'fleksibilitas', 'kekuatan'],
            'naik_massa_otot' => ['kekuatan', 'fleksibilitas', 'kardio'],
            default => ['fleksibilitas', 'kekuatan', 'kardio'],
        };

        $sortedExercises = $safeExercises
            ->sortBy(function (Exercise $ex) use ($level, $preferredFocus) {
                $levelScore = $ex->level === $level ? 0 : ($ex->level === 'pemula' ? 1 : 2);
                $focusPos = array_search($ex->fokus, $preferredFocus, true);
                $focusScore = $focusPos === false ? 3 : $focusPos;

                return ($levelScore * 10) + $focusScore;
            })
            ->values();

        $pickedExercises = [];
        $usedDays = [];
        foreach ($sortedExercises as $ex) {
            if (count($pickedExercises) >= 3) {
                break;
            }
            if (isset($usedDays[$ex->day_of_week])) {
                continue;
            }
            $usedDays[$ex->day_of_week] = true;
            $dayName = DashboardController::DAYS[$ex->day_of_week]['name'] ?? 'Senin';
            $impactLabel = $ex->dampak === 'low_impact' ? 'low-impact dan ramah sendi' : 'intensitas terukur';
            $pickedExercises[] = [
                'id' => $ex->id,
                'hari' => $dayName,
                'alasan' => "Latihan level {$ex->level} berfokus {$ex->fokus}, {$impactLabel} ({$ex->duration_minutes} menit).",
            ];
        }
        // Lengkapi jika variasi hari kurang dari 3
        foreach ($sortedExercises as $ex) {
            if (count($pickedExercises) >= 3) {
                break;
            }
            if (in_array($ex->id, array_column($pickedExercises, 'id'), true)) {
                continue;
            }
            $dayName = DashboardController::DAYS[$ex->day_of_week]['name'] ?? 'Senin';
            $impactLabel = $ex->dampak === 'low_impact' ? 'low-impact dan ramah sendi' : 'intensitas terukur';
            $pickedExercises[] = [
                'id' => $ex->id,
                'hari' => $dayName,
                'alasan' => "Latihan level {$ex->level} berfokus {$ex->fokus}, {$impactLabel} ({$ex->duration_minutes} menit).",
            ];
        }

        $sortedRecipes = $safeRecipes
            ->sortBy(function (Recipe $rec) use ($tujuan, $preference) {
                if ($preference === 'rendah_kalori' || $tujuan === 'turun_berat') {
                    return $rec->calories;
                }
                if ($preference === 'tinggi_protein' || $tujuan === 'naik_massa_otot') {
                    return -$rec->protein_g;
                }

                return abs($rec->calories - 340);
            })
            ->values();

        // Prioritaskan variasi seimbang: 1 Sarapan, 1 Makan Siang, 1 Makan Malam (lalu lengkapi dari slot tersisa).
        $pickedRecipes = [];
        $pickedRecipeIds = [];
        foreach (['Sarapan', 'Makan Siang', 'Makan Malam', 'Camilan'] as $slot) {
            if (count($pickedRecipes) >= 3) {
                break;
            }
            $match = $sortedRecipes->first(fn (Recipe $r) => $r->category === $slot && ! in_array($r->id, $pickedRecipeIds, true));
            if ($match) {
                $pickedRecipeIds[] = $match->id;
                $pickedRecipes[] = [
                    'id' => $match->id,
                    'alasan' => "{$match->category} aman sesuai profil diet Anda ({$match->calories} kkal, protein {$match->protein_g}g).",
                ];
            }
        }
        foreach ($sortedRecipes as $rec) {
            if (count($pickedRecipes) >= 3) {
                break;
            }
            if (in_array($rec->id, $pickedRecipeIds, true)) {
                continue;
            }
            $pickedRecipeIds[] = $rec->id;
            $pickedRecipes[] = [
                'id' => $rec->id,
                'alasan' => "{$rec->category} aman sesuai profil diet Anda ({$rec->calories} kkal, protein {$rec->protein_g}g).",
            ];
        }

        $tujuanLabel = UserPersonalizationProfile::TUJUAN_OPTIONS[$tujuan] ?? 'Jaga Kebugaran';
        $levelLabel = UserPersonalizationProfile::LEVEL_OPTIONS[$level] ?? 'Pemula';
        $bmiPart = $latestBmi ? " dengan catatan BMI terakhir {$latestBmi->bmi_value} ({$latestBmi->category})" : '';

        $ringkasan = "Rencana personal ini disiapkan untuk tujuan {$tujuanLabel} pada level {$levelLabel}{$bmiPart}, dengan target asupan sekitar ".number_format($targetCalories, 0, ',', '.').' kkal/hari. Seluruh pilihan latihan dan resep diambil langsung dari katalog Sehatin yang lolos pemeriksaan keamanan profil Anda.';

        return [
            'ringkasan' => $ringkasan,
            'latihan' => $pickedExercises,
            'resep' => $pickedRecipes,
            'target_kalori' => $targetCalories,
            'catatan_keamanan' => $this->guardrail->buildSafetyNote($profile),
        ];
    }

    /**
     * Susun prompt ringkas bebas data pribadi (tanpa nama, email, ID, password, atau token).
     *
     * @param  Collection<int, Exercise>  $safeExercises
     * @param  Collection<int, Recipe>  $safeRecipes
     */
    private function buildPrompt(
        ?UserPersonalizationProfile $profile,
        ?BmiHistory $latestBmi,
        ?CalorieHistory $latestCalorie,
        int $targetCalories,
        Collection $safeExercises,
        Collection $safeRecipes,
    ): string {
        $profileData = [
            'tujuan' => $profile?->tujuan ?? 'jaga_kebugaran',
            'level_latihan' => $profile?->level_latihan ?? 'pemula',
            'kondisi_cedera' => $profile?->activeInjuries() ?? [],
            'alergi' => $profile?->normalizedAllergies() ?? [],
            'preferensi_makan' => $profile?->preferensi_makan ?? 'bebas',
            'catatan_tambahan' => mb_substr(trim((string) ($profile?->catatan_tambahan ?? '')), 0, 220),
            'bmi_terakhir' => $latestBmi ? [
                'nilai' => $latestBmi->bmi_value,
                'kategori' => $latestBmi->category,
            ] : null,
            'tdee_terakhir' => $latestCalorie?->tdee,
            'target_kalori_disarankan' => $targetCalories,
        ];

        $exerciseCandidates = $safeExercises->map(fn (Exercise $ex) => [
            'id' => $ex->id,
            'nama' => $ex->name,
            'hari' => DashboardController::DAYS[$ex->day_of_week]['name'] ?? 'Senin',
            'level' => $ex->level,
            'dampak' => $ex->dampak,
            'fokus' => $ex->fokus,
            'durasi_menit' => $ex->duration_minutes,
        ])->values()->all();

        $recipeCandidates = $safeRecipes->map(fn (Recipe $rec) => [
            'id' => $rec->id,
            'nama' => $rec->name,
            'waktu' => $rec->category,
            'kalori' => $rec->calories,
            'protein_g' => $rec->protein_g,
            'kategori_diet' => $rec->kategori_diet ?? [],
        ])->values()->all();

        $payloadJson = json_encode([
            'profil' => $profileData,
            'kandidat_latihan' => $exerciseCandidates,
            'kandidat_resep' => $recipeCandidates,
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        return <<<PROMPT
Kamu adalah asisten perencana kebugaran dan nutrisi untuk platform Sehatin.
Tugasmu memilih 3 latihan terbaik dari "kandidat_latihan" dan 3 resep terbaik dari "kandidat_resep" (atau sebanyak yang tersedia jika kurang dari 3) sesuai profil pengguna.

ATURAN KETAT:
1. HANYA boleh memilih id yang ada di daftar kandidat di bawah. Dilarang mengarang id atau nama item baru.
2. Pilih latihan dari hari yang bervariasi dan resep dari waktu makan yang seimbang (usahakan mencakup Sarapan, Makan Siang, dan Makan Malam jika tersedia).
3. Gunakan Bahasa Indonesia yang ramah, ringkas, dan jelas.
4. Balas HANYA dengan 1 objek JSON valid sesuai skema berikut tanpa teks tambahan atau markdown:
{
  "ringkasan": "penjelasan personal 2-3 kalimat Bahasa Indonesia",
  "latihan": [{"id": 1, "hari": "Senin", "alasan": "alasan singkat 1 kalimat"}],
  "resep": [{"id": 1, "alasan": "alasan singkat 1 kalimat"}],
  "target_kalori": {$targetCalories},
  "catatan_keamanan": "catatan keamanan singkat 1 kalimat"
}

DATA PENGGUNA & KANDIDAT AMAN:
{$payloadJson}
PROMPT;
    }

    /**
     * Panggil REST API Gemini secara aman dari backend dengan timeout wajar.
     */
    private function callGeminiApi(string $apiKey, string $model, string $prompt, int $timeout): ?string
    {
        $endpoint = sprintf(
            'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent',
            rawurlencode($model),
        );

        try {
            $response = Http::timeout($timeout)
                ->acceptJson()
                ->withQueryParameters(['key' => $apiKey])
                ->post($endpoint, [
                    'contents' => [
                        [
                            'role' => 'user',
                            'parts' => [
                                ['text' => $prompt],
                            ],
                        ],
                    ],
                    'generationConfig' => [
                        'responseMimeType' => 'application/json',
                        'temperature' => 0.35,
                        'maxOutputTokens' => 900,
                    ],
                ]);

            if (! $response->successful()) {
                Log::warning('Gemini API returned non-success status', [
                    'status' => $response->status(),
                    'model' => $model,
                ]);

                return null;
            }

            $text = data_get($response->json(), 'candidates.0.content.parts.0.text');

            return is_string($text) && trim($text) !== '' ? trim($text) : null;
        } catch (\Throwable $e) {
            Log::warning('Gemini API request failed, using rule-based fallback', [
                'model' => $model,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Ekstrak dan decode JSON dari teks respons Gemini.
     *
     * @return array<string, mixed>|null
     */
    private function parseJsonResponse(string $rawText): ?array
    {
        $cleaned = trim($rawText);

        // Bersihkan kemungkinan blok markdown ```json ... ```
        if (str_starts_with($cleaned, '```')) {
            $cleaned = preg_replace('/^```(?:json)?\s*/i', '', $cleaned) ?? $cleaned;
            $cleaned = preg_replace('/\s*```$/', '', $cleaned) ?? $cleaned;
            $cleaned = trim($cleaned);
        }

        // Jika masih ada teks pengantar, ambil objek JSON terluar { ... }
        $firstBrace = strpos($cleaned, '{');
        $lastBrace = strrpos($cleaned, '}');
        if ($firstBrace !== false && $lastBrace !== false && $lastBrace > $firstBrace) {
            $cleaned = substr($cleaned, $firstBrace, $lastBrace - $firstBrace + 1);
        }

        try {
            $decoded = json_decode($cleaned, true, 512, JSON_THROW_ON_ERROR);

            return is_array($decoded) ? $decoded : null;
        } catch (JsonException) {
            return null;
        }
    }
}
