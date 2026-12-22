<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recipes', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name', 140);
            $table->string('category', 40);
            $table->text('description');
            $table->unsignedSmallInteger('prep_time_minutes')->default(15);
            $table->unsignedSmallInteger('calories')->default(350);
            $table->unsignedSmallInteger('protein_g')->default(22);
            $table->unsignedSmallInteger('carbs_g')->default(38);
            $table->unsignedSmallInteger('fat_g')->default(11);
            $table->json('ingredients');
            $table->json('instructions');
            $table->string('image_url');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recipes');
    }
};
