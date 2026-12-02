<?php

namespace App\Http\Middleware;

use App\Exceptions\JwtAuthenticationException;
use App\Models\User;
use App\Services\JwtService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware JWT untuk memproteksi endpoint REST API.
 * Menolak request tanpa token atau dengan token tidak valid dengan status 401 Unauthorized.
 */
class JwtMiddleware
{
    public function __construct(
        private readonly JwtService $jwtService,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        try {
            $token = $this->jwtService->extractTokenFromRequest($request);
            $payload = $this->jwtService->decodeToken($token);
        } catch (JwtAuthenticationException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 401);
        }

        $userId = $payload['sub'] ?? $payload['userId'] ?? null;
        $user = $userId !== null ? User::query()->find($userId) : null;

        if (! $user) {
            return response()->json([
                'message' => 'Token is invalid.',
            ], 401);
        }

        Auth::setUser($user);
        $request->setUserResolver(static fn () => $user);
        $request->attributes->set('jwt_token', $token);
        $request->attributes->set('jwt_payload', $payload);

        return $next($request);
    }
}
