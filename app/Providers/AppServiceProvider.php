<?php

namespace App\Providers;

use App\Exceptions\JwtAuthenticationException;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
