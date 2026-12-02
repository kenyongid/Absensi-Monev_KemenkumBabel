<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;

class UserSeeder extends Seeder
{
    public const DEMO_PASSWORD = 'admin';

    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        if (!app()->environment(['local', 'testing'])) {
            return;
        }
        // Menambahkan contoh data untuk users
        User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin',
                'role'  => 'admin',
                'password' => self::DEMO_PASSWORD,
            ],
        );
    }
}
