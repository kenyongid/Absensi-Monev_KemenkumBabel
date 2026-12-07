<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Data referensi saja. Akun dan aktivitas berasal dari backup atau dibuat oleh Admin.
        $this->call(RoleSeeder::class);
    }
}
