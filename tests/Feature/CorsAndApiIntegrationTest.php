<?php

namespace Tests\Feature;

use App\Models\Program;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CorsAndApiIntegrationTest extends TestCase
{
    use RefreshDatabase;

    // Task 1: Pastikan origin localhost:3000 diizinkan pada request preflight dan login.
    public function test_task_01_cors_allows_configured_frontend_origin_on_preflight_and_api_requests(): void
    {
        $preflight = $this->withHeaders([
            'Origin' => 'http://localhost:3000',
            'Access-Control-Request-Method' => 'POST',
            'Access-Control-Request-Headers' => 'Authorization, Content-Type',
        ])->options('/api/programs');

        $preflight->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000');

        User::factory()->create([
            'email' => 'user@example.com',
            'password' => 'password',
        ]);

        $loginResponse = $this->withHeaders([
            'Origin' => 'http://localhost:3000',
        ])->postJson('/api/login', [
            'email' => 'user@example.com',
            'password' => 'password',
        ]);

        $loginResponse->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000');
    }

    // Task 1: Pastikan origin luar yang tidak terdaftar tidak diberi izin CORS.
    public function test_task_01_cors_does_not_allow_unlisted_foreign_origin(): void
    {
        $response = $this->withHeaders([
            'Origin' => 'https://untrusted.example.com',
        ])->getJson('/api/programs');

        $response->assertStatus(401);
        $this->assertNull($response->headers->get('Access-Control-Allow-Origin'));
    }

    // Task 2 & 3: Uji alur login, tampil data, tambah, ubah, upload gambar, dan hapus lintas origin.
    public function test_task_02_and_03_frontend_api_integration_supports_full_crud_with_cors_and_jwt(): void
    {
        Storage::fake('public');

        User::factory()->create([
            'email' => 'user@example.com',
            'password' => 'password',
        ]);

        // 1. Login dari origin http://localhost:3000
        $login = $this->withHeaders(['Origin' => 'http://localhost:3000'])
            ->postJson('/api/login', [
                'email' => 'user@example.com',
                'password' => 'password',
            ]);

        $login->assertOk();
        $token = $login->json('access_token');

        $authHeaders = [
            'Origin' => 'http://localhost:3000',
            'Authorization' => "Bearer {$token}",
        ];

        // 2. Create via JSON payload (Slide 06)
        $createJson = $this->withHeaders($authHeaders)->postJson('/api/programs', [
            'nama' => 'Yoga Pagi Sehatin',
            'deskripsi' => 'Latihan pernapasan dan fleksibilitas tubuh selama 20 menit.',
        ]);

        $createJson->assertStatus(201)
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000')
            ->assertJsonPath('data.nama', 'Yoga Pagi Sehatin');

        $programId = $createJson->json('data.id');

        // 3. Consume GET /api/programs (Task 02)
        $index = $this->withHeaders($authHeaders)->getJson('/api/programs');
        $index->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nama', 'Yoga Pagi Sehatin');

        // 4. Update via PUT JSON (Task 03)
        $updateJson = $this->withHeaders($authHeaders)->putJson("/api/programs/{$programId}", [
            'nama' => 'Yoga & Pilates Pagi',
            'deskripsi' => 'Kombinasi gerakan yoga dan pilates ringan.',
        ]);
        $updateJson->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000')
            ->assertJsonPath('data.nama', 'Yoga & Pilates Pagi');

        // 5. Update gambar via FormData POST + _method=PUT (Slide 08 + Task 03)
        $imageFile = UploadedFile::fake()->image('yoga.jpg', 600, 400)->size(500);
        $updateMultipart = $this->withHeaders($authHeaders)->post("/api/programs/{$programId}", [
            '_method' => 'PUT',
            'nama' => 'Yoga & Pilates Pagi',
            'deskripsi' => 'Dengan foto ilustrasi terbaru.',
            'image' => $imageFile,
        ]);
        $updateMultipart->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000');

        $program = Program::query()->findOrFail($programId);
        $this->assertNotNull($program->image);
        Storage::disk('public')->assertExists($program->image);

        // 6. Delete program via DELETE /api/programs/{id} (Task 03)
        $delete = $this->withHeaders($authHeaders)->deleteJson("/api/programs/{$programId}");
        $delete->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000');

        $this->assertDatabaseMissing('programs', ['id' => $programId]);
        Storage::disk('public')->assertMissing($program->image);
    }
}
