<?php

namespace App\Http\Controllers;

use App\Exceptions\JwtAuthenticationException;
use App\Models\Exercise;
use App\Models\Program;
use App\Models\Recipe;
use App\Models\User;
use App\Models\WaterLog;
use App\Services\GeminiRecommendationService;
use App\Services\JwtService;
use App\Services\PersonalizationGuardrailService;
use App\Services\SmartPlanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/**
 * Menangani alur Login, Registrasi, Logout, dan Halaman Selamat Datang / Dashboard Beranda Sehatin.
 */
class AuthController extends Controller
{
    public function __construct(
        private readonly JwtService $jwtService,
        private readonly SmartPlanService $smartPlanService,
        private readonly GeminiRecommendationService $geminiRecommendationService,
        private readonly PersonalizationGuardrailService $guardrailService,
    ) {}

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Masukkan format alamat email yang valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $user = User::query()->where('email', $credentials['email'])->first();

        if (! $user) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => 'Akun dengan email tersebut belum terdaftar di Sehatin.']);
        }

        if (! Hash::check($credentials['password'], $user->password)) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['password' => 'Kata sandi yang Anda masukkan tidak sesuai.']);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $token = $this->jwtService->generateToken($user);
        $request->session()->put('jwt_token', $token);

        return redirect()
            ->route('welcome')
            ->with('auth_success', 'Selamat datang kembali di Sehatin! Ruang kesehatan personal Anda siap digunakan.');
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.max' => 'Nama lengkap maksimal 100 karakter.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Masukkan format alamat email yang valid.',
            'email.unique' => 'Email ini sudah terdaftar. Silakan masuk menggunakan akun Anda.',
            'password.required' => 'Kata sandi wajib dibuat.',
            'password.min' => 'Kata sandi minimal terdiri dari 6 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi belum sama.',
        ]);

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        $token = $this->jwtService->generateToken($user);
        $request->session()->put('jwt_token', $token);

        return redirect()
            ->route('welcome')
            ->with('auth_success', 'Akun berhasil dibuat! Selamat memulai perjalanan sehat Anda bersama Sehatin.');
    }

    /**
     * Halaman Selamat Datang / Beranda Dashboard setelah login & registrasi.
     */
    public function welcome(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $token = (string) $request->session()->get('jwt_token', '');
        $payload = null;

        if ($token !== '') {
            try {
                $payload = $this->jwtService->decodeToken($token);
            } catch (JwtAuthenticationException) {
                $token = '';
            }
        }

        if ($token === '' || $payload === null) {
            $token = $this->jwtService->generateToken($user);
            $request->session()->put('jwt_token', $token);
            $payload = $this->jwtService->decodeToken($token);
        }

        $programs = Program::query()->orderBy('id')->get();
        $latestBmi = $user->bmiHistories()->first();
        $latestCalorie = $user->calorieHistories()->first();
        $favoriteCount = $user->favorites()->count();

        $goalOverride = $request->query('goal');
        $variant = max(0, (int) $request->query('variant', 0));
        $smartPlan = $this->smartPlanService->buildForUser(
            $user,
            is_string($goalOverride) ? $goalOverride : null,
            $variant,
        );

        $waterLog = WaterLog::query()->firstOrCreate(
            ['user_id' => $user->id, 'log_date' => now()->toDateString()],
            ['glasses' => 0, 'target_glasses' => 8],
        );

        $bmiTrend = $user->bmiHistories()->limit(8)->get()->reverse()->values();

        $personalProfile = $user->personalizationProfile()->first();

        $todayDay = (int) now()->isoWeekday();
        $todayPool = Exercise::query()
            ->where('day_of_week', $todayDay)
            ->orderBy('id')
            ->get();
        $todayExercises = $this->guardrailService
            ->filterExercises($todayPool, $personalProfile)
            ->take(2)
            ->values();
        if ($todayExercises->isEmpty()) {
            $todayExercises = $this->guardrailService
                ->filterExercises(Exercise::query()->orderBy('id')->get(), $personalProfile)
                ->take(2)
                ->values();
        }

        $featuredRecipes = $this->guardrailService
            ->filterRecipes(Recipe::query()->orderBy('id')->get(), $personalProfile)
            ->take(3)
            ->values();

        // Gabungkan aktivitas terbaru pengguna (Latihan selesai, BMI, Kalori, Favorit)
        $activities = collect();

        foreach ($user->workoutSessions()->with('exercise')->limit(3)->get() as $session) {
            if ($session->exercise) {
                $activities->push([
                    'type' => 'workout',
                    'title' => "Menyelesaikan Latihan: {$session->exercise->name}",
                    'meta' => "{$session->duration_minutes} menit · ~{$session->calories_burned} kkal terbakar",
                    'url' => route('dashboard.exercises.show', $session->exercise),
                    'time' => $session->completed_at,
                ]);
            }
        }

        foreach ($user->bmiHistories()->limit(3)->get() as $bmi) {
            $activities->push([
                'type' => 'bmi',
                'title' => "Menghitung BMI: {$bmi->bmi_value} ({$bmi->category})",
                'meta' => "{$bmi->weight} kg · {$bmi->height} cm",
                'url' => route('dashboard.bmi'),
                'time' => $bmi->created_at,
            ]);
        }

        foreach ($user->calorieHistories()->limit(3)->get() as $cal) {
            $activities->push([
                'type' => 'calorie',
                'title' => "Target Kalori Harian: " . number_format($cal->tdee, 0, ',', '.') . ' kkal',
                'meta' => 'BMR ' . number_format($cal->bmr, 0, ',', '.') . ' kkal/hari',
                'url' => route('dashboard.calorie'),
                'time' => $cal->created_at,
            ]);
        }

        foreach ($user->favorites()->with(['exercise', 'recipe'])->limit(3)->get() as $fav) {
            if ($fav->recipe) {
                $activities->push([
                    'type' => 'favorite',
                    'title' => "Menyimpan Resep: {$fav->recipe->name}",
                    'meta' => "{$fav->recipe->category} · {$fav->recipe->calories} kkal",
                    'url' => route('dashboard.recipes.show', $fav->recipe),
                    'time' => $fav->created_at,
                ]);
            } elseif ($fav->exercise) {
                $activities->push([
                    'type' => 'favorite',
                    'title' => "Menyimpan Latihan: {$fav->exercise->name}",
                    'meta' => "{$fav->exercise->category} · {$fav->exercise->duration_minutes} menit",
                    'url' => route('dashboard.exercises.show', $fav->exercise),
                    'time' => $fav->created_at,
                ]);
            }
        }

        $recentActivities = $activities
            ->sortByDesc('time')
            ->take(5)
            ->values();

        // Data profil personalisasi & rekomendasi terakhir tersimpan (tidak memanggil API saat halaman dibuka)
        $profileCompletion = $personalProfile
            ? $personalProfile->completionSummary()
            : ['filled' => 0, 'total' => 6, 'has_any' => false];

        $favoriteRecipeIds = $user->favorites()
            ->whereNotNull('recipe_id')
            ->pluck('recipe_id')
            ->all();

        $latestRecommendation = $user->latestPersonalRecommendation()->first();
        $personalRecommendation = $this->geminiRecommendationService->hydrateForPresentation(
            $latestRecommendation,
            $favoriteRecipeIds,
        );

        return view('auth.welcome', [
            'user' => $user,
            'jwtToken' => $token,
            'jwtPayload' => $payload,
            'jwtTtl' => $this->jwtService->getTtl(),
            'programs' => $programs,
            'latestBmi' => $latestBmi,
            'latestCalorie' => $latestCalorie,
            'favoriteCount' => $favoriteCount,
            'todayExercises' => $todayExercises,
            'featuredRecipes' => $featuredRecipes,
            'recentActivities' => $recentActivities,
            'todayDayName' => DashboardController::DAYS[$todayDay]['name'] ?? 'Hari Ini',
            'smartPlan' => $smartPlan,
            'waterLog' => $waterLog,
            'bmiTrend' => $bmiTrend,
            'personalProfile' => $personalProfile,
            'profileCompletion' => $profileCompletion,
            'personalRecommendation' => $personalRecommendation,
        ]);
    }

    public function logout(Request $request): RedirectResponse
    {
        $token = (string) $request->session()->get('jwt_token', '');
        if ($token !== '') {
            $this->jwtService->revokeToken($token);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('status', 'Anda telah keluar dengan aman dari akun Sehatin.');
    }

    /**
     * Endpoint ringan bagi halaman landing untuk menyelaraskan tombol navigasi.
     */
    public function status(Request $request): JsonResponse
    {
        if (! Auth::check()) {
            return response()->json([
                'authenticated' => false,
                'login_url' => route('login'),
                'register_url' => route('register'),
            ]);
        }

        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'authenticated' => true,
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
            ],
            'welcome_url' => route('welcome'),
            'bmi_url' => route('dashboard.bmi'),
            'calorie_url' => route('dashboard.calorie'),
            'exercises_url' => route('dashboard.exercises'),
            'recipes_url' => route('dashboard.recipes'),
            'favorites_url' => route('dashboard.favorites'),
            'programs_url' => route('programs.index'),
            'logout_url' => route('logout'),
            'csrf_token' => csrf_token(),
        ]);
    }
}
