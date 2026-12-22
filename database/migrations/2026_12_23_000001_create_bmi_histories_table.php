<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bmi_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->decimal('weight', 5, 1);
            $table->decimal('height', 5, 1);
            $table->decimal('bmi_value', 4, 1);
            $table->string('category', 60);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bmi_histories');
    }
};
