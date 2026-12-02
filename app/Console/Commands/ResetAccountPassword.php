<?php

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\NonAsnDummySeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class ResetAccountPassword extends Command
{
    protected $signature = 'security:reset-password {email} {--new-email= : Replace the login email when recovering the account}';
    protected $description = 'Set a new account password from a private terminal';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();
        if (!$user) {
            $this->error('Akun tidak ditemukan.');
            return self::FAILURE;
        }

        $newEmail = $this->option('new-email');
        if ($newEmail !== null) {
            $validation = Validator::make(['email' => $newEmail], [
                'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id),
                    Rule::unique('employees', 'work_email')->ignore($user->employee?->id)],
            ]);
            if ($validation->fails()) {
                $this->error('Alamat email baru tidak valid atau sudah terpakai.');
                return self::FAILURE;
            }
        }

        $password = $this->secret('Kata sandi baru', false);
        $confirmation = $this->secret('Ulangi kata sandi baru', false);
        if (!is_string($password) || mb_strlen($password) < 12 || strlen($password) > 72
            || $password !== $confirmation || in_array($password, [UserSeeder::DEMO_PASSWORD, NonAsnDummySeeder::DEMO_PASSWORD], true)) {
            $this->error('Gunakan kata sandi baru minimal 12 karakter, maksimal 72 byte, dan pastikan konfirmasi sama.');
            return self::FAILURE;
        }

        DB::transaction(function () use ($user, $password, $newEmail) {
            $account = User::lockForUpdate()->findOrFail($user->id);
            $account->password = $password;
            $account->remember_token = Str::random(60);
            if ($newEmail !== null) {
                $account->email = $newEmail;
                $account->email_verified_at = null;
                $account->employee()->update(['work_email' => $newEmail]);
            }
            $account->save();
        });
        $this->info('Kata sandi akun sudah diganti.');

        return self::SUCCESS;
    }
}
