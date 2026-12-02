<?php

namespace App\Http\Controllers;

use App\Exceptions\JwtAuthenticationException;
use App\Models\Program;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/**
 * Menangani alur Login, Registrasi, Logout, dan Halaman Selamat Datang (Welcome Hub) pada web.
 */
class AuthController extends Controller
{
    public function __construct(
        private readonly JwtService $jwtService,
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
            ->with('auth_success', 'Autentikasi berhasil! Sesi web dan token JWT Anda kini aktif.');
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
            ->with('auth_success', 'Akun berhasil dibuat! Selamat bergabung di ekosistem kesehatan Sehatin.');
    }

    /**
     * Halaman Selamat Datang khusus setelah login/registrasi (tidak langsung ke landing page).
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

        return view('auth.welcome', [
            'user' => $user,
            'jwtToken' => $token,
            'jwtPayload' => $payload,
            'jwtTtl' => $this->jwtService->getTtl(),
            'programs' => $programs,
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
            ->with('status', 'Anda telah keluar dengan aman dan token JWT sesi ini telah dinonaktifkan.');
    }

    /**
     * Endpoint ringan bagi halaman statis sehatin.html untuk menyesuaikan tombol navigasi.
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
            'programs_url' => route('programs.index'),
            'logout_url' => route('logout'),
            'csrf_token' => csrf_token(),
        ]);
    }
}
