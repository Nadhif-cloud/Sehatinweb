<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\ProgramApiController;
use Illuminate\Support\Facades\Route;

// TASK 01: Endpoint autentikasi JWT (Login & Registrasi REST API).
Route::post('/login', [AuthApiController::class, 'login'])->name('api.login');
Route::post('/register', [AuthApiController::class, 'register'])->name('api.register');

// TASK 02: Proteksi endpoint Program API dan profil user dengan JWT Middleware.
Route::middleware('jwt.auth')->group(function () {
    Route::get('/me', [AuthApiController::class, 'me'])->name('api.me');
    Route::post('/logout', [AuthApiController::class, 'logout'])->name('api.logout');

    Route::apiResource('programs', ProgramApiController::class)
        ->names('api.programs');
});
