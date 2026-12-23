<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PersonalRecommendationController;
use App\Http\Controllers\ProgramController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

// Halaman utama landing Sehatin.
Route::redirect('/', '/sehatin.html')->name('home');

// Fallback penyajian file public storage untuk runtime edge/serverless yang tidak mendukung symlink.
Route::get('/storage/{path}', function (string $path) {
    abort_if(str_contains($path, '..'), 404);

    if (Storage::disk('public')->exists($path)) {
        return Storage::disk('public')->response($path);
    }

    $seededFallback = [
        'programs/program-latihan-7-hari.jpg' => 'assets/catalog/exercise-hiit-strength.jpg',
        'programs/inspirasi-menu-sehat.jpg' => 'assets/catalog/recipe-smoothie-bowl.jpg',
        'programs/analisis-bmi-kalori.jpg' => 'assets/catalog/recipe-avocado-salad.jpg',
        'programs/yoga-pemulihan-aktif.jpg' => 'assets/catalog/exercise-yoga-flow.jpg',
        'programs/kardio-hiit-fatburn.jpg' => 'assets/catalog/exercise-hiit-cardio.jpg',
    ];

    if (isset($seededFallback[$path]) && is_file(public_path($seededFallback[$path]))) {
        return response()->file(public_path($seededFallback[$path]));
    }

    abort(404);
})->where('path', '.*')->name('storage.fallback');

// Status sesi ringan untuk sinkronisasi navbar pada halaman landing sehatin.html.
Route::get('/auth/status', [AuthController::class, 'status'])->name('auth.status');

// Halaman informasi publik (Kontak, Kebijakan Privasi, Syarat & Ketentuan).
Route::get('/contact', [PageController::class, 'contact'])->name('pages.contact');
Route::post('/contact', [PageController::class, 'sendContact'])->name('pages.contact.send');
Route::get('/privacy-policy', [PageController::class, 'privacy'])->name('pages.privacy');
Route::get('/sk', [PageController::class, 'terms'])->name('pages.terms');

// Konfigurasi program dalam format JSON untuk kompatibilitas halaman utama.
Route::get('/data/program.json', function () {
    $path = base_path('data/program.json');
    abort_unless(is_file($path), 404);

    return response()->json(
        json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR),
    );
})->name('program.config');

// Route untuk pengunjung yang belum login (Guest).
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

// Route terproteksi setelah user berhasil login (Halaman Selamat Datang & Ruang Kesehatan Sehatin).
Route::middleware('auth')->group(function () {
    Route::get('/welcome', [AuthController::class, 'welcome'])->name('welcome');
    Route::redirect('/dashboard', '/welcome')->name('dashboard.home');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Fitur Utama Sehatin (Kalkulator BMI, Kalori, Latihan Mingguan, Resep Sehat, Favorit, Pengaturan).
    Route::prefix('dashboard')->name('dashboard.')->group(function () {
        Route::get('/bmi', [DashboardController::class, 'bmi'])->name('bmi');
        Route::post('/bmi', [DashboardController::class, 'storeBmi'])->name('bmi.store');
        Route::delete('/bmi/{bmiHistory}', [DashboardController::class, 'deleteBmi'])->name('bmi.destroy');
        Route::get('/bmi/{bmiHistory}', fn () => redirect()->route('dashboard.bmi'));

        Route::get('/kalori', [DashboardController::class, 'calorie'])->name('calorie');
        Route::post('/kalori', [DashboardController::class, 'storeCalorie'])->name('calorie.store');
        Route::delete('/kalori/{calorieHistory}', [DashboardController::class, 'deleteCalorie'])->name('calorie.destroy');
        Route::get('/kalori/{calorieHistory}', fn () => redirect()->route('dashboard.calorie'));

        Route::get('/latihan', [DashboardController::class, 'exercises'])->name('exercises');
        Route::get('/latihan/{exercise}', [DashboardController::class, 'exerciseShow'])->name('exercises.show');
        Route::post('/latihan/{exercise}/selesai', [DashboardController::class, 'completeExercise'])->name('exercises.complete');

        Route::post('/air', [DashboardController::class, 'updateWater'])->name('water.update');

        Route::get('/makanan', [DashboardController::class, 'recipes'])->name('recipes');
        Route::get('/makanan/{recipe}', [DashboardController::class, 'recipeShow'])->name('recipes.show');

        Route::get('/favorit', [DashboardController::class, 'favorites'])->name('favorites');
        Route::post('/favorit/toggle', [DashboardController::class, 'toggleFavorite'])->name('favorites.toggle');
        Route::delete('/favorit/{favorite}', [DashboardController::class, 'destroyFavorite'])->name('favorites.destroy');

        Route::get('/pengaturan', [DashboardController::class, 'settings'])->name('settings');
        Route::put('/pengaturan/profile', [DashboardController::class, 'updateProfile'])->name('settings.profile');
        Route::put('/pengaturan/password', [DashboardController::class, 'updatePassword'])->name('settings.password');
        Route::put('/pengaturan/personalisasi', [DashboardController::class, 'updatePersonalization'])->name('settings.personalization');
    });

    // Endpoint backend rekomendasi personal AI Gemini + Guardrail keamanan (khusus pengguna login).
    Route::post('/api/rekomendasi-personal', [PersonalRecommendationController::class, 'generate'])
        ->name('api.personal-recommendation');

    // Khusus Admin: CRUD Program Kesehatan + Upload Gambar (Storage) & Label Personalisasi.
    Route::middleware('admin')->group(function () {
        Route::resource('programs', ProgramController::class);
        Route::put('/admin/personalization-tags/exercise/{exercise}', [PersonalRecommendationController::class, 'updateExerciseTags'])
            ->name('admin.tags.exercise');
        Route::put('/admin/personalization-tags/recipe/{recipe}', [PersonalRecommendationController::class, 'updateRecipeTags'])
            ->name('admin.tags.recipe');
    });
});
