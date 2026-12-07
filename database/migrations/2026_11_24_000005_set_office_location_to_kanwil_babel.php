<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Lokasi awal sudah dibuat oleh migration sebelumnya.
        // Biarkan lokasi, radius, dan jam yang telah dikalibrasi tetap tersimpan.
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No-op
    }
};
