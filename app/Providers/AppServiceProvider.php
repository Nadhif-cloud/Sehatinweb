<?php

namespace App\Providers;

use App\Exceptions\JwtAuthenticationException;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
        // Paksa skema HTTPS di produksi atau saat diakses lewat reverse proxy HTTPS (Render, Railway, ngrok).
        if ($this->app->environment('production') || request()->header('X-Forwarded-Proto') === 'https') {
            URL::forceScheme('https');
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
