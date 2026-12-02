<?php

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\NonAsnDummySeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class AuditDemoPasswords extends Command
{
    protected $signature = 'security:demo-passwords';
    protected $description = 'Count accounts still using old seeded passwords without revealing passwords';

    public function handle(): int
    {
        $affected = [];
        foreach (User::lazyById() as $account) {
            foreach (array_unique([UserSeeder::DEMO_PASSWORD, NonAsnDummySeeder::DEMO_PASSWORD]) as $default) {
                if (Hash::check($default, $account->password)) {
                    $affected[$account->role] = ($affected[$account->role] ?? 0) + 1;
                    break;
                }
            }
        }

        foreach ($affected as $role => $count) {
            $this->warn("$role: $count akun perlu mengganti kata sandi.");
        }
        if (!$affected) {
            $this->info('Tidak ada akun yang memakai kata sandi bawaan lama.');
        }

        return $affected ? self::FAILURE : self::SUCCESS;
    }
}
