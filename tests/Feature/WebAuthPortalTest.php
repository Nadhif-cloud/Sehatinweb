<?php

namespace Tests\Feature;

use App\Models\Program;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebAuthPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_when_visiting_welcome_or_programs(): void
    {
        $this->get('/welcome')->assertRedirect('/login');
        $this->get('/programs')->assertRedirect('/login');
    }

    public function test_registration_redirects_to_welcome_page_instead_of_landing_page(): void
    {
        $response = $this->post('/register', [
            'name' => 'Nadhif Sehatin',
            'email' => 'nadhif@sehatin.id',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('welcome'));
        $this->assertAuthenticated();
        $this->assertNotEmpty(session('jwt_token'));
    }

    public function test_login_redirects_to_welcome_page_and_renders_active_jwt_and_programs(): void
    {
        $user = User::factory()->create([
            'name' => 'User Sehatin',
            'email' => 'user@example.com',
            'password' => 'password',
        ]);

        Program::create([
            'nama' => 'Daily Plan Adaptif',
            'deskripsi' => 'Rencana kesehatan harian pintar.',
        ]);

        $loginResponse = $this->post('/login', [
            'email' => 'user@example.com',
            'password' => 'password',
        ]);

        $loginResponse->assertRedirect(route('welcome'));
        $this->assertAuthenticatedAs($user);

        $welcomePage = $this->get('/welcome');
        $welcomePage->assertOk()
            ->assertSee('User Sehatin')
            ->assertSee('Daily Plan Adaptif')
            ->assertSee('eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9');
    }

    public function test_authenticated_user_visiting_login_is_redirected_to_welcome_hub(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/login')
            ->assertRedirect('/welcome');
    }

    public function test_logout_invalidates_session_and_revokes_session_jwt(): void
    {
        User::factory()->create([
            'email' => 'user@example.com',
            'password' => 'password',
        ]);

        $this->post('/login', [
            'email' => 'user@example.com',
            'password' => 'password',
        ]);

        $token = session('jwt_token');
        $this->assertNotEmpty($token);

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();

        // Token dari sesi yang telah logout tidak lagi diterima oleh API
        $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->getJson('/api/programs')
            ->assertStatus(401);
    }
}
