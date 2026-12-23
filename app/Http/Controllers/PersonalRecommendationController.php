<?php

namespace App\Http\Controllers;

use App\Models\Exercise;
use App\Models\Recipe;
use App\Models\User;
use App\Services\GeminiRecommendationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Menangani endpoint rekomendasi personal AI Gemini + validasi guardrail,
 * serta pembaruan label keamanan latihan & resep khusus Admin.
 */
class PersonalRecommendationController extends Controller
{
    public function __construct(
        private readonly GeminiRecommendationService $recommendationService,
    ) {}

    /**
     * POST /api/rekomendasi-personal — Hanya untuk pengguna yang sudah login.
     */
    public function generate(Request $request): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        try {
            $recommendation = $this->recommendationService->generateAndStore($user);
            $favoriteRecipeIds = $user->favorites()
                ->whereNotNull('recipe_id')
                ->pluck('recipe_id')
                ->all();

            $payload = $this->recommendationService->hydrateForPresentation($recommendation, $favoriteRecipeIds);

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $recommendation->source === 'gemini'
                        ? 'Rekomendasi personal berhasil disusun oleh AI Gemini dan lolos aturan keamanan.'
                        : 'Rekomendasi personal berhasil disusun menggunakan mode aturan keamanan Sehatin.',
                    'data' => $payload,
                ]);
            }

            return redirect()
                ->route('welcome')
                ->with('recommendation_success', 'Rekomendasi personal Anda berhasil diperbarui.');
        } catch (\Throwable) {
            $friendly = 'Maaf, rekomendasi personal sedang tidak dapat diproses saat ini. Silakan coba beberapa saat lagi.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $friendly], 500);
            }

            return redirect()
                ->route('welcome')
                ->with('recommendation_error', $friendly);
        }
    }

    /**
     * PUT /admin/personalization-tags/exercise/{exercise} — Khusus Admin.
     */
    public function updateExerciseTags(Request $request, Exercise $exercise): RedirectResponse
    {
        $validated = $request->validate([
            'level' => ['required', 'in:pemula,menengah,lanjut'],
            'dampak' => ['required', 'in:low_impact,high_impact'],
            'fokus' => ['required', 'in:kardio,kekuatan,fleksibilitas'],
            'hindari_untuk' => ['nullable', 'array'],
            'hindari_untuk.*' => ['in:lutut,punggung,bahu,pergelangan,lainnya'],
        ]);

        $exercise->update([
            'level' => $validated['level'],
            'dampak' => $validated['dampak'],
            'fokus' => $validated['fokus'],
            'hindari_untuk' => array_values(array_unique($validated['hindari_untuk'] ?? [])),
        ]);

        return redirect()
            ->route('programs.index')
            ->with('status', "Label keamanan latihan \"{$exercise->name}\" berhasil diperbarui.");
    }

    /**
     * PUT /admin/personalization-tags/recipe/{recipe} — Khusus Admin.
     */
    public function updateRecipeTags(Request $request, Recipe $recipe): RedirectResponse
    {
        $validated = $request->validate([
            'kategori_diet' => ['nullable', 'array'],
            'kategori_diet.*' => ['in:bebas,vegetarian,rendah_kalori,tinggi_protein'],
            'alergen' => ['nullable', 'array'],
            'alergen.*' => ['in:kacang,susu,telur,seafood,gluten'],
        ]);

        $recipe->update([
            'kategori_diet' => array_values(array_unique($validated['kategori_diet'] ?? ['bebas'])),
            'alergen' => array_values(array_unique($validated['alergen'] ?? [])),
        ]);

        return redirect()
            ->route('programs.index')
            ->with('status', "Label nutrisi & alergen resep \"{$recipe->name}\" berhasil diperbarui.");
    }
}
