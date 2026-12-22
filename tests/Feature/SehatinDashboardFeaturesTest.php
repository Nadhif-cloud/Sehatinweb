<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\Recipe;
use App\Models\User;
use Database\Seeders\SehatinContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SehatinDashboardFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_calculate_and_manage_bmi_history(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard.bmi'))
            ->assertOk()
            ->assertSee('Kalkulator');

        $this->actingAs($user)
            ->followingRedirects()
            ->post(route('dashboard.bmi.store'), [
                'weight' => 65,
                'height' => 170,
            ])
            ->assertOk()
            ->assertSee('22.5')
            ->assertSee('Berat Badan Ideal');

        $this->assertDatabaseHas('bmi_histories', [
            'user_id' => $user->id,
            'weight' => 65,
            'height' => 170,
            'bmi_value' => 22.5,
            'category' => 'Berat Badan Ideal',
        ]);

        $history = $user->bmiHistories()->firstOrFail();

        $this->actingAs($user)
            ->delete(route('dashboard.bmi.destroy', $history))
            ->assertRedirect(route('dashboard.bmi'));

        $this->assertDatabaseMissing('bmi_histories', ['id' => $history->id]);
    }

    public function test_authenticated_user_can_calculate_and_manage_calorie_history(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard.calorie'))
            ->assertOk()
            ->assertSee('Kalori');

        $this->actingAs($user)
            ->followingRedirects()
            ->post(route('dashboard.calorie.store'), [
                'age' => 22,
                'gender' => 'male',
                'weight_kg' => 65,
                'height_cm' => 170,
                'activity_level' => 1.55,
            ])
            ->assertOk()
            ->assertSee('2.492')
            ->assertSee('1.608');

        $this->assertDatabaseHas('calorie_histories', [
            'user_id' => $user->id,
            'bmr' => 1608,
            'tdee' => 2492,
        ]);

        $history = $user->calorieHistories()->firstOrFail();

        $this->actingAs($user)
            ->delete(route('dashboard.calorie.destroy', $history))
            ->assertRedirect(route('dashboard.calorie'));

        $this->assertDatabaseMissing('calorie_histories', ['id' => $history->id]);
    }

    public function test_exercises_recipes_and_favorites_workflow_works_end_to_end(): void
    {
        $this->seed(SehatinContentSeeder::class);
        $user = User::factory()->create();

        $exercise = Exercise::query()->firstOrFail();
        $recipe = Recipe::query()->firstOrFail();

        // Program latihan mingguan & detail
        $this->actingAs($user)
            ->get(route('dashboard.exercises', ['day' => $exercise->day_of_week]))
            ->assertOk()
            ->assertSee($exercise->name);

        $this->actingAs($user)
            ->get(route('dashboard.exercises.show', $exercise))
            ->assertOk()
            ->assertSee($exercise->name);

        // Inspirasi makanan & filter + detail
        $this->actingAs($user)
            ->get(route('dashboard.recipes', ['category' => $recipe->category]))
            ->assertOk()
            ->assertSee($recipe->name);

        $this->actingAs($user)
            ->get(route('dashboard.recipes.show', $recipe))
            ->assertOk()
            ->assertSee($recipe->name);

        // Toggle favorit via JSON API
        $this->actingAs($user)
            ->postJson(route('dashboard.favorites.toggle'), [
                'type' => 'recipe',
                'item_id' => $recipe->id,
            ])
            ->assertOk()
            ->assertJson(['favorited' => true]);

        $this->actingAs($user)
            ->get(route('dashboard.favorites'))
            ->assertOk()
            ->assertSee($recipe->name);

        // Toggle lagi untuk menghapus dari favorit
        $this->actingAs($user)
            ->postJson(route('dashboard.favorites.toggle'), [
                'type' => 'recipe',
                'item_id' => $recipe->id,
            ])
            ->assertOk()
            ->assertJson(['favorited' => false]);
    }

    public function test_user_can_update_profile_password_and_view_public_pages(): void
    {
        $user = User::factory()->create([
            'name' => 'Nama Awal',
            'password' => 'oldpass123',
        ]);

        $this->actingAs($user)
            ->put(route('dashboard.settings.profile'), [
                'name' => 'Nadhif Sehatin',
            ])
            ->assertRedirect(route('dashboard.settings'));

        $this->assertSame('Nadhif Sehatin', $user->fresh()->name);

        $this->actingAs($user)
            ->put(route('dashboard.settings.password'), [
                'password' => 'newpass123',
                'password_confirmation' => 'newpass123',
            ])
            ->assertRedirect(route('dashboard.settings'));

        $this->assertTrue(Hash::check('newpass123', $user->fresh()->password));

        // Halaman informasi publik
        $this->get(route('pages.contact'))->assertOk()->assertSee('Hubungi');
        $this->get(route('pages.privacy'))->assertOk()->assertSee('Kebijakan');
        $this->get(route('pages.terms'))->assertOk()->assertSee('Syarat');
    }

    public function test_only_admin_can_access_programs_management_and_see_admin_sidebar(): void
    {
        $regularUser = User::factory()->create(['role' => 'user']);
        $adminUser = User::factory()->admin()->create();

        // User biasa tidak melihat menu Kelola Program dan mendapat 403 saat membuka /programs.
        $this->actingAs($regularUser)
            ->get(route('welcome'))
            ->assertOk()
            ->assertDontSee('Kelola Program');

        $this->actingAs($regularUser)
            ->get(route('programs.index'))
            ->assertForbidden();

        // Admin melihat menu Kelola Program dan dapat mengakses halaman /programs.
        $this->actingAs($adminUser)
            ->get(route('welcome'))
            ->assertOk()
            ->assertSee('Kelola Program');

        $this->actingAs($adminUser)
            ->get(route('programs.index'))
            ->assertOk()
            ->assertSee('Kelola Program Sehatin');
    }

    public function test_smart_daily_plan_hydration_tracker_and_workout_completion_work(): void
    {
        $this->seed(SehatinContentSeeder::class);
        $user = User::factory()->create();
        $exercise = Exercise::query()->firstOrFail();

        // 1. Smart Daily Plan di Beranda mendukung ganti goal (Defisit / Seimbang / Surplus)
        $this->actingAs($user)
            ->get(route('welcome', ['goal' => 'defisit']))
            ->assertOk()
            ->assertSee('Smart Daily Plan')
            ->assertSee('Defisit Kalori Terukur');

        // 2. Hydration Tracker (+1 gelas & persisten ke tabel water_logs)
        $this->actingAs($user)
            ->postJson(route('dashboard.water.update'), ['delta' => 1])
            ->assertOk()
            ->assertJson(['glasses' => 1, 'ml' => 250]);

        $this->assertDatabaseHas('water_logs', [
            'user_id' => $user->id,
            'glasses' => 1,
        ]);

        // 3. Menyelesaikan sesi Live Workout Timer mencatat ke workout_sessions & menaikkan streak
        $this->actingAs($user)
            ->postJson(route('dashboard.exercises.complete', $exercise), ['duration_minutes' => 25])
            ->assertStatus(201)
            ->assertJsonPath('streak_days', 1);

        $this->assertDatabaseHas('workout_sessions', [
            'user_id' => $user->id,
            'exercise_id' => $exercise->id,
        ]);

        // 4. Aktivitas latihan selesai muncul di Beranda & grafik tren BMI tampil saat >= 2 data
        $this->actingAs($user)->post(route('dashboard.bmi.store'), ['weight' => 68, 'height' => 170]);
        $this->actingAs($user)->post(route('dashboard.bmi.store'), ['weight' => 65, 'height' => 170]);

        $this->actingAs($user)
            ->get(route('dashboard.bmi'))
            ->assertOk()
            ->assertSee('Grafik Tren Progres BMI');
    }
}
