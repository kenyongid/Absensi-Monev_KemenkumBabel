<?php

namespace App\Http\Controllers;

use App\Models\User;
use Database\Seeders\NonAsnDummySeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\PasswordResetLinkSent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PasswordResetController extends Controller
{
    // AWAL Permintaan tautan reset
    // Gunakan respons umum dan kirim tautan hanya kepada akun aktif.
    public function requestLink()
    {
        return view('auth.forgot-password', ['title' => 'Lupa kata sandi']);
    }

    public function sendLink(Request $request)
    {
        $credentials = $request->validate(['email' => 'required|email|max:255']);
        $credentials['disabled_at'] = null;
        $broker = Password::broker();
        try {
            $broker->sendResetLink($credentials, function (User $user, string $token) use ($broker) {
                try {
                    $user->sendPasswordResetNotification($token);
                } catch (\Throwable $exception) {
                    if ($broker->tokenExists($user, $token)) {
                        $broker->deleteToken($user);
                    }
                    throw $exception;
                }

                event(new PasswordResetLinkSent($user));
            });
        } catch (\Throwable $exception) {
            Log::warning('password_reset.delivery_failed', ['exception' => $exception::class]);
        }

        return back()->with('status', 'Jika email terdaftar, tautan reset akan dikirim. Periksa juga folder spam.');
    }
    // AKHIR Permintaan tautan reset

    // AWAL Form dan penyimpanan kata sandi baru
    // Validasi token dan ubah kata sandi ketika catatan akun terkunci dalam transaksi.
    public function show(Request $request, string $token)
    {
        return response()->view('auth.reset-password', [
            'title' => 'Atur ulang kata sandi',
            'token' => $token,
            'email' => $request->string('email')->toString(),
        ])->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'token' => 'required|string|max:128',
            'email' => 'required|email|max:255',
            'password' => ['required', 'string', 'min:12', 'confirmed',
                Rule::notIn([UserSeeder::DEMO_PASSWORD, NonAsnDummySeeder::DEMO_PASSWORD]),
                function ($attribute, $value, $fail) {
                    if (strlen($value) > 72) {
                        $fail('Kata sandi maksimal 72 byte.');
                    }
                },
            ],
        ], [
            'password.min' => 'Gunakan minimal 12 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi harus sama.',
            'password.not_in' => 'Pilih kata sandi yang berbeda.',
        ]);

        $updated = DB::transaction(function () use ($data) {
            $account = User::where('email', $data['email'])->whereNull('disabled_at')->lockForUpdate()->first();
            if (!$account) {
                return null;
            }

            $result = Password::reset($data, function (User $user, string $password) {
                $user->password = $password;
                $user->setRememberToken(Str::random(60));
                $user->save();
            });
            return $result === Password::PASSWORD_RESET ? $account : null;
        });

        if (!$updated) {
            return back()->withErrors(['email' => 'Tautan reset tidak valid atau sudah kedaluwarsa. Minta tautan baru.']);
        }

        event(new PasswordReset($updated->refresh()));
        return redirect()->route('login')->with('status', 'Kata sandi berhasil diganti. Silakan masuk.');
    }
    // AKHIR Form dan penyimpanan kata sandi baru
}
