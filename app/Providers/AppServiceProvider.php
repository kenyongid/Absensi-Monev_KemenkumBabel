<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        ResetPassword::toMailUsing(function (User $user, string $token) {
            $path = route('password.reset', ['token' => $token, 'email' => $user->email], false);
            return (new MailMessage())
                ->subject('Reset kata sandi SIJARIN')
                ->line('Ada permintaan untuk mengatur ulang kata sandi akun SIJARIN Anda.')
                ->action('Atur ulang kata sandi', rtrim(config('app.url'), '/') . $path)
                ->line('Tautan berlaku ' . config('auth.passwords.users.expire') . ' menit dan hanya bisa dipakai sekali.')
                ->line('Abaikan email ini jika Anda tidak meminta reset kata sandi.');
        });
    }
}
