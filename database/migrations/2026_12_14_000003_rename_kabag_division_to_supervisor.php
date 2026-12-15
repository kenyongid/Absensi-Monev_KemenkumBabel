<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $divisions = DB::table('roles')->whereIn('name', ['Kabag (Kepala Bagian)', 'Supervisor'])
                ->orderBy('id')->lockForUpdate()->get();
            $division = $divisions->firstWhere('name', 'Kabag (Kepala Bagian)') ?? $divisions->first();

            if (!$division) {
                DB::table('roles')->insert(['name' => 'Supervisor', 'created_at' => now(), 'updated_at' => now()]);
                return;
            }

            $duplicates = $divisions->pluck('id')->reject(fn ($id) => $id === $division->id);
            if ($duplicates->isNotEmpty()) {
                DB::table('employees')->whereIn('role_id', $duplicates)->update(['role_id' => $division->id]);
                DB::table('roles')->whereIn('id', $duplicates)->delete();
            }

            if ($division->name !== 'Supervisor') {
                DB::table('roles')->where('id', $division->id)->update(['name' => 'Supervisor', 'updated_at' => now()]);
            }
        });
    }

    public function down(): void
    {
        // Divisi yang telah digabung tidak dipisah kembali saat rollback.
    }
};
