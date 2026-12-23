<?php

namespace Tests\Feature;

use App\Models\CalorieHistory;
use App\Models\Exercise;
use App\Models\PersonalRecommendation;
use App\Models\Recipe;
use App\Models\User;
use App\Models\UserPersonalizationProfile;
use Database\Seeders\SehatinContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PersonalizationRecommendationTest extends TestCase
{
    use RefreshDatabase;

    public function test_existing_user_without_profile_sees_dashboard_and_settings_without_errors(): void
    {
        $this->seed(SehatinContentSeeder::class);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard.settings'))
            ->assertOk()
            ->assertSee('Profil Personalisasi Kesehatan')
            ->assertSee('Profil personalisasi: 0/6 terisi');

        $this->actingAs($user)
            ->get(route('welcome'))
            ->assertOk()
            ->assertSee('Rekomendasi Personal Untukmu')
            ->assertSee('Buat Rekomendasi')
            ->assertSee('Lengkapi profil personalisasimu');
    }

    public function test_user_can_save_personalization_profile_and_completion_counter_updates(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('dashboard.settings.personalization'), [
                'tujuan' => 'turun_berat',
                'level_latihan' => 'pemula',
                'kondisi_cedera' => ['lutut'],
                'alergi' => ['kacang'],
                'preferensi_makan' => 'vegetarian',
                'catatan_tambahan' => 'Latihan 20 menit pagi hari',
            ])
            ->assertRedirect(route('dashboard.settings').'#personalisasi');

        $profile = $user->personalizationProfile()->firstOrFail();
        $this->assertSame('turun_berat', $profile->tujuan);
        $this->assertSame('pemula', $profile->level_latihan);
        $this->assertSame(['lutut'], $profile->kondisi_cedera);
        $this->assertSame(['kacang'], $profile->alergi);
        $this->assertSame('vegetarian', $profile->preferensi_makan);
        $this->assertSame(6, $profile->completionSummary()['filled']);

        $this->actingAs($user)
            ->get(route('dashboard.settings'))
            ->assertOk()
            ->assertSee('Profil personalisasi: 6/6 terisi');
    }

    public function test_gemini_recommendation_applies_double_guardrail_anonymizes_payload_and_persists(): void
    {
        $this->seed(SehatinContentSeeder::class);

        $user = User::factory()->create([
            'name' => 'Rahasia Identitas Nama',
            'email' => 'rahasia.email@example.test',
        ]);

        CalorieHistory::query()->create([
            'user_id' => $user->id,
            'age' => 24,
            'gender' => 'male',
            'weight_kg' => 78,
            'height_cm' => 170,
            'activity_level' => 1.55,
            'bmr' => 1700,
            'tdee' => 2400,
        ]);

        UserPersonalizationProfile::query()->create([
            'user_id' => $user->id,
            'tujuan' => 'turun_berat',
            'level_latihan' => 'pemula',
            'kondisi_cedera' => ['lutut'],
            'alergi' => ['kacang'],
            'preferensi_makan' => 'vegetarian',
        ]);

        // Ambil 1 latihan berbahaya (high impact / lutut), 1 latihan aman, 1 resep berkacang/non-veg, 1 resep aman
        $unsafeExercise = Exercise::query()->where('dampak', 'high_impact')->firstOrFail();
        $safeExercise = Exercise::query()->where('slug', 'peregangan-tulang-belakang-bahu')->firstOrFail();
        $unsafeRecipeNut = Recipe::query()->where('slug', 'smoothie-bowl-buah-naga-berry')->firstOrFail();
        $unsafeRecipeMeat = Recipe::query()->where('slug', 'dada-ayam-herbal-quinoa-hangat')->firstOrFail();
        $safeRecipe = Recipe::query()->where('slug', 'smoothie-mangga-bayam-energi')->firstOrFail();

        config([
            'services.gemini.api_key' => 'test-fake-gemini-key',
            'services.gemini.model' => 'gemini-3.5-flash-lite',
        ]);

        // Simulasikan Gemini mencoba menyusupkan ID terlarang + ID karangan 99999 bersama ID aman.
        $mockJson = json_encode([
            'ringkasan' => 'Rencana personal rendah benturan untuk membantu penurunan berat badan yang aman bagi lutut Anda.',
            'latihan' => [
                ['id' => $unsafeExercise->id, 'hari' => 'Selasa', 'alasan' => 'Harusnya dibuang guardrail'],
                ['id' => 99999, 'hari' => 'Rabu', 'alasan' => 'ID karangan AI'],
                ['id' => $safeExercise->id, 'hari' => 'Rabu', 'alasan' => 'Aman untuk lutut dan cocok pemula.'],
            ],
            'resep' => [
                ['id' => $unsafeRecipeNut->id, 'alasan' => 'Mengandung almond, harus dibuang'],
                ['id' => $unsafeRecipeMeat->id, 'alasan' => 'Bukan vegetarian, harus dibuang'],
                ['id' => 88888, 'alasan' => 'ID resep karangan AI'],
                ['id' => $safeRecipe->id, 'alasan' => 'Vegetarian, bebas kacang, dan rendah kalori.'],
            ],
            'target_kalori' => 2050,
            'catatan_keamanan' => 'Hindari lompatan berat.',
        ], JSON_THROW_ON_ERROR);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [['text' => $mockJson]],
                    ],
                ]],
            ], 200),
        ]);

        $response = $this->actingAs($user)
            ->postJson(route('api.personal-recommendation'))
            ->assertOk()
            ->assertJsonPath('data.source', 'gemini')
            ->assertJsonPath('data.target_kalori', 2050);

        $data = $response->json('data');

        // Pastikan hanya latihan & resep aman yang lolos ke output akhir.
        $this->assertSame([$safeExercise->id], array_column($data['latihan'], 'id'));
        $this->assertSame([$safeRecipe->id], array_column($data['resep'], 'id'));

        // Pastikan data sensitif (nama & email) TIDAK pernah dikirim ke Gemini.
        Http::assertSent(function (HttpClientRequest $request): bool {
            $body = $request->body();

            return ! str_contains($body, 'Rahasia Identitas Nama')
                && ! str_contains($body, 'rahasia.email@example.test');
        });
        Http::assertSentCount(1);

        // Pastikan tersimpan di database dan halaman /welcome menampilkannya TANPA memanggil API lagi.
        $this->assertDatabaseHas('personal_recommendations', [
            'user_id' => $user->id,
            'source' => 'gemini',
            'target_kalori' => 2050,
        ]);

        $this->actingAs($user)
            ->get(route('welcome'))
            ->assertOk()
            ->assertSee($safeExercise->name)
            ->assertSee($safeRecipe->name)
            ->assertSee('Perbarui Rekomendasi');

        Http::assertSentCount(1);
    }

    public function test_malformed_gemini_json_retries_once_then_uses_safe_rule_based_fallback(): void
    {
        $this->seed(SehatinContentSeeder::class);
        $user = User::factory()->create();

        UserPersonalizationProfile::query()->create([
            'user_id' => $user->id,
            'tujuan' => 'turun_berat',
            'level_latihan' => 'pemula',
            'kondisi_cedera' => ['lutut'],
            'alergi' => ['kacang'],
            'preferensi_makan' => 'vegetarian',
        ]);

        config(['services.gemini.api_key' => 'test-fake-gemini-key']);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::sequence()
                ->push(['candidates' => [['content' => ['parts' => [['text' => 'bukan json valid']]]]]], 200)
                ->push(['candidates' => [['content' => ['parts' => [['text' => '{rusak']]]]]], 200),
        ]);

        $response = $this->actingAs($user)
            ->postJson(route('api.personal-recommendation'))
            ->assertOk()
            ->assertJsonPath('data.source', 'fallback');

        // Tepat 2 panggilan (1 utama + maksimal 1 ulangan).
        Http::assertSentCount(2);

        $this->assertSafeForKneeNutFreeVegetarian($response->json('data'));
    }

    public function test_empty_gemini_api_key_gracefully_returns_safe_rule_based_fallback(): void
    {
        $this->seed(SehatinContentSeeder::class);
        $user = User::factory()->create();

        UserPersonalizationProfile::query()->create([
            'user_id' => $user->id,
            'tujuan' => 'turun_berat',
            'level_latihan' => 'pemula',
            'kondisi_cedera' => ['lutut'],
            'alergi' => ['kacang'],
            'preferensi_makan' => 'vegetarian',
        ]);

        config(['services.gemini.api_key' => '']);
        Http::fake();

        $response = $this->actingAs($user)
            ->postJson(route('api.personal-recommendation'))
            ->assertOk()
            ->assertJsonPath('data.source', 'fallback');

        Http::assertNothingSent();
        $this->assertSafeForKneeNutFreeVegetarian($response->json('data'));
        $this->assertSame(1, PersonalRecommendation::query()->where('user_id', $user->id)->count());
    }

    public function test_guest_cannot_generate_personal_recommendation(): void
    {
        $this->postJson(route('api.personal-recommendation'))
            ->assertUnauthorized();
    }

    public function test_admin_can_edit_safety_labels_and_regular_user_cannot(): void
    {
        $this->seed(SehatinContentSeeder::class);
        $admin = User::factory()->create(['role' => 'admin']);
        $member = User::factory()->create(['role' => 'user']);

        $exercise = Exercise::query()->firstOrFail();
        $recipe = Recipe::query()->firstOrFail();

        $this->actingAs($member)
            ->put(route('admin.tags.exercise', $exercise), [
                'level' => 'pemula',
                'dampak' => 'low_impact',
                'fokus' => 'fleksibilitas',
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->put(route('admin.tags.exercise', $exercise), [
                'level' => 'lanjut',
                'dampak' => 'high_impact',
                'fokus' => 'kardio',
                'hindari_untuk' => ['lutut', 'punggung'],
            ])
            ->assertRedirect(route('programs.index'));

        $exercise->refresh();
        $this->assertSame('lanjut', $exercise->level);
        $this->assertSame('high_impact', $exercise->dampak);
        $this->assertSame(['lutut', 'punggung'], $exercise->hindari_untuk);

        $this->actingAs($admin)
            ->put(route('admin.tags.recipe', $recipe), [
                'kategori_diet' => ['vegetarian', 'rendah_kalori'],
                'alergen' => ['gluten'],
            ])
            ->assertRedirect(route('programs.index'));

        $recipe->refresh();
        $this->assertSame(['vegetarian', 'rendah_kalori'], $recipe->kategori_diet);
        $this->assertSame(['gluten'], $recipe->alergen);
    }

    public function test_saving_profile_syncs_smart_plan_exercise_filter_recipe_filter_and_auto_refreshes_recommendation(): void
    {
        $this->seed(SehatinContentSeeder::class);
        $this->assertGreaterThanOrEqual(24, Exercise::query()->count());
        $this->assertGreaterThanOrEqual(20, Recipe::query()->count());

        $user = User::factory()->create();

        // Uji kondisi fisik paling ketat: semua cedera utama + semua alergen umum + vegetarian + turun berat.
        $this->actingAs($user)
            ->put(route('dashboard.settings.personalization'), [
                'tujuan' => 'turun_berat',
                'level_latihan' => 'pemula',
                'kondisi_cedera' => ['lutut', 'punggung', 'bahu', 'pergelangan'],
                'alergi' => ['kacang', 'susu', 'telur', 'seafood', 'gluten'],
                'preferensi_makan' => 'vegetarian',
            ])
            ->assertRedirect(route('dashboard.settings').'#personalisasi');

        // Rekomendasi personal otomatis dibuat segera setelah simpan profil.
        $rec = $user->latestPersonalRecommendation()->first();
        $this->assertNotNull($rec);
        $this->assertNotEmpty($rec->latihan);
        $this->assertNotEmpty($rec->resep);

        // Smart Daily Plan di Beranda otomatis tersesuaikan (defisit + 4 menu aman semua alergen & vegetarian).
        $smartPlan = app(\App\Services\SmartPlanService::class)->buildForUser($user);
        $this->assertSame('defisit', $smartPlan['goal']);
        $this->assertTrue($smartPlan['profile_applied']);
        $this->assertCount(4, $smartPlan['meals']);
        foreach ($smartPlan['meals'] as $meal) {
            $this->assertContains('vegetarian', $meal->kategori_diet ?? []);
            $this->assertEmpty($meal->alergen ?? []);
        }

        $this->actingAs($user)
            ->get(route('welcome'))
            ->assertOk()
            ->assertSee('Tersesuaikan Profil');

        // Filter Latihan "Sesuai Profil Saya" hari Selasa: tampilkan low-impact aman, sembunyikan HIIT high-impact.
        $this->actingAs($user)
            ->get(route('dashboard.exercises', ['day' => 2, 'sesuai_profil' => 1]))
            ->assertOk()
            ->assertSee('Kardio Low-Impact Marching')
            ->assertDontSee('Latihan Kardio HIIT 20 Menit')
            ->assertDontSee('Tabata HIIT Atletik Lanjutan');

        // Filter Resep "Sesuai Profil Saya": sembunyikan seafood/almond/susu, tampilkan menu nabati bebas semua alergen.
        $this->actingAs($user)
            ->get(route('dashboard.recipes', ['sesuai_profil' => 1]))
            ->assertOk()
            ->assertSee('Tumis Tempe Brokoli')
            ->assertSee('Pepes Tahu Kemangi')
            ->assertDontSee('Salmon Panggang Asparagus Lemon')
            ->assertDontSee('Smoothie Bowl Buah Naga')
            ->assertDontSee('Parfait Yogurt Yunani');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function assertSafeForKneeNutFreeVegetarian(array $data): void
    {
        $this->assertNotEmpty($data['latihan']);
        $this->assertNotEmpty($data['resep']);

        foreach ($data['latihan'] as $item) {
            $exercise = Exercise::query()->findOrFail($item['id']);
            $this->assertNotSame('high_impact', $exercise->dampak, "Latihan {$exercise->name} melanggar aturan low-impact lutut.");
            $this->assertNotContains('lutut', $exercise->hindari_untuk ?? [], "Latihan {$exercise->name} dilarang untuk cedera lutut.");
        }

        foreach ($data['resep'] as $item) {
            $recipe = Recipe::query()->findOrFail($item['id']);
            $this->assertContains('vegetarian', $recipe->kategori_diet ?? [], "Resep {$recipe->name} bukan vegetarian.");
            $this->assertNotContains('kacang', $recipe->alergen ?? [], "Resep {$recipe->name} mengandung alergen kacang.");
        }
    }
}
