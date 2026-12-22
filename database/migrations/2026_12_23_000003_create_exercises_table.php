<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exercises', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name', 120);
            $table->string('category', 50);
            $table->string('difficulty', 30);
            $table->unsignedSmallInteger('duration_minutes')->default(20);
            $table->unsignedSmallInteger('calories_burned')->default(160);
            $table->unsignedTinyInteger('day_of_week')->default(1);
            $table->string('plan_name', 120);
            $table->text('plan_description')->nullable();
            $table->string('sets', 30)->nullable();
            $table->string('reps', 40)->nullable();
            $table->text('description');
            $table->json('steps')->nullable();
            $table->string('image_url');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exercises');
    }
};
