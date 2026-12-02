<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * Menangani autentikasi berbasis JWT untuk REST API Sehatin.
 */
class AuthApiController extends Controller
{
    public function __construct(
        private readonly JwtService $jwtService,
    ) {}

    /**
     * POST /api/login: Verifikasi kredensial user dan kembalikan JWT access_token.
     */
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $user = User::query()->where('email', $credentials['email'])->first();

        if (! $user) {
            return response()->json([
                'message' => 'User tidak ditemukan.',
            ], 401);
        }

        if (! Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'message' => 'Password salah.',
            ], 401);
        }

        $token = $this->jwtService->generateToken($user);

        return response()->json([
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => $this->jwtService->getTtl(),
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
        ]);
    }

    /**
     * POST /api/register: Daftarkan akun baru dan langsung terbitkan JWT access_token.
     */
    public function register(Request $request): JsonResponse
    {
        $rules = [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
        ];

        if ($request->has('password_confirmation')) {
            $rules['password'][] = 'confirmed';
        }

        $validated = $request->validate($rules, [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.max' => 'Nama lengkap maksimal 100 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email tersebut sudah terdaftar.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
        ]);

        $token = $this->jwtService->generateToken($user);

        return response()->json([
            'message' => 'Registrasi berhasil.',
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => $this->jwtService->getTtl(),
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
        ], 201);
    }

    /**
     * GET /api/me: Ambil profil user berdasarkan Bearer JWT yang sedang aktif.
     */
    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'payload' => $request->attributes->get('jwt_payload'),
        ]);
    }

    /**
     * POST /api/logout: Nonaktifkan JWT yang sedang digunakan.
     */
    public function logout(Request $request): JsonResponse
    {
        $token = (string) $request->attributes->get('jwt_token', '');
        if ($token !== '') {
            $this->jwtService->revokeToken($token);
        }

        return response()->json([
            'message' => 'Logout berhasil. Token telah dinonaktifkan.',
        ]);
    }
}
