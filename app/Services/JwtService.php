<?php

namespace App\Services;

use App\Exceptions\JwtAuthenticationException;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use JsonException;

/**
 * Layanan pembuatan, verifikasi, dan pencabutan JSON Web Token (RFC 7519 - HS256).
 */
class JwtService
{
    /**
     * Membuat JWT baru untuk user yang berhasil terautentikasi.
     */
    public function generateToken(User $user): string
    {
        $now = time();
        $ttl = $this->getTtl();

        $header = [
            'alg' => 'HS256',
            'typ' => 'JWT',
        ];

        $payload = [
            'iss' => config('app.url', 'http://127.0.0.1:8000'),
            'sub' => $user->id,
            'userId' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + $ttl,
            'jti' => (string) Str::uuid(),
        ];

        $headerEncoded = $this->base64UrlEncode(json_encode($header, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
        $payloadEncoded = $this->base64UrlEncode(json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));

        $signingInput = "{$headerEncoded}.{$payloadEncoded}";
        $signature = hash_hmac('sha256', $signingInput, $this->resolveSecret(), true);
        $signatureEncoded = $this->base64UrlEncode($signature);

        return "{$signingInput}.{$signatureEncoded}";
    }

    /**
     * Memvalidasi struktur, tanda tangan HMAC-SHA256, masa berlaku, dan status blacklist JWT.
     *
     * @return array<string, mixed>
     *
     * @throws JwtAuthenticationException
     */
    public function decodeToken(string $token): array
    {
        $token = trim($token);

        if ($token === '') {
            throw new JwtAuthenticationException('Unauthenticated.');
        }

        $segments = explode('.', $token);
        if (count($segments) !== 3) {
            throw new JwtAuthenticationException('Token is invalid.');
        }

        [$headerEncoded, $payloadEncoded, $signatureEncoded] = $segments;

        if ($headerEncoded === '' || $payloadEncoded === '' || $signatureEncoded === '') {
            throw new JwtAuthenticationException('Token is invalid.');
        }

        try {
            $headerJson = $this->base64UrlDecode($headerEncoded);
            $payloadJson = $this->base64UrlDecode($payloadEncoded);
            $providedSignature = $this->base64UrlDecode($signatureEncoded);

            $header = json_decode($headerJson, true, 512, JSON_THROW_ON_ERROR);
            $payload = json_decode($payloadJson, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException|JwtAuthenticationException) {
            throw new JwtAuthenticationException('Token is invalid.');
        }

        if (! is_array($header) || ! is_array($payload)) {
            throw new JwtAuthenticationException('Token is invalid.');
        }

        if (($header['alg'] ?? null) !== 'HS256' || ($header['typ'] ?? null) !== 'JWT') {
            throw new JwtAuthenticationException('Token is invalid.');
        }

        $expectedSignature = hash_hmac(
            'sha256',
            "{$headerEncoded}.{$payloadEncoded}",
            $this->resolveSecret(),
            true
        );

        if (! hash_equals($expectedSignature, $providedSignature)) {
            throw new JwtAuthenticationException('Token is invalid.');
        }

        $now = time();

        if (isset($payload['nbf']) && is_numeric($payload['nbf']) && $now < (int) $payload['nbf']) {
            throw new JwtAuthenticationException('Token is invalid.');
        }

        if (! isset($payload['exp']) || ! is_numeric($payload['exp'])) {
            throw new JwtAuthenticationException('Token is invalid.');
        }

        if ($now >= (int) $payload['exp']) {
            throw new JwtAuthenticationException('Token has expired.');
        }

        if (! empty($payload['jti']) && Cache::has($this->blacklistKey((string) $payload['jti']))) {
            throw new JwtAuthenticationException('Token is invalid.');
        }

        return $payload;
    }

    /**
     * Mencabut (blacklist) token yang sedang aktif hingga waktu kedaluwarsanya habis.
     */
    public function revokeToken(string $token): void
    {
        try {
            $payload = $this->decodeToken($token);
        } catch (JwtAuthenticationException) {
            return;
        }

        if (! empty($payload['jti']) && ! empty($payload['exp'])) {
            $remainingSeconds = max(1, (int) $payload['exp'] - time());
            Cache::put($this->blacklistKey((string) $payload['jti']), true, $remainingSeconds);
        }
    }

    /**
     * Mengambil token dari header Authorization: Bearer <token>.
     *
     * @throws JwtAuthenticationException
     */
    public function extractTokenFromRequest(Request $request): string
    {
        $header = trim((string) $request->header('Authorization', ''));

        if ($header === '') {
            throw new JwtAuthenticationException('Unauthenticated.');
        }

        if (! preg_match('/^Bearer\s+(.+)$/i', $header, $matches)) {
            throw new JwtAuthenticationException('Token is invalid.');
        }

        $token = trim($matches[1]);
        if ($token === '') {
            throw new JwtAuthenticationException('Unauthenticated.');
        }

        return $token;
    }

    /**
     * Masa berlaku token dalam detik.
     */
    public function getTtl(): int
    {
        return max(60, (int) config('jwt.ttl', 3600));
    }

    private function resolveSecret(): string
    {
        $secret = (string) config('jwt.secret', '');

        if ($secret === '') {
            throw new JwtAuthenticationException('JWT secret belum dikonfigurasi.');
        }

        if (str_starts_with($secret, 'base64:')) {
            $decoded = base64_decode(substr($secret, 7), true);
            if ($decoded !== false && $decoded !== '') {
                return $decoded;
            }
        }

        return $secret;
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $data): string
    {
        if (! preg_match('/^[A-Za-z0-9\-_]+$/', $data)) {
            throw new JwtAuthenticationException('Token is invalid.');
        }

        $remainder = strlen($data) % 4;
        if ($remainder === 1) {
            throw new JwtAuthenticationException('Token is invalid.');
        }

        if ($remainder > 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode(strtr($data, '-_', '+/'), true);
        if ($decoded === false) {
            throw new JwtAuthenticationException('Token is invalid.');
        }

        return $decoded;
    }

    private function blacklistKey(string $jti): string
    {
        return "jwt:blacklist:{$jti}";
    }
}
