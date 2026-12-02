<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Menambahkan kolom image setelah kolom deskripsi tanpa merusak data lama.
        Schema::table('programs', function (Blueprint $table): void {
            $table->string('image')->nullable()->after('deskripsi');
        });
    }

    /**
     * Batalkan perubahan migration dengan menghapus kolom image jika di-rollback.
     */
    public function down(): void
    {
        Schema::table('programs', function (Blueprint $table): void {
            $table->dropColumn('image');
        });
    }
};
