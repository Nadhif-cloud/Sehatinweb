<?php

namespace App\Services;

use App\Models\BmiHistory;
use App\Models\CalorieHistory;
use App\Models\Exercise;
use App\Models\Recipe;
use App\Models\User;
use App\Models\UserPersonalizationProfile;
use Illuminate\Support\Collection;

class SmartPlanService
{
    public function __construct(
        private readonly PersonalizationGuardrailService $guardrail,
    ) {}

    /**
     * Menghasilkan rekomendasi harian personal (strategi, target kalori, menu 4 waktu makan, dan latihan)
     * yang otomatis mengikuti Profil Personalisasi Kesehatan dan aturan keamanan guardrail.
     */
    public function buildForUser(User $user, ?string $goalOverride = null, int $variant = 0): array
    {
        /** @var BmiHistory|null $latestBmi */
        $latestBmi = $user->bmiHistories()->first();
        /** @var CalorieHistory|null $latestCalorie */
        $latestCalorie = $user->calorieHistories()->first();
        /** @var UserPersonalizationProfile|null $profile */
        $profile = $user->personalizationProfile()->first();

        $baseTdee = $latestCalorie ? (int) $latestCalorie->tdee : 2200;
        $bmiCategory = $latestBmi?->category ?? 'Berat Badan Ideal';

        // Prioritaskan tujuan dari Profil Personalisasi jika sudah diisi, lalu fallback ke kategori BMI.
        $autoGoal = match ($profile?->tujuan) {
            'turun_berat' => 'defisit',
            'naik_massa_otot' => 'surplus',
            'jaga_kebugaran' => 'maintain',
            default => match ($bmiCategory) {
                'Berat Badan Kurang' => 'surplus',
                'Berat Badan Berlebih', 'Obesitas' => 'defisit',
                default => 'maintain',
            },
        };

        $goal = in_array($goalOverride, ['defisit', 'maintain', 'surplus'], true)
            ? $goalOverride
            : $autoGoal;

        $strategy = match ($goal) {
            'defisit' => [
                'key' => 'defisit',
                'label' => 'Defisit Kalori Terukur',
                'badge' => 'Fokus Pembakaran Lemak',
                'target_calories' => max(1400, $baseTdee - 350),
                'focus_note' => 'Menu kaya serat & protein dengan porsi kalori terkontrol dipadukan latihan kardio pembakar lemak.',
                'preferred_categories' => ['Kardio', 'Inti & Mobilitas'],
                'sort_calories' => 'asc',
            ],
            'surplus' => [
                'key' => 'surplus',
                'label' => 'Surplus Energi & Otot',
                'badge' => 'Fokus Massa Otot',
                'target_calories' => $baseTdee + 300,
                'focus_note' => 'Asupan protein & karbohidrat kompleks lebih tinggi untuk mendukung pertumbuhan kekuatan otot.',
                'preferred_categories' => ['Kekuatan', 'Inti & Mobilitas'],
                'sort_calories' => 'desc',
            ],
            default => [
                'key' => 'maintain',
                'label' => 'Seimbang & Bugar Optimal',
                'badge' => 'Fokus Jaga Ideal',
                'target_calories' => $baseTdee,
                'focus_note' => 'Kombinasi nutrisi seimbang dan latihan rutin agar kebugaran dan berat ideal tetap stabil.',
                'preferred_categories' => ['Fleksibilitas', 'Kekuatan', 'Kardio'],
                'sort_calories' => 'desc',
            ],
        };

        $allRecipes = Recipe::query()->orderBy('id')->get();
        // Terapkan guardrail alergi & preferensi diet pada Smart Daily Plan.
        $safeRecipes = $this->guardrail->filterRecipes($allRecipes, $profile);
        $preference = strtolower((string) ($profile?->preferensi_makan ?? 'bebas'));

        $mealSlots = ['Sarapan', 'Makan Siang', 'Makan Malam', 'Camilan'];
        $selectedMeals = [];

        foreach ($mealSlots as $slotIdx => $slot) {
            $pool = $safeRecipes->where('category', $slot)->values();
            if ($pool->isEmpty()) {
                continue;
            }

            $sorted = ($strategy['sort_calories'] === 'asc' || $preference === 'rendah_kalori')
                ? $pool->sortBy('calories')->values()
                : $pool->sortByDesc('protein_g')->values();

            $pickIndex = ($variant + $slotIdx) % $sorted->count();
            $selectedMeals[] = $sorted->get($pickIndex);
        }

        $mealCollection = collect($selectedMeals)->filter();
        $planCalories = (int) $mealCollection->sum('calories');
        $planProtein = (int) $mealCollection->sum('protein_g');
        $planCarbs = (int) $mealCollection->sum('carbs_g');
        $planFat = (int) $mealCollection->sum('fat_g');

        // Pilih latihan paling cocok yang juga lolos aturan keamanan cedera & sesuai level profil.
        $allExercises = Exercise::query()->orderBy('id')->get();
        $safeExercises = $this->guardrail->filterExercises($allExercises, $profile);

        $preferredPool = $safeExercises
            ->whereIn('category', $strategy['preferred_categories'])
            ->values();

        $candidatePool = $preferredPool->isNotEmpty() ? $preferredPool : $safeExercises;
        $preferredLevel = $profile?->level_latihan;
        if ($preferredLevel) {
            $levelMatched = $candidatePool->where('level', $preferredLevel)->values();
            if ($levelMatched->isNotEmpty()) {
                $candidatePool = $levelMatched;
            }
        }

        $recommendedExercise = $candidatePool->isNotEmpty()
            ? $candidatePool->get($variant % $candidatePool->count())
            : null;

        // Hitung streak konsistensi latihan (hari berturut-turut dengan sesi selesai)
        $streakDays = $this->calculateWorkoutStreak($user);
        $completedCount = $user->workoutSessions()->count();
        $profileApplied = $profile !== null && $profile->completionSummary()['has_any'];

        return [
            'goal' => $goal,
            'auto_goal' => $autoGoal,
            'bmi_category' => $bmiCategory,
            'base_tdee' => $baseTdee,
            'strategy' => $strategy,
            'meals' => $mealCollection,
            'totals' => [
                'calories' => $planCalories,
                'protein_g' => $planProtein,
                'carbs_g' => $planCarbs,
                'fat_g' => $planFat,
                'coverage_pct' => $strategy['target_calories'] > 0
                    ? min(100, (int) round(($planCalories / $strategy['target_calories']) * 100))
                    : 0,
            ],
            'recommended_exercise' => $recommendedExercise,
            'variant' => $variant,
            'streak_days' => $streakDays,
            'completed_sessions' => $completedCount,
            'profile_applied' => $profileApplied,
            'safety_note' => $profileApplied ? $this->guardrail->buildSafetyNote($profile) : null,
        ];
    }

    /**
     * Hitung jumlah hari konsisten menyelesaikan latihan (termasuk hari ini atau kemarin).
     */
    public function calculateWorkoutStreak(User $user): int
    {
        /** @var Collection<int, string> $dates */
        $dates = $user->workoutSessions()
            ->orderByDesc('completed_at')
            ->get()
            ->map(fn ($s) => $s->completed_at->toDateString())
            ->unique()
            ->values();

        if ($dates->isEmpty()) {
            return 0;
        }

        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();

        if ($dates->first() !== $today && $dates->first() !== $yesterday) {
            return 0;
        }

        $streak = 0;
        $cursor = $dates->first() === $today ? now()->startOfDay() : now()->subDay()->startOfDay();

        foreach ($dates as $dateStr) {
            if ($dateStr === $cursor->toDateString()) {
                $streak++;
                $cursor->subDay();
            } else {
                break;
            }
        }

        return $streak;
    }

    /**
     * Cek apakah suatu resep sangat cocok dengan strategi user.
     */
    public function isRecipeSmartMatch(Recipe $recipe, string $goal): bool
    {
        return match ($goal) {
            'defisit' => $recipe->calories <= 360,
            'surplus' => $recipe->protein_g >= 15 || $recipe->calories >= 380,
            default => $recipe->protein_g >= 12 && $recipe->calories <= 460,
        };
    }
}
