<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_personalization_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('tujuan', 40)->nullable();
            $table->string('level_latihan', 30)->nullable();
            $table->json('kondisi_cedera')->nullable();
            $table->json('alergi')->nullable();
            $table->string('alergi_lainnya', 255)->nullable();
            $table->string('preferensi_makan', 40)->nullable();
            $table->text('catatan_tambahan')->nullable();
            $table->timestamps();
        });

        Schema::table('exercises', function (Blueprint $table) {
            $table->string('level', 20)->default('pemula')->after('difficulty');
            $table->string('dampak', 20)->default('low_impact')->after('level');
            $table->string('fokus', 30)->default('fleksibilitas')->after('dampak');
            $table->json('hindari_untuk')->nullable()->after('fokus');
        });

        Schema::table('recipes', function (Blueprint $table) {
            $table->json('kategori_diet')->nullable()->after('category');
            $table->json('alergen')->nullable()->after('kategori_diet');
        });

        Schema::create('personal_recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('source', 20)->default('fallback');
            $table->string('model_used', 80)->nullable();
            $table->text('ringkasan');
            $table->json('latihan');
            $table->json('resep');
            $table->unsignedSmallInteger('target_kalori')->default(2000);
            $table->text('catatan_keamanan')->nullable();
            $table->json('profile_snapshot')->nullable();
            $table->timestamp('generated_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personal_recommendations');

        Schema::table('recipes', function (Blueprint $table) {
            $table->dropColumn(['kategori_diet', 'alergen']);
        });

        Schema::table('exercises', function (Blueprint $table) {
            $table->dropColumn(['level', 'dampak', 'fokus', 'hindari_untuk']);
        });

        Schema::dropIfExists('user_personalization_profiles');
    }
};
