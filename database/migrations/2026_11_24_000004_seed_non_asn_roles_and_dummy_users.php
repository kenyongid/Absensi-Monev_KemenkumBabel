<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Pertahankan nama ini pada riwayat migration lama. Data demo kini opt-in.
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No need to delete dummy data on rollback
    }
};
