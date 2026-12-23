<?php

namespace App\Http\Controllers;

use App\Models\BmiHistory;
use App\Models\CalorieHistory;
use App\Models\Exercise;
use App\Models\Recipe;
use App\Models\User;
use App\Models\UserFavorite;
use App\Models\UserPersonalizationProfile;
use App\Models\WaterLog;
use App\Models\WorkoutSession;
use App\Services\GeminiRecommendationService;
use App\Services\PersonalizationGuardrailService;
use App\Services\SmartPlanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly SmartPlanService $smartPlanService,
        private readonly PersonalizationGuardrailService $guardrailService,
        private readonly GeminiRecommendationService $geminiRecommendationService,
    ) {}

    public const DAYS = [
        1 => ['name' => 'Senin', 'short' => 'Sen'],
        2 => ['name' => 'Selasa', 'short' => 'Sel'],
        3 => ['name' => 'Rabu', 'short' => 'Rab'],
        4 => ['name' => 'Kamis', 'short' => 'Kam'],
        5 => ['name' => 'Jumat', 'short' => 'Jum'],
        6 => ['name' => 'Sabtu', 'short' => 'Sab'],
        7 => ['name' => 'Minggu', 'short' => 'Min'],
    ];

    public const ACTIVITY_LEVELS = [
        '1.2' => ['label' => 'Sangat Jarang Olahraga', 'desc' => 'Kerja kantoran / aktivitas duduk harian'],
        '1.375' => ['label' => 'Olahraga Ringan', 'desc' => '1–3 hari latihan ringan per minggu'],
        '1.55' => ['label' => 'Aktif Sedang', 'desc' => '3–5 hari olahraga intensitas sedang'],
        '1.725' => ['label' => 'Sangat Aktif', 'desc' => '6–7 hari latihan intens atau fisik berat'],
        '1.9' => ['label' => 'Ekstra Aktif / Atlet', 'desc' => 'Latihan 2x sehari atau pekerjaan fisik berat'],
    ];

    public function bmi(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $histories = $user->bmiHistories()->limit(10)->get();
        $latestId = session('bmi_result_id');
        $latest = ($latestId ? $histories->firstWhere('id', $latestId) : null) ?? $histories->first();

        return view('dashboard.bmi', [
            'user' => $user,
            'histories' => $histories,
            'latest' => $latest,
            'bmiTrend' => $histories->reverse()->values(),
        ]);
    }

    public function storeBmi(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'weight' => ['required', 'numeric', 'min:20', 'max:300'],
            'height' => ['required', 'numeric', 'min:80', 'max:250'],
        ], [
            'weight.required' => 'Berat badan wajib diisi.',
            'weight.min' => 'Berat badan minimal 20 kg.',
            'weight.max' => 'Berat badan maksimal 300 kg.',
            'height.required' => 'Tinggi badan wajib diisi.',
            'height.min' => 'Tinggi badan minimal 80 cm.',
            'height.max' => 'Tinggi badan maksimal 250 cm.',
        ]);

        $weight = (float) $validated['weight'];
        $height = (float) $validated['height'];
        $heightM = $height / 100;
        $bmi = round($weight / ($heightM * $heightM), 1);

        $category = match (true) {
            $bmi < 18.5 => 'Berat Badan Kurang',
            $bmi < 25.0 => 'Berat Badan Ideal',
            $bmi < 30.0 => 'Berat Badan Berlebih',
            default => 'Obesitas',
        };

        /** @var User $user */
        $user = $request->user();
        $record = BmiHistory::query()->create([
            'user_id' => $user->id,
            'weight' => $weight,
            'height' => $height,
            'bmi_value' => $bmi,
            'category' => $category,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Hasil BMI berhasil dihitung dan disimpan.',
                'data' => $record,
            ], 201);
        }

        return redirect()
            ->route('dashboard.bmi')
            ->with('bmi_result_id', $record->id)
            ->with('success', "Skor BMI Anda {$bmi} ({$category}) telah disimpan ke riwayat.");
    }

    public function deleteBmi(Request $request, int $bmiHistory): RedirectResponse
    {
        $record = BmiHistory::query()
            ->where('id', $bmiHistory)
            ->where('user_id', $request->user()->id)
            ->first();

        if ($record) {
            $record->delete();
        }

        return redirect()
            ->route('dashboard.bmi')
            ->with('success', 'Catatan riwayat BMI berhasil dihapus.');
    }

    public function calorie(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $histories = $user->calorieHistories()->limit(10)->get();
        $latestId = session('calorie_result_id');
        $latest = ($latestId ? $histories->firstWhere('id', $latestId) : null) ?? $histories->first();

        return view('dashboard.calorie', [
            'user' => $user,
            'histories' => $histories,
            'latest' => $latest,
            'activityLevels' => self::ACTIVITY_LEVELS,
        ]);
    }

    public function storeCalorie(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'age' => ['required', 'integer', 'min:10', 'max:120'],
            'gender' => ['required', 'in:male,female'],
            'weight_kg' => ['required', 'numeric', 'min:20', 'max:300'],
            'height_cm' => ['required', 'numeric', 'min:80', 'max:250'],
            'activity_level' => ['required', 'numeric', 'min:1.2', 'max:1.9'],
        ], [
            'age.required' => 'Usia wajib diisi.',
            'gender.required' => 'Jenis kelamin wajib dipilih.',
            'weight_kg.required' => 'Berat badan wajib diisi.',
            'height_cm.required' => 'Tinggi badan wajib diisi.',
            'activity_level.required' => 'Tingkat aktivitas wajib dipilih.',
        ]);

        $weight = (float) $validated['weight_kg'];
        $height = (float) $validated['height_cm'];
        $age = (int) $validated['age'];
        $activity = (float) $validated['activity_level'];

        // Rumus Mifflin-St Jeor (sama dengan Sehatin Asli)
        $bmrRaw = $validated['gender'] === 'male'
            ? (10 * $weight) + (6.25 * $height) - (5 * $age) + 5
            : (10 * $weight) + (6.25 * $height) - (5 * $age) - 161;

        $bmr = max(800, (int) round($bmrRaw));
        $tdee = (int) round($bmr * $activity);

        /** @var User $user */
        $user = $request->user();
        $record = CalorieHistory::query()->create([
            'user_id' => $user->id,
            'age' => $age,
            'gender' => $validated['gender'],
            'weight_kg' => $weight,
            'height_cm' => $height,
            'activity_level' => $activity,
            'bmr' => $bmr,
            'tdee' => $tdee,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Kebutuhan kalori harian berhasil dihitung dan disimpan.',
                'data' => $record,
            ], 201);
        }

        return redirect()
            ->route('dashboard.calorie')
            ->with('calorie_result_id', $record->id)
            ->with('success', "Estimasi kalori harian Anda {$tdee} kkal (BMR {$bmr} kkal) telah disimpan.");
    }

    public function deleteCalorie(Request $request, int $calorieHistory): RedirectResponse
    {
        $record = CalorieHistory::query()
            ->where('id', $calorieHistory)
            ->where('user_id', $request->user()->id)
            ->first();

        if ($record) {
            $record->delete();
        }

        return redirect()
            ->route('dashboard.calorie')
            ->with('success', 'Catatan riwayat kalori berhasil dihapus.');
    }

    public function exercises(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $profile = $user->personalizationProfile()->first();
        $hasInjuryConstraint = ($profile?->activeInjuries() ?? []) !== [];
        $hasPersonalProfile = $profile !== null && $profile->completionSummary()['has_any'];
        $filterByProfile = $request->boolean('sesuai_profil');

        $defaultDay = (int) now()->isoWeekday();
        $selectedDay = (int) $request->query('day', $defaultDay);
        if ($selectedDay < 1 || $selectedDay > 7) {
            $selectedDay = 1;
        }

        $allExercises = Exercise::query()->orderBy('day_of_week')->orderBy('id')->get();
        $safeExerciseIds = $this->guardrailService
            ->filterExercises($allExercises, $profile)
            ->pluck('id')
            ->all();

        $dayExercises = $allExercises->where('day_of_week', $selectedDay)->values();
        $exercises = $filterByProfile
            ? $dayExercises->filter(fn (Exercise $ex) => in_array($ex->id, $safeExerciseIds, true))->values()
            : $dayExercises;

        $countSource = $filterByProfile
            ? $allExercises->filter(fn (Exercise $ex) => in_array($ex->id, $safeExerciseIds, true))
            : $allExercises;
        $allCounts = $countSource->groupBy('day_of_week')->map->count()->all();

        $favoriteExerciseIds = $user->favorites()
            ->whereNotNull('exercise_id')
            ->pluck('exercise_id')
            ->all();

        return view('dashboard.exercises.index', [
            'user' => $user,
            'days' => self::DAYS,
            'selectedDay' => $selectedDay,
            'exercises' => $exercises,
            'allCounts' => $allCounts,
            'favoriteExerciseIds' => $favoriteExerciseIds,
            'safeExerciseIds' => $safeExerciseIds,
            'hasPersonalProfile' => $hasPersonalProfile,
            'hasInjuryConstraint' => $hasInjuryConstraint,
            'filterByProfile' => $filterByProfile,
            'profileSafetyNote' => $hasPersonalProfile ? $this->guardrailService->buildSafetyNote($profile) : null,
            'planName' => $dayExercises->first()?->plan_name ?? 'Hari Istirahat & Pemulihan Aktif',
            'planDescription' => $dayExercises->first()?->plan_description ?? 'Tubuh membutuhkan pemulihan agar otot berkembang optimal. Nikmati peregangan ringan, jalan santai, dan tidur berkualitas.',
            'totalDuration' => $exercises->sum('duration_minutes'),
            'totalCalories' => $exercises->sum('calories_burned'),
        ]);
    }

    public function exerciseShow(Request $request, Exercise $exercise): View
    {
        /** @var User $user */
        $user = $request->user();
        $isFavorite = $user->favorites()->where('exercise_id', $exercise->id)->exists();
        $relatedExercises = Exercise::query()
            ->where('id', '!=', $exercise->id)
            ->where('day_of_week', $exercise->day_of_week)
            ->limit(3)
            ->get();

        $completedCount = $user->workoutSessions()->where('exercise_id', $exercise->id)->count();
        $completedToday = $user->workoutSessions()
            ->where('exercise_id', $exercise->id)
            ->whereDate('completed_at', now()->toDateString())
            ->exists();
        $streakDays = $this->smartPlanService->calculateWorkoutStreak($user);

        return view('dashboard.exercises.show', [
            'user' => $user,
            'exercise' => $exercise,
            'dayName' => self::DAYS[$exercise->day_of_week]['name'] ?? 'Harian',
            'isFavorite' => $isFavorite,
            'relatedExercises' => $relatedExercises,
            'completedCount' => $completedCount,
            'completedToday' => $completedToday,
            'streakDays' => $streakDays,
        ]);
    }

    public function completeExercise(Request $request, Exercise $exercise): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:240'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $duration = (int) ($validated['duration_minutes'] ?? $exercise->duration_minutes);

        $session = WorkoutSession::query()->create([
            'user_id' => $user->id,
            'exercise_id' => $exercise->id,
            'duration_minutes' => $duration,
            'calories_burned' => $exercise->calories_burned,
            'completed_at' => now(),
        ]);

        $streakDays = $this->smartPlanService->calculateWorkoutStreak($user);
        $totalSessions = $user->workoutSessions()->count();
        $exerciseCount = $user->workoutSessions()->where('exercise_id', $exercise->id)->count();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Hebat! Sesi {$exercise->name} berhasil dicatat (~{$exercise->calories_burned} kkal terbakar).",
                'session_id' => $session->id,
                'streak_days' => $streakDays,
                'total_sessions' => $totalSessions,
                'exercise_count' => $exerciseCount,
            ], 201);
        }

        return redirect()
            ->route('dashboard.exercises.show', $exercise)
            ->with('success', "Hebat! Sesi {$exercise->name} berhasil dicatat ke riwayat aktivitas Anda.");
    }

    public function updateWater(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'delta' => ['nullable', 'integer', 'in:-1,1'],
            'glasses' => ['nullable', 'integer', 'min:0', 'max:16'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $log = WaterLog::query()->firstOrCreate(
            ['user_id' => $user->id, 'log_date' => now()->toDateString()],
            ['glasses' => 0, 'target_glasses' => 8],
        );

        if (array_key_exists('glasses', $validated) && $validated['glasses'] !== null) {
            $nextGlasses = (int) $validated['glasses'];
        } else {
            $delta = (int) ($validated['delta'] ?? 1);
            $nextGlasses = max(0, min(16, $log->glasses + $delta));
        }

        $log->update(['glasses' => $nextGlasses]);
        $percent = min(100, (int) round(($nextGlasses / max(1, $log->target_glasses)) * 100));

        if ($request->expectsJson()) {
            return response()->json([
                'glasses' => $nextGlasses,
                'target_glasses' => $log->target_glasses,
                'ml' => $nextGlasses * 250,
                'percent' => $percent,
                'achieved' => $nextGlasses >= $log->target_glasses,
                'message' => $nextGlasses >= $log->target_glasses
                    ? 'Target hidrasi harian tercapai! Tubuh tetap segar.'
                    : "Tercatat {$nextGlasses} dari {$log->target_glasses} gelas hari ini.",
            ]);
        }

        return back()->with('success', "Catatan hidrasi diperbarui menjadi {$nextGlasses} gelas.");
    }

    public function recipes(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $profile = $user->personalizationProfile()->first();
        $hasPersonalProfile = $profile !== null && $profile->completionSummary()['has_any'];
        $hasDietConstraint = ($profile?->normalizedAllergies() ?? []) !== []
            || in_array((string) ($profile?->preferensi_makan ?? ''), ['vegetarian', 'rendah_kalori', 'tinggi_protein'], true);
        $filterByProfile = $request->boolean('sesuai_profil');

        $categories = ['Semua', 'Sarapan', 'Makan Siang', 'Makan Malam', 'Camilan'];
        $selectedCategory = (string) $request->query('category', 'Semua');
        if (! in_array($selectedCategory, $categories, true)) {
            $selectedCategory = 'Semua';
        }
        $search = trim((string) $request->query('q', ''));

        $query = Recipe::query()->orderBy('id');
        if ($selectedCategory !== 'Semua') {
            $query->where('category', $selectedCategory);
        }
        if ($search !== '') {
            $query->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }

        $matchedRecipes = $query->get();
        $safeRecipeIds = $this->guardrailService
            ->filterRecipes($matchedRecipes, $profile)
            ->pluck('id')
            ->all();

        $recipes = $filterByProfile
            ? $matchedRecipes->filter(fn (Recipe $r) => in_array($r->id, $safeRecipeIds, true))->values()
            : $matchedRecipes;

        $favoriteRecipeIds = $user->favorites()
            ->whereNotNull('recipe_id')
            ->pluck('recipe_id')
            ->all();

        $smartPlan = $this->smartPlanService->buildForUser($user);
        $smartMatchIds = $recipes
            ->filter(fn (Recipe $r) => in_array($r->id, $safeRecipeIds, true) && $this->smartPlanService->isRecipeSmartMatch($r, $smartPlan['goal']))
            ->pluck('id')
            ->all();

        return view('dashboard.recipes.index', [
            'user' => $user,
            'recipes' => $recipes,
            'categories' => $categories,
            'selectedCategory' => $selectedCategory,
            'search' => $search,
            'favoriteRecipeIds' => $favoriteRecipeIds,
            'smartPlan' => $smartPlan,
            'smartMatchIds' => $smartMatchIds,
            'safeRecipeIds' => $safeRecipeIds,
            'hasPersonalProfile' => $hasPersonalProfile,
            'hasDietConstraint' => $hasDietConstraint,
            'filterByProfile' => $filterByProfile,
            'profileSafetyNote' => $hasPersonalProfile ? $this->guardrailService->buildSafetyNote($profile) : null,
        ]);
    }

    public function recipeShow(Request $request, Recipe $recipe): View
    {
        /** @var User $user */
        $user = $request->user();
        $isFavorite = $user->favorites()->where('recipe_id', $recipe->id)->exists();
        $relatedRecipes = Recipe::query()
            ->where('id', '!=', $recipe->id)
            ->where('category', $recipe->category)
            ->limit(3)
            ->get();

        return view('dashboard.recipes.show', [
            'user' => $user,
            'recipe' => $recipe,
            'isFavorite' => $isFavorite,
            'relatedRecipes' => $relatedRecipes,
        ]);
    }

    public function favorites(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $exerciseFavorites = $user->favorites()
            ->whereNotNull('exercise_id')
            ->with('exercise')
            ->get()
            ->filter(fn (UserFavorite $fav) => $fav->exercise !== null);

        $recipeFavorites = $user->favorites()
            ->whereNotNull('recipe_id')
            ->with('recipe')
            ->get()
            ->filter(fn (UserFavorite $fav) => $fav->recipe !== null);

        return view('dashboard.favorites', [
            'user' => $user,
            'exerciseFavorites' => $exerciseFavorites,
            'recipeFavorites' => $recipeFavorites,
        ]);
    }

    public function toggleFavorite(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:exercise,recipe'],
            'item_id' => ['required', 'integer'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $column = $validated['type'] === 'exercise' ? 'exercise_id' : 'recipe_id';

        if ($validated['type'] === 'exercise') {
            Exercise::query()->findOrFail($validated['item_id']);
        } else {
            Recipe::query()->findOrFail($validated['item_id']);
        }

        $existing = $user->favorites()->where($column, $validated['item_id'])->first();

        if ($existing) {
            $existing->delete();
            $favorited = false;
            $message = 'Dihapus dari daftar favorit.';
        } else {
            UserFavorite::query()->create([
                'user_id' => $user->id,
                $column => $validated['item_id'],
            ]);
            $favorited = true;
            $message = 'Ditambahkan ke daftar favorit Anda.';
        }

        if ($request->expectsJson()) {
            return response()->json([
                'favorited' => $favorited,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    public function destroyFavorite(Request $request, int $favorite): RedirectResponse
    {
        $record = UserFavorite::query()
            ->where('id', $favorite)
            ->where('user_id', $request->user()->id)
            ->first();

        if ($record) {
            $record->delete();
        }

        return redirect()
            ->route('dashboard.favorites')
            ->with('success', 'Item berhasil dihapus dari daftar favorit.');
    }

    public function settings(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $profile = $user->personalizationProfile()->first();
        $completion = $profile
            ? $profile->completionSummary()
            : ['filled' => 0, 'total' => 6, 'has_any' => false];

        return view('dashboard.settings', [
            'user' => $user,
            'stats' => [
                'bmi_count' => $user->bmiHistories()->count(),
                'calorie_count' => $user->calorieHistories()->count(),
                'favorite_count' => $user->favorites()->count(),
            ],
            'personalizationProfile' => $profile,
            'profileCompletion' => $completion,
            'tujuanOptions' => UserPersonalizationProfile::TUJUAN_OPTIONS,
            'levelOptions' => UserPersonalizationProfile::LEVEL_OPTIONS,
            'cederaOptions' => UserPersonalizationProfile::CEDERA_OPTIONS,
            'alergiOptions' => UserPersonalizationProfile::ALERGI_OPTIONS,
            'preferensiOptions' => UserPersonalizationProfile::PREFERENSI_MAKAN_OPTIONS,
        ]);
    }

    public function updatePersonalization(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tujuan' => ['nullable', 'in:turun_berat,naik_massa_otot,jaga_kebugaran'],
            'level_latihan' => ['nullable', 'in:pemula,menengah,lanjut'],
            'kondisi_cedera' => ['nullable', 'array'],
            'kondisi_cedera.*' => ['in:tidak_ada,lutut,punggung,bahu,pergelangan,lainnya'],
            'alergi' => ['nullable', 'array'],
            'alergi.*' => ['in:kacang,susu,telur,seafood,gluten,tidak_ada'],
            'alergi_lainnya' => ['nullable', 'string', 'max:255'],
            'preferensi_makan' => ['nullable', 'in:bebas,vegetarian,rendah_kalori,tinggi_protein'],
            'catatan_tambahan' => ['nullable', 'string', 'max:500'],
        ]);

        $cedera = array_values(array_unique($validated['kondisi_cedera'] ?? []));
        if (count($cedera) > 1) {
            $cedera = array_values(array_filter($cedera, fn (string $v) => $v !== 'tidak_ada'));
        }

        $alergi = array_values(array_unique($validated['alergi'] ?? []));
        if (count($alergi) > 1) {
            $alergi = array_values(array_filter($alergi, fn (string $v) => $v !== 'tidak_ada'));
        }

        /** @var User $user */
        $user = $request->user();
        UserPersonalizationProfile::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'tujuan' => $validated['tujuan'] ?? null,
                'level_latihan' => $validated['level_latihan'] ?? null,
                'kondisi_cedera' => $cedera,
                'alergi' => $alergi,
                'alergi_lainnya' => trim((string) ($validated['alergi_lainnya'] ?? '')) ?: null,
                'preferensi_makan' => $validated['preferensi_makan'] ?? null,
                'catatan_tambahan' => trim((string) ($validated['catatan_tambahan'] ?? '')) ?: null,
            ],
        );

        // Otomatis perbarui Rekomendasi Personal (AI Gemini / fallback) begitu profil disimpan agar Beranda langsung selaras.
        if (Exercise::query()->exists() || Recipe::query()->exists()) {
            try {
                $this->geminiRecommendationService->generateAndStore($user);
            } catch (\Throwable) {
                // Tetap simpan profil dengan sukses meskipun pembaruan otomatis gagal.
            }
        }

        return redirect()
            ->to(route('dashboard.settings').'#personalisasi')
            ->with('personalization_success', 'Profil personalisasi berhasil disimpan. Smart Daily Plan, katalog latihan, resep sehat, dan Rekomendasi Personal AI Anda sudah ikut menyesuaikan!');
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
        ], [
            'name.required' => 'Nama lengkap tidak boleh kosong.',
            'name.max' => 'Nama lengkap maksimal 100 karakter.',
        ]);

        /** @var User $user */
        $user = $request->user();
        $user->update(['name' => $validated['name']]);

        return redirect()
            ->route('dashboard.settings')
            ->with('profile_success', 'Profil nama lengkap berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru belum cocok.',
        ]);

        /** @var User $user */
        $user = $request->user();
        $user->update(['password' => Hash::make($validated['password'])]);

        return redirect()
            ->route('dashboard.settings')
            ->with('password_success', 'Kata sandi akun berhasil diperbarui.');
    }
}
