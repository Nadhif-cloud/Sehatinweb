<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProgramController;
use Illuminate\Support\Facades\Route;

// Arahkan halaman utama ke halaman landing Sehatin.
Route::redirect('/', '/sehatin.html')->name('home');

// Status sesi ringan untuk sinkronisasi navbar pada halaman landing statis sehatin.html.
Route::get('/auth/status', [AuthController::class, 'status'])->name('auth.status');

// Sediakan konfigurasi program dalam format JSON untuk halaman utama.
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

// Route terproteksi setelah user berhasil login (diarahkan ke Halaman Selamat Datang terlebih dahulu).
Route::middleware('auth')->group(function () {
    Route::get('/welcome', [AuthController::class, 'welcome'])->name('welcome');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Buat route CRUD program: daftar, tambah, lihat, edit, perbarui, dan hapus.
    Route::resource('programs', ProgramController::class);
});
