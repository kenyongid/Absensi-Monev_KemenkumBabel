<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!DB::table('roles')->where('name', 'Duta Layanan')->exists()) {
            DB::table('roles')->insert([
                'name' => 'Duta Layanan',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Pertahankan divisi dan penugasan pegawai yang mungkin sudah memakai data ini.
    }
};
