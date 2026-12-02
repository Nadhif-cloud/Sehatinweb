<?php

namespace Tests\Feature;

use App\Models\Program;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class JwtAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_task_01_login_succeeds_with_valid_credentials_and_returns_hs256_jwt(): void
    {
        $user = User::factory()->create([
            'name' => 'User Sehatin',
            'email' => 'user@example.com',
            'password' => 'password',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'user@example.com',
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'access_token',
                'token_type',
                'expires_in',
                'user' => ['id', 'name', 'email'],
            ])
            ->assertJson([
                'token_type' => 'bearer',
                'user' => [
                    'id' => $user->id,
                    'name' => 'User Sehatin',
                    'email' => 'user@example.com',
                ],
            ]);

        $token = $response->json('access_token');
        $this->assertStringStartsWith('eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.', $token);
        $this->assertCount(3, explode('.', $token));
    }

    public function test_task_01_login_fails_when_password_is_wrong(): void
    {
        User::factory()->create([
            'email' => 'user@example.com',
            'password' => 'password',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'user@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(401)
            ->assertExactJson(['message' => 'Password salah.']);
    }

    public function test_task_01_login_fails_when_user_is_not_found(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => 'tidakada@example.com',
            'password' => 'password',
        ]);

        $response->assertStatus(401)
            ->assertExactJson(['message' => 'User tidak ditemukan.']);
    }

    public function test_api_register_creates_user_and_returns_jwt(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Mahasiswa Baru',
            'email' => 'mahasiswa@sehatin.id',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('token_type', 'bearer')
            ->assertJsonPath('user.email', 'mahasiswa@sehatin.id');

        $this->assertDatabaseHas('users', ['email' => 'mahasiswa@sehatin.id']);
    }

    public function test_task_02_and_03_protected_program_endpoints_reject_requests_without_token(): void
    {
        $program = Program::create([
            'nama' => 'Kalkulator BMI',
            'deskripsi' => 'Hitung indeks massa tubuh.',
        ]);

        $this->getJson('/api/programs')
            ->assertStatus(401)
            ->assertExactJson(['message' => 'Unauthenticated.']);

        $this->postJson('/api/programs', ['nama' => 'Baru', 'deskripsi' => 'Tes'])
            ->assertStatus(401);

        $this->putJson("/api/programs/{$program->id}", ['nama' => 'Ubah', 'deskripsi' => 'Tes'])
            ->assertStatus(401);

        $this->deleteJson("/api/programs/{$program->id}")
            ->assertStatus(401);
    }

    public function test_task_02_and_03_protected_program_endpoints_reject_invalid_and_tampered_tokens(): void
    {
        $user = User::factory()->create(['password' => 'password']);
        $login = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $validToken = $login->json('access_token');
        $tamperedToken = substr($validToken, 0, -4).'xxxx';

        $this->withHeaders(['Authorization' => 'Bearer invalidtoken'])
            ->getJson('/api/programs')
            ->assertStatus(401)
            ->assertExactJson(['message' => 'Token is invalid.']);

        $this->withHeaders(['Authorization' => "Bearer {$tamperedToken}"])
            ->getJson('/api/programs')
            ->assertStatus(401)
            ->assertExactJson(['message' => 'Token is invalid.']);
    }

    public function test_task_02_and_03_valid_token_can_access_all_program_crud_operations_and_logout_revokes_token(): void
    {
        $user = User::factory()->create([
            'email' => 'user@example.com',
            'password' => 'password',
        ]);

        $token = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->json('access_token');

        $headers = ['Authorization' => "Bearer {$token}"];

        // Create
        $created = $this->withHeaders($headers)->postJson('/api/programs', [
            'nama' => 'Latihan Kardio Pagi',
            'deskripsi' => 'Sesi latihan ringan 20 menit sebelum kuliah.',
        ]);
        $created->assertStatus(201)
            ->assertJsonPath('data.nama', 'Latihan Kardio Pagi');

        $programId = $created->json('data.id');

        // Index
        $this->withHeaders($headers)->getJson('/api/programs')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        // Update
        $this->withHeaders($headers)->putJson("/api/programs/{$programId}", [
            'nama' => 'Latihan Kardio Sore',
            'deskripsi' => 'Diperbarui menjadi sesi sore.',
        ])->assertOk()
            ->assertJsonPath('data.nama', 'Latihan Kardio Sore');

        // Delete
        $this->withHeaders($headers)->deleteJson("/api/programs/{$programId}")
            ->assertOk();

        // Logout revokes token
        $this->withHeaders($headers)->postJson('/api/logout')
            ->assertOk();

        $this->withHeaders($headers)->getJson('/api/programs')
            ->assertStatus(401)
            ->assertExactJson(['message' => 'Token is invalid.']);
    }

    public function test_expired_jwt_token_is_rejected_with_401(): void
    {
        config(['jwt.ttl' => 60]);
        $user = User::factory()->create(['password' => 'password']);

        Carbon::setTestNow(now());
        $token = app(JwtService::class)->generateToken($user);

        // Simulasikan waktu melompat melewati masa berlaku token
        $future = time() + 120;
        $header = rtrim(strtr(base64_encode(json_encode(['alg' => 'HS256', 'typ' => 'JWT'])), '+/', '-_'), '=');
        $payload = rtrim(strtr(base64_encode(json_encode([
            'sub' => $user->id,
            'userId' => $user->id,
            'email' => $user->email,
            'iat' => $future - 300,
            'exp' => time() - 10,
        ])), '+/', '-_'), '=');
        $secret = config('jwt.secret');
        if (str_starts_with($secret, 'base64:')) {
            $secret = base64_decode(substr($secret, 7), true);
        }
        $sig = rtrim(strtr(base64_encode(hash_hmac('sha256', "{$header}.{$payload}", $secret, true)), '+/', '-_'), '=');
        $expiredToken = "{$header}.{$payload}.{$sig}";

        $this->withHeaders(['Authorization' => "Bearer {$expiredToken}"])
            ->getJson('/api/programs')
            ->assertStatus(401)
            ->assertExactJson(['message' => 'Token has expired.']);

        $this->assertNotEmpty($token);
        Carbon::setTestNow();
    }
}
