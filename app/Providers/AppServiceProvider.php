<?php

namespace App\Providers;

use App\Exceptions\JwtAuthenticationException;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(JwtService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Paksa skema HTTPS di produksi atau saat diakses lewat reverse proxy HTTPS (Wasmer, Render, Railway, ngrok).
        if ($this->app->environment('production') || request()->header('X-Forwarded-Proto') === 'https') {
            URL::forceScheme('https');
        }

        // Auto-migrasi & seeder satu kali di lingkungan serverless/edge (seperti Wasmer Edge) saat skema/katalog terbaru belum tersedia.
        if ($this->app->environment('production') && ! $this->app->runningInConsole()) {
            $flagFile = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'sehatin_db_v3_ready_'.md5((string) config('database.default').':'.(string) config('database.connections.'.config('database.default').'.database'));
            if (! is_file($flagFile)) {
                try {
                    if (! Schema::hasTable('users') || ! Schema::hasTable('sessions') || ! Schema::hasTable('personal_recommendations')) {
                        Artisan::call('migrate', ['--force' => true]);
                        Artisan::call('db:seed', ['--force' => true]);
                    } elseif (\App\Models\User::query()->count() === 0 || \App\Models\Exercise::query()->count() < 20 || \App\Models\Recipe::query()->count() < 16) {
                        Artisan::call('db:seed', ['--force' => true]);
                    }
                    @file_put_contents($flagFile, (string) time());
                } catch (\Throwable) {
                    // Biarkan request berlanjut jika database masih dalam proses inisialisasi.
                }
            }
        }

        // Teruskan variabel folder temporary Windows (TEMP/TMP) ke child process `php artisan serve` agar upload file berjalan lancar.
        if ($this->app->runningInConsole()) {
            ServeCommand::$passthroughVariables = array_values(array_unique([
                ...ServeCommand::$passthroughVariables,
                'TEMP',
                'TMP',
                'TMPDIR',
                'USERPROFILE',
            ]));
        }

        Auth::viaRequest('jwt', function (Request $request): ?User {
            $jwtService = $this->app->make(JwtService::class);

            try {
                $token = $jwtService->extractTokenFromRequest($request);
                $payload = $jwtService->decodeToken($token);
            } catch (JwtAuthenticationException) {
                return null;
            }

            $userId = $payload['sub'] ?? $payload['userId'] ?? null;

            return $userId !== null ? User::query()->find($userId) : null;
        });
    }
}
