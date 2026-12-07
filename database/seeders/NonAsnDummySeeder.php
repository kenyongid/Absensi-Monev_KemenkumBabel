<?php

namespace Database\Seeders;

use App\Models\Administration;
use App\Models\Employee;
use App\Models\MonevActivity;
use App\Models\Role;
use App\Models\User;
use App\Support\WorkCalendar;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class NonAsnDummySeeder extends Seeder
{
    public const DEMO_PASSWORD = 'password123';

    public function run(): void
    {
        if (!app()->environment(['local', 'testing'])) {
            return;
        }

        $this->call(RoleSeeder::class);
        $divisions = Role::whereIn('name', Role::DIVISIONS)->pluck('id', 'name');
        $today = Carbon::today(WorkCalendar::TIMEZONE);

        DB::transaction(function () use ($divisions, $today) {
            $demoAccounts = [
                'Satpam' => ['Joko Susilo', 'Bambang Prasetyo', 'Hendra Gunawan', 'Supriyadi'],
                'Driver' => ['Agus Santoso', 'Budi Hartono', 'Slamet Riyadi'],
                'Petugas Kebersihan' => ['Siti Aminah', 'Sri Wahyuni', 'Yanto Wibowo'],
            ];
            $created = [];

            foreach ($demoAccounts as $division => $names) {
                foreach ($names as $name) {
                    $slug = \Illuminate\Support\Str::slug($name, '.');
                    $email = "demo.{$slug}@example.test";
                    $user = User::firstOrCreate(['email' => $email], [
                        'name' => $name,
                        'password' => self::DEMO_PASSWORD,
                        'role' => 'user',
                    ]);
                    if (!$user->wasRecentlyCreated) {
                        continue;
                    }

                    Employee::create([
                        'user_id' => $user->id,
                        'role_id' => $divisions[$division],
                        'work_email' => $email,
                        'status' => 'Kontrak',
                        'status_employee' => 'Ready',
                    ]);
                    $created[$name] = $user->id;
                }
            }

            if (isset($created['Agus Santoso'])) {
                Administration::create([
                    'user_id' => $created['Agus Santoso'],
                    'leave_category' => 'izin_pribadi',
                    'start_date' => $today->copy()->addDays(2)->toDateString(),
                    'end_date' => $today->copy()->addDays(2)->toDateString(),
                    'lama_hari_cuti' => 1,
                    'description' => 'Contoh pengajuan izin keperluan keluarga.',
                    'bring_laptop' => false,
                    'contacted' => true,
                    'status' => 'pending',
                ]);
            }

            if (isset($created['Bambang Prasetyo'])) {
                MonevActivity::create([
                    'user_id' => $created['Bambang Prasetyo'],
                    'date' => $today->toDateString(),
                    'time' => '08:15:00',
                    'activity_description' => 'Contoh catatan pemeriksaan akses dan serah terima piket.',
                    'obstacle' => 'Tidak ada kendala',
                    'photos' => [],
                ]);
            }
        });
    }
}
