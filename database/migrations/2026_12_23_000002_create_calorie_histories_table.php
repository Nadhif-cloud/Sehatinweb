<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calorie_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('age');
            $table->string('gender', 16);
            $table->decimal('weight_kg', 5, 1);
            $table->decimal('height_cm', 5, 1);
            $table->decimal('activity_level', 4, 3);
            $table->unsignedInteger('bmr');
            $table->unsignedInteger('tdee');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calorie_histories');
    }
};
